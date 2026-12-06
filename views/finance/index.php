<?php
/** @var PDO $pdo */
FinanceController::syncOverdueOrders($pdo);

// Ringkasan Statistik Keuangan
$todayIncome   = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_date = CURDATE()")->fetchColumn();
$todayCash     = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_date = CURDATE() AND method = 'cash'")->fetchColumn();
$todayTransfer = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_date = CURDATE() AND method = 'transfer'")->fetchColumn();
$monthIncome   = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())")->fetchColumn();

$receivablesRow = $pdo->query(
    "SELECT COALESCE(SUM(o.total_amount - COALESCE(p.paid, 0)), 0) AS total_unpaid
     FROM orders o
     LEFT JOIN (SELECT order_id, SUM(amount) AS paid FROM payments GROUP BY order_id) p ON p.order_id = o.id
     WHERE o.payment_status IN ('unpaid', 'partial', 'overdue') AND o.delivery_status != 'cancelled'"
)->fetch();
$totalReceivables = (float)($receivablesRow['total_unpaid'] ?? 0);

$overdueRow = $pdo->query(
    "SELECT COUNT(*) AS cnt, COALESCE(SUM(o.total_amount - COALESCE(p.paid, 0)), 0) AS total_overdue
     FROM orders o
     LEFT JOIN (SELECT order_id, SUM(amount) AS paid FROM payments GROUP BY order_id) p ON p.order_id = o.id
     WHERE o.payment_status = 'overdue' AND o.delivery_status != 'cancelled'"
)->fetch();
$overdueCount  = (int)($overdueRow['cnt'] ?? 0);
$overdueAmount = (float)($overdueRow['total_overdue'] ?? 0);

$waRecapUrl = WhatsAppHelper::buildDailyRecapLink($pdo, [
    'today_income'      => $todayIncome,
    'today_cash'        => $todayCash,
    'today_transfer'    => $todayTransfer,
    'month_income'      => $monthIncome,
    'total_receivables' => $totalReceivables,
    'overdue_amount'    => $overdueAmount,
    'overdue_count'     => $overdueCount,
]);

// Daftar tagihan order beserta total yang sudah dibayar
$invoices = $pdo->query(
    "SELECT o.*, c.name AS customer_name, c.customer_type, c.phone_wa AS customer_wa,
            COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.order_id = o.id), 0) AS paid_amount
     FROM orders o
     JOIN customers c ON o.customer_id = c.id
     WHERE o.delivery_status != 'cancelled'
     ORDER BY FIELD(o.payment_status, 'overdue', 'unpaid', 'partial', 'paid'), o.due_date ASC, o.id DESC
     LIMIT 60"
)->fetchAll();

// Filter order yang belum lunas untuk dropdown form pembayaran
$unpaidOrders = array_filter($invoices, fn($inv) => $inv['payment_status'] !== 'paid');

// Riwayat pembayaran terbaru
$recentPayments = $pdo->query(
    "SELECT p.*, o.order_number, c.name AS customer_name, u.full_name AS verifier_name
     FROM payments p
     JOIN orders o ON p.order_id = o.id
     JOIN customers c ON p.customer_id = c.id
     LEFT JOIN users u ON p.verified_by = u.id
     ORDER BY p.id DESC
     LIMIT 25"
)->fetchAll();
?>

<div class="grid-4" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-label">Uang Masuk Hari Ini</div>
        <div class="stat-value" style="color:#16a34a;"><?= Helper::rupiah($todayIncome) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">
            Tunai: <?= Helper::rupiah($todayCash) ?> | TF: <?= Helper::rupiah($todayTransfer) ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pendapatan Bulan Ini</div>
        <div class="stat-value"><?= Helper::rupiah($monthIncome) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Terkonfirmasi lunas/masuk</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Piutang Belum Lunas</div>
        <div class="stat-value" style="color:#0284c7;"><?= Helper::rupiah($totalReceivables) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Tagihan berjalan B2B & B2C</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Piutang Jatuh Tempo (Overdue)</div>
        <div class="stat-value" style="color:#dc2626;"><?= Helper::rupiah($overdueAmount) ?></div>
        <div style="font-size:0.76rem;color:#dc2626;margin-top:4px;"><?= $overdueCount ?> invoice melewati tempo</div>
    </div>
