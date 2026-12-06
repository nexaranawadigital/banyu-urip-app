<?php
/** @var PDO $pdo */
Auth::requireRole(['customer']);
FinanceController::syncOverdueOrders($pdo);

$user       = Auth::user();
$customerId = (int)($user['customer_id'] ?? 0);

$stmtCust = $pdo->prepare("SELECT * FROM customers WHERE id = :cid LIMIT 1");
$stmtCust->execute(['cid' => $customerId]);
$customer = $stmtCust->fetch();

if (!$customer) {
    exit('Profil pelanggan tidak ditemukan.');
}

$defaultPrice = (float)Settings::get($pdo, 'default_price_per_tank', '350000');
$myTarif      = ($customer['custom_price_per_tank'] !== null && (float)$customer['custom_price_per_tank'] > 0)
    ? (float)$customer['custom_price_per_tank']
    : $defaultPrice;

$bankName   = Settings::get($pdo, 'bank_name', 'Bank BCA');
$bankAcc    = Settings::get($pdo, 'bank_account_number', '-');
$bankHolder = Settings::get($pdo, 'bank_account_holder', '-');
$officialWa = Settings::get($pdo, 'official_whatsapp', '082110007896');
$waDigits   = WhatsAppHelper::formatPhone($officialWa);

$stmtBills = $pdo->prepare(
    "SELECT o.*, COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.order_id = o.id), 0) AS paid_amount
     FROM orders o
     WHERE o.customer_id = :cid AND o.delivery_status != 'cancelled'
     ORDER BY FIELD(o.payment_status, 'overdue', 'unpaid', 'partial', 'paid'), o.due_date ASC, o.id DESC"
);
$stmtBills->execute(['cid' => $customerId]);
$bills = $stmtBills->fetchAll();

$totalUnpaid = 0.0;
$totalPaid   = 0.0;
foreach ($bills as $b) {
    $paid = (float)$b['paid_amount'];
    $tot  = (float)$b['total_amount'];
    $totalPaid   += $paid;
    $totalUnpaid += max(0, $tot - $paid);
}

$isB2B         = $customer['customer_type'] === 'B2B';
$creditLimit   = (float)$customer['credit_limit'];
$remainingLim  = max(0, $creditLimit - $totalUnpaid);
?>

<div class="grid-4" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-label">Segmen & Tarif Kontrak Anda</div>
        <div class="stat-value"><?= Helper::rupiah($myTarif) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Segmen <?= Security::e($customer['customer_type']) ?> / Tangki 8.000 L</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sisa Tagihan Belum Lunas</div>
        <div class="stat-value" style="color:<?= $totalUnpaid > 0 ? '#dc2626' : '#16a34a' ?>;"><?= Helper::rupiah($totalUnpaid) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Total tagihan aktif Anda</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Pembayaran Terverifikasi</div>
        <div class="stat-value" style="color:#16a34a;"><?= Helper::rupiah($totalPaid) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Riwayat lunas & termin</div>
    </div>
    <div class="stat-card">
        <div class="stat-label"><?= $isB2B ? 'Sisa Plafon Kredit (TOP ' . (int)$customer['payment_terms_days'] . ' Hari)' : 'Ketentuan Pembayaran' ?></div>
        <div class="stat-value" style="font-size:1.15rem;">
            <?= $isB2B ? Helper::rupiah($remainingLim) : 'Tunai / Transfer' ?>
        </div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">
            <?= $isB2B ? 'Dari total limit ' . Helper::rupiah($creditLimit) : 'Pembayaran langsung per pengiriman' ?>
        </div>
    </div>
</div>

<div class="card" style="background:#f0f9ff;border:1px solid #bae6fd;">
    <div class="card-title" style="border-bottom-color:#bae6fd;color:#0369a1;">Informasi Rekening Pembayaran Resmi</div>
    <p style="font-size:0.9rem;">
        Untuk pembayaran melalui transfer bank, silakan transfer ke rekening resmi kami:<br>
        <strong><?= Security::e($bankName) ?></strong> — No. Rekening: <strong><?= Security::e($bankAcc) ?></strong> (a.n. <strong><?= Security::e($bankHolder) ?></strong>)
    </p>
</div>

<div class="card">
    <div class="card-title">Daftar Invoice & Transparansi Tagihan Anda</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice & Order</th>
                    <th>Tanggal Kirim & Volume</th>
                    <th>Rincian Tagihan</th>
                    <th>Jatuh Tempo & Status</th>
                    <th>Dokumen & Konfirmasi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bills)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Anda belum memiliki riwayat tagihan.</td></tr>
                <?php endif; ?>
                <?php foreach ($bills as $b): ?>
                    <?php
                    $paid      = (float)$b['paid_amount'];
                    $total     = (float)$b['total_amount'];
                    $remaining = max(0, $total - $paid);
                    $invNo     = str_replace('ORD-', 'INV-', $b['order_number']);

                    $badgeClass = match ($b['payment_status']) {
                        'paid'    => 'badge-green',
                        'overdue' => 'badge-red',
                        'partial' => 'badge-blue',
                        default   => 'badge-red',
                    };
                    $statusText = match ($b['payment_status']) {
                        'paid'    => 'LUNAS',
                        'overdue' => 'JATUH TEMPO',
                        'partial' => 'TERBAYAR SEBAGIAN',
                        default   => 'BELUM LUNAS',
                    };

                    $confirmMsg = urlencode(
                        "Halo Admin " . Settings::get($pdo, 'app_name', 'BANYU URIP APP') . ",\n" .
                        "Saya dari *{$customer['name']}* ingin mengonfirmasi pembayaran untuk:\n" .
                        "• No. Invoice: *{$invNo}*\n" .
                        "• Nominal Tagihan: *" . Helper::rupiah($remaining) . "*\n" .
                        "Berikut saya lampirkan bukti pembayarannya."
                    );
                    ?>
                    <tr>
                        <td>
                            <strong><?= Security::e($invNo) ?></strong><br>
                            <small style="color:#64748b;">Order: <?= Security::e($b['order_number']) ?></small><br>
                            <small style="color:#64748b;">Metode: <?= strtoupper(Security::e($b['payment_method'])) ?></small>
                        </td>
                        <td>
                            <?= Helper::tanggalIndo($b['scheduled_date']) ?><br>
                            <small><?= (int)$b['tank_count'] ?> Tangki (<?= number_format((int)$b['volume_liters'], 0, ',', '.') ?> L)</small>
                        </td>
                        <td>
                            <div>Total: <strong><?= Helper::rupiah($total) ?></strong></div>
                            <div style="font-size:0.82rem;color:#16a34a;">Terbayar: <?= Helper::rupiah($paid) ?></div>
                            <?php if ($remaining > 0): ?>
                                <div style="font-size:0.82rem;color:#dc2626;font-weight:700;">Sisa: <?= Helper::rupiah($remaining) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div>Tempo: <strong><?= Helper::tanggalIndo($b['due_date']) ?></strong></div>
                            <span class="badge <?= $badgeClass ?>" style="margin-top:4px;"><?= $statusText ?></span>
                        </td>
                        <td>
                            <a href="index.php?page=invoice&id=<?= (int)$b['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-bottom:4px;">
                                🧾 Lihat Invoice
                            </a>
                            <?php if ($remaining > 0 && $waDigits !== ''): ?>
                                <br><a href="https://wa.me/<?= Security::e($waDigits) ?>?text=<?= $confirmMsg ?>" target="_blank" class="btn btn-primary btn-sm" style="background:#16a34a;">
                                    📲 Kirim Bukti Bayar WA
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>