<?php
/** @var PDO $pdo */
$orderId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT o.*, c.name AS customer_name, c.customer_code, c.customer_type, c.pic_name, c.address AS customer_address, c.phone_wa AS customer_wa
     FROM orders o
     JOIN customers c ON o.customer_id = c.id
     WHERE o.id = :id LIMIT 1"
);
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    exit('Dokumen Invoice tidak ditemukan.');
}
$currUser = Auth::user();
if (($currUser['role'] ?? '') === 'customer' && (int)$order['customer_id'] !== (int)($currUser['customer_id'] ?? 0)) {
    http_response_code(403);
    exit('Akses ditolak: Dokumen Invoice ini bukan milik akun Anda.');
}

// Ambil riwayat cicilan / pembayaran untuk order ini
$stmtPay = $pdo->prepare("SELECT * FROM payments WHERE order_id = :oid ORDER BY payment_date ASC, id ASC");
$stmtPay->execute(['oid' => $orderId]);
$payments = $stmtPay->fetchAll();

$paidAmount = 0.0;
foreach ($payments as $p) {
    $paidAmount += (float)$p['amount'];
}
$totalAmount = (float)$order['total_amount'];
$remaining   = max(0, $totalAmount - $paidAmount);
$invNumber   = str_replace('ORD-', 'INV-', (string)$order['order_number']);

// Ambil seluruh identitas resmi dari pengaturan Super Admin
$appName     = Settings::get($pdo, 'app_name', 'BANYU URIP APP');
$companyName = Settings::get($pdo, 'company_name', 'Banyu Urip Mata Air Pegunungan');
$appLogo     = Settings::get($pdo, 'app_logo', '');
$officeAddr  = Settings::get($pdo, 'office_address', '');
$officialWa  = Settings::get($pdo, 'official_whatsapp', '082110007896');
$officialEm  = Settings::get($pdo, 'official_email', 'banyuuripapp@gmail.com');
$bankName    = Settings::get($pdo, 'bank_name', 'Bank BCA');
$bankAcc     = Settings::get($pdo, 'bank_account_number', '-');
$bankHolder  = Settings::get($pdo, 'bank_account_holder', '-');
$footerNote  = Settings::get($pdo, 'invoice_footer_note', '');
$hasLogoFile = ($appLogo !== '' && file_exists(PUBLIC_PATH . '/' . $appLogo));