</div>

<div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <strong>Laporan Keuangan Harian ke Owner</strong>
        <div style="font-size:0.84rem;color:#64748b;">Kirim ringkasan setoran tunai, transfer & status piutang hari ini ke WhatsApp Official (<?= Security::e(Settings::get($pdo, 'official_whatsapp', '082110007896')) ?>).</div>
    </div>
    <a href="<?= Security::e($waRecapUrl) ?>" target="_blank" class="btn btn-primary" style="background:#16a34a;">
        📲 Kirim Rekap Harian ke WA Official
    </a>
</div>

<div class="card" id="form-bayar">
    <div class="card-title">Catat & Verifikasi Pembayaran (Setoran Tunai Sopir / Transfer Bank / Pelunasan Tempo)</div>
    <form method="POST" action="index.php?page=finance&action=pay" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

        <div class="grid-2">
            <div>
                <div class="form-group">
                    <label class="form-label">Pilih Tagihan Order yang Dibayar *</label>
                    <select name="order_id" id="payOrderSelect" class="form-control" onchange="fillRemainingAmount()" required>
                        <option value="" data-rem="0">-- Pilih Order Belum Lunas --</option>
                        <?php foreach ($unpaidOrders as $uo): ?>
                            <?php $sisa = max(0, (float)$uo['total_amount'] - (float)$uo['paid_amount']); ?>
                            <option value="<?= (int)$uo['id'] ?>" data-rem="<?= (int)$sisa ?>">
                                <?= Security::e($uo['order_number']) ?> — <?= Security::e($uo['customer_name']) ?> (Sisa: <?= Helper::rupiah($sisa) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Tanggal Pembayaran Diterima *</label>
                    <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Nominal Pembayaran (Rp) * (Bisa lunas sekaligus atau cicilan termin B2B)</label>
                    <input type="number" name="amount" id="payAmountInput" class="form-control" min="1" placeholder="Otomatis terisi sesuai sisa tagihan" required>
                </div>
            </div>

            <div>
                <div class="form-group">
                    <label class="form-label">Metode Pembayaran Masuk *</label>
                    <select name="method" class="form-control">
                        <option value="cash">Tunai (Setoran Uang Cash dari Sopir / Kasir)</option>
                        <option value="transfer">Transfer Bank (Masuk ke Rekening Official)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Upload Bukti Transfer / Kwitansi Setoran (Opsional, Maks 2 MB)</label>
                    <input type="file" name="proof_file" accept="image/jpeg,image/png,image/webp" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan Verifikasi (Opsional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="Contoh: Setoran tunai sopir Budi / Transfer BCA tgl 6">
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">✅ Verifikasi & Simpan Pembayaran</button>
    </form>
</div>

<div class="card">
    <div class="card-title">Daftar Invoice & Kartu Piutang Pelanggan</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice & Order</th>
                    <th>Pelanggan</th>
                    <th>Tagihan & Terbayar</th>
                    <th>Jatuh Tempo & Status</th>
                    <th>Dokumen & WhatsApp</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada data tagihan.</td></tr>
                <?php endif; ?>
                <?php foreach ($invoices as $inv): ?>
                    <?php
                    $paid      = (float)$inv['paid_amount'];
                    $total     = (float)$inv['total_amount'];
                    $remaining = max(0, $total - $paid);
                    $invNo     = str_replace('ORD-', 'INV-', $inv['order_number']);
                    $waLink    = WhatsAppHelper::buildInvoiceLink($pdo, $inv, $paid);

                    $badgeClass = match ($inv['payment_status']) {
                        'paid'    => 'badge-green',
                        'overdue' => 'badge-red',
                        'partial' => 'badge-blue',
                        default   => 'badge-red',
                    };
                    $statusText = match ($inv['payment_status']) {
                        'paid'    => 'LUNAS',
                        'overdue' => 'JATUH TEMPO',
                        'partial' => 'CICILAN / SEBAGIAN',
                        default   => 'BELUM LUNAS',
                    };
                    ?>
                    <tr>
                        <td>
                            <strong><?= Security::e($invNo) ?></strong><br>
                            <small style="color:#64748b;">Order: <?= Security::e($inv['order_number']) ?></small><br>
                            <small style="color:#64748b;">Metode: <?= strtoupper(Security::e($inv['payment_method'])) ?></small>
                        </td>
                        <td>
                            <strong><?= Security::e($inv['customer_name']) ?></strong>
                            <span class="badge <?= $inv['customer_type'] === 'B2B' ? 'badge-blue' : 'badge-green' ?>"><?= Security::e($inv['customer_type']) ?></span><br>
                            <small style="color:#64748b;">WA: <?= Security::e($inv['customer_wa']) ?></small>
                        </td>
                        <td>
                            <div>Total: <strong><?= Helper::rupiah($total) ?></strong></div>
                            <div style="font-size:0.82rem;color:#16a34a;">Dibayar: <?= Helper::rupiah($paid) ?></div>
                            <?php if ($remaining > 0): ?>
                                <div style="font-size:0.82rem;color:#dc2626;font-weight:700;">Sisa: <?= Helper::rupiah($remaining) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div>Tempo: <strong><?= Helper::tanggalIndo($inv['due_date']) ?></strong></div>
                            <span class="badge <?= $badgeClass ?>" style="margin-top:4px;"><?= $statusText ?></span>
                        </td>
                        <td>
                            <a href="index.php?page=invoice&id=<?= (int)$inv['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-bottom:4px;">
                                🧾 Invoice
                            </a>
                            <a href="<?= Security::e($waLink) ?>" target="_blank" class="btn btn-primary btn-sm" style="background:#16a34a;margin-bottom:4px;">
                                📲 <?= $remaining > 0 ? 'Tagih WA' : 'Kuitansi WA' ?>
                            </a>
                            <?php if ($remaining > 0): ?>
                                <button type="button" onclick="selectOrderForPay(<?= (int)$inv['id'] ?>, <?= (int)$remaining ?>)" class="btn btn-primary btn-sm">
                                    💰 Bayar
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-title">Riwayat Pembayaran Terverifikasi Terbaru</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Pembayaran</th>
                    <th>Tanggal & Order</th>
                    <th>Pelanggan</th>
                    <th>Nominal & Metode</th>
                    <th>Bukti & Verifikator</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentPayments)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada riwayat pembayaran tercatat.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentPayments as $rp): ?>
                    <tr>
                        <td><strong><?= Security::e($rp['payment_number']) ?></strong></td>
                        <td>
                            <?= Helper::tanggalIndo($rp['payment_date']) ?><br>
                            <small style="color:#64748b;"><?= Security::e($rp['order_number']) ?></small>
                        </td>
                        <td><?= Security::e($rp['customer_name']) ?></td>
                        <td>
                            <strong style="color:#16a34a;"><?= Helper::rupiah($rp['amount']) ?></strong><br>
                            <span class="badge badge-blue"><?= $rp['method'] === 'transfer' ? 'Transfer Bank' : 'Tunai (Cash)' ?></span>
                        </td>
                        <td>
                            <small>Oleh: <?= Security::e($rp['verifier_name'] ?? '-') ?></small>
                            <?php if (!empty($rp['proof_file'])): ?>
                                <br><a href="<?= Security::e($rp['proof_file']) ?>" target="_blank" style="font-size:0.8rem;color:#0284c7;font-weight:600;">🖼️ Lihat Bukti Bayar</a>
                            <?php endif; ?>
                            <?php if (!empty($rp['notes'])): ?>
                                <br><small style="color:#64748b;"><?= Security::e($rp['notes']) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function fillRemainingAmount() {
    var sel = document.getElementById('payOrderSelect');
    var opt = sel.options[sel.selectedIndex];
    var rem = opt ? opt.getAttribute('data-rem') : 0;
    document.getElementById('payAmountInput').value = rem > 0 ? rem : '';
}

function selectOrderForPay(orderId, remaining) {
    var sel = document.getElementById('payOrderSelect');
    sel.value = orderId;
    document.getElementById('payAmountInput').value = remaining;
    document.getElementById('form-bayar').scrollIntoView({ behavior: 'smooth' });
}
</script>