$waLink = WhatsAppHelper::buildInvoiceLink($pdo, $order, $paidAmount);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= Security::e($invNumber) ?> — <?= Security::e($appName) ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #1e293b; background: #f1f5f9; padding: 20px; }
        .sheet { max-width: 780px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 10px; border: 1px solid #cbd5e1; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0284c7; padding-bottom: 16px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; font-size: 0.92rem; }
        th, td { border: 1px solid #cbd5e1; padding: 10px; text-align: left; }
        th { background: #f8fafc; }
        .stamp { display: inline-block; padding: 6px 14px; border-radius: 6px; font-weight: 800; font-size: 0.9rem; margin-top: 8px; }
        .stamp-paid { background: #dcfce7; color: #166534; border: 2px solid #16a34a; }
        .stamp-unpaid { background: #fee2e2; color: #991b1b; border: 2px solid #dc2626; }
        .no-print { max-width: 780px; margin: 0 auto 14px; display: flex; gap: 10px; }
        .btn { padding: 9px 16px; border-radius: 7px; text-decoration: none; font-weight: 700; font-size: 0.88rem; cursor: pointer; border: none; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; box-shadow: none; padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn" style="background:#0284c7;color:#fff;">🖨️ Cetak / Simpan PDF Invoice</button>
        <a href="<?= Security::e($waLink) ?>" target="_blank" class="btn" style="background:#16a34a;color:#fff;">📲 Kirim Invoice ke WA Pelanggan</a>
    </div>

    <div class="sheet">
        <div class="header">
            <div style="display:flex;gap:14px;align-items:center;">
                <?php if ($hasLogoFile): ?>
                    <img src="<?= Security::e($appLogo) ?>" alt="Logo" style="width:60px;height:60px;object-fit:contain;">
                <?php endif; ?>
                <div>
                    <h2 style="margin:0;color:#0f172a;"><?= Security::e($appName) ?></h2>
                    <div style="font-weight:700;font-size:0.9rem;color:#0284c7;"><?= Security::e($companyName) ?></div>
                    <div style="font-size:0.8rem;color:#475569;max-width:380px;"><?= Security::e($officeAddr) ?></div>
                    <div style="font-size:0.8rem;color:#475569;">WA Official: <?= Security::e($officialWa) ?> | Email: <?= Security::e($officialEm) ?></div>
                </div>
            </div>
            <div style="text-align:right;">
                <h2 style="margin:0;color:#0284c7;">INVOICE TAGIHAN</h2>
                <div style="font-weight:700;margin-top:4px;"><?= Security::e($invNumber) ?></div>
                <div style="font-size:0.82rem;color:#64748b;">Ref Surat Jalan: <?= Security::e($order['delivery_note_number']) ?></div>
                <div style="font-size:0.82rem;color:#64748b;">Tanggal Kirim: <?= Helper::tanggalIndo($order['scheduled_date']) ?></div>
                <?php if ($remaining <= 0): ?>
                    <div class="stamp stamp-paid">STATUS: LUNAS</div>
                <?php else: ?>
                    <div class="stamp stamp-unpaid">JATUH TEMPO: <?= Helper::tanggalIndo($order['due_date']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div style="background:#f8fafc;padding:12px;border-radius:8px;border:1px solid #e2e8f0;font-size:0.9rem;margin-bottom:16px;">
            <strong>Ditagihkan Kepada:</strong><br>
            <strong><?= Security::e($order['customer_name']) ?></strong> (Kode: <?= Security::e($order['customer_code']) ?> — <?= Security::e($order['customer_type']) ?>)<br>
            PIC: <?= Security::e($order['pic_name'] ?? '-') ?> | WhatsApp: <?= Security::e($order['customer_wa']) ?><br>
            Alamat: <?= Security::e($order['customer_address']) ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Deskripsi Layanan</th>
                    <th>Jumlah Tangki</th>
                    <th>Total Volume</th>
                    <th>Harga / Tangki</th>
                    <th>Jumlah Tagihan</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Pengiriman Air Bersih Sumber Mata Air Pegunungan</td>
                    <td><?= (int)$order['tank_count'] ?> Tangki</td>
                    <td><?= number_format((int)$order['volume_liters'], 0, ',', '.') ?> Liter</td>
                    <td><?= Helper::rupiah($order['unit_price']) ?></td>
                    <td><strong><?= Helper::rupiah($totalAmount) ?></strong></td>
                </tr>
                <tr>
                    <td colspan="4" style="text-align:right;">Total Sudah Dibayar</td>
                    <td style="color:#16a34a;"><strong><?= Helper::rupiah($paidAmount) ?></strong></td>
                </tr>
                <tr>
                    <td colspan="4" style="text-align:right;"><strong>SISA YANG HARUS DIBAYAR</strong></td>
                    <td style="font-size:1.05rem;color:#0f172a;"><strong><?= Helper::rupiah($remaining) ?></strong></td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($payments)): ?>
            <div style="font-size:0.86rem;font-weight:700;margin-top:16px;">Rincian Pembayaran Diterima:</div>
            <table>
                <thead>
                    <tr>
                        <th>No. Kwitansi</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= Security::e($p['payment_number']) ?></td>
                            <td><?= Helper::tanggalIndo($p['payment_date']) ?></td>
                            <td><?= $p['method'] === 'transfer' ? 'Transfer Bank' : 'Tunai (Cash)' ?></td>
                            <td><?= Helper::rupiah($p['amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div style="margin-top:18px;padding:14px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;font-size:0.88rem;">
            <strong>Informasi Rekening Pembayaran Resmi:</strong><br>
            Bank: <strong><?= Security::e($bankName) ?></strong> | No. Rekening: <strong><?= Security::e($bankAcc) ?></strong> | Atas Nama: <strong><?= Security::e($bankHolder) ?></strong><br>
            <small style="color:#475569;">Mohon kirimkan bukti transfer ke WhatsApp Official kami di <strong><?= Security::e($officialWa) ?></strong> dengan mencantumkan nomor <strong><?= Security::e($invNumber) ?></strong>.</small>
        </div>

        <div style="margin-top:24px;padding-top:12px;border-top:1px dashed #cbd5e1;font-size:0.8rem;color:#64748b;text-align:center;">
            <?= Security::e($footerNote) ?>
        </div>
    </div>
</body>
</html>