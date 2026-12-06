<?php
/** @var PDO $pdo */
$orderId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT o.*, c.name AS customer_name, c.customer_code, c.customer_type, c.pic_name, c.address AS customer_address, c.phone_wa AS customer_wa,
            t.plate_number, t.truck_name, u.full_name AS driver_name, u.phone_wa AS driver_wa
     FROM orders o
     JOIN customers c ON o.customer_id = c.id
     LEFT JOIN trucks t ON o.truck_id = t.id
     LEFT JOIN users u ON o.driver_id = u.id
     WHERE o.id = :id LIMIT 1"
);
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    exit('Surat Jalan tidak ditemukan.');
}

// Perlindungan kepemilikan dokumen per peran
$currUser = Auth::user();
if (($currUser['role'] ?? '') === 'customer' && (int)$order['customer_id'] !== (int)($currUser['customer_id'] ?? 0)) {
    http_response_code(403);
    exit('Akses ditolak: Dokumen Surat Jalan ini bukan milik akun Anda.');
}
if (($currUser['role'] ?? '') === 'driver' && (int)$order['driver_id'] !== (int)($currUser['id'] ?? 0)) {
    http_response_code(403);
    exit('Akses ditolak: Surat Jalan ini bukan tugas pengiriman Anda.');
}

$appName     = Settings::get($pdo, 'app_name', 'BANYU URIP APP');
$companyName = Settings::get($pdo, 'company_name', 'Banyu Urip Mata Air Pegunungan');
$appLogo     = Settings::get($pdo, 'app_logo', '');
$officeAddr  = Settings::get($pdo, 'office_address', '');
$officialWa  = Settings::get($pdo, 'official_whatsapp', '082110007896');
$officialEm  = Settings::get($pdo, 'official_email', 'banyuuripapp@gmail.com');
$footerNote  = Settings::get($pdo, 'invoice_footer_note', '');
$hasLogoFile = ($appLogo !== '' && file_exists(PUBLIC_PATH . '/' . $appLogo));
$hasSigFile  = (!empty($order['recipient_signature']) && file_exists(PUBLIC_PATH . '/' . $order['recipient_signature']));

$waDigits = WhatsAppHelper::formatPhone((string)$order['customer_wa']);
$waText   = urlencode(
    "Halo *{$order['customer_name']}*,\n" .
    "Berikut informasi Surat Jalan pengiriman air bersih dari *{$appName}*:\n\n" .
    "• No. Surat Jalan: *{$order['delivery_note_number']}*\n" .
    "• No. Order: {$order['order_number']}\n" .
    "• Jadwal Kirim: " . Helper::tanggalIndo($order['scheduled_date']) . "\n" .
    "• Volume: {$order['tank_count']} Tangki (" . number_format((int)$order['volume_liters'], 0, ',', '.') . " Liter)\n" .
    "• Armada / Sopir: " . ($order['plate_number'] ?? '-') . " (" . ($order['driver_name'] ?? '-') . ")\n" .
    "• Status: *" . strtoupper((string)$order['delivery_status']) . "*\n\n" .
    "Terima kasih atas kepercayaan Anda."
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan <?= Security::e($order['delivery_note_number']) ?> — <?= Security::e($appName) ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #1e293b; background: #f1f5f9; padding: 20px; }
        .sheet { max-width: 780px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 10px; border: 1px solid #cbd5e1; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0284c7; padding-bottom: 16px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; font-size: 0.9rem; }
        th, td { border: 1px solid #cbd5e1; padding: 10px; text-align: left; }
        th { background: #f8fafc; }
        .sign-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 28px; text-align: center; font-size: 0.85rem; }
        .sign-box { border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; min-height: 130px; display: flex; flex-direction: column; justify-content: space-between; }
        .no-print { max-width: 780px; margin: 0 auto 14px; display: flex; gap: 10px; }
        .btn { padding: 9px 16px; border-radius: 7px; text-decoration: none; font-weight: 700; font-size: 0.88rem; cursor: pointer; border: none; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn" style="background:#0284c7;color:#fff;">🖨️ Cetak / Simpan PDF Surat Jalan</button>
        <?php if ($waDigits !== ''): ?>
            <a href="https://wa.me/<?= Security::e($waDigits) ?>?text=<?= $waText ?>" target="_blank" class="btn" style="background:#16a34a;color:#fff;">📲 Kirim Info ke WA Pelanggan</a>
        <?php endif; ?>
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
                <h2 style="margin:0;color:#0f172a;">SURAT JALAN DIGITAL</h2>
                <div style="font-weight:700;color:#0284c7;margin-top:4px;"><?= Security::e($order['delivery_note_number']) ?></div>
                <div style="font-size:0.82rem;color:#64748b;">Ref Order: <?= Security::e($order['order_number']) ?></div>
                <div style="font-size:0.82rem;color:#64748b;">Tanggal Kirim: <?= Helper::tanggalIndo($order['scheduled_date']) ?></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;font-size:0.88rem;">
            <div style="background:#f8fafc;padding:12px;border-radius:8px;border:1px solid #e2e8f0;">
                <strong>Tujuan Pengiriman (Pelanggan):</strong><br>
                <strong><?= Security::e($order['customer_name']) ?></strong> (<?= Security::e($order['customer_code']) ?> — <?= Security::e($order['customer_type']) ?>)<br>
                PIC: <?= Security::e($order['pic_name'] ?? '-') ?> | WA: <?= Security::e($order['customer_wa']) ?><br>
                Alamat: <?= Security::e($order['customer_address']) ?>
            </div>
            <div style="background:#f8fafc;padding:12px;border-radius:8px;border:1px solid #e2e8f0;">
                <strong>Armada & Log Stempel Waktu / GPS:</strong><br>
                Armada: <strong><?= Security::e($order['plate_number'] ?? 'Belum Ditugaskan') ?></strong> (<?= Security::e($order['truck_name'] ?? '-') ?>)<br>
                Sopir: <strong><?= Security::e($order['driver_name'] ?? '-') ?></strong> (<?= Security::e($order['driver_wa'] ?? '-') ?>)<br>
                Berangkat: <?= Security::e($order['started_at'] ?? '-') ?> <?= !empty($order['start_gps']) ? '[GPS: ' . Security::e($order['start_gps']) . ']' : '' ?><br>
                Tiba/Bongkar: <?= Security::e($order['delivered_at'] ?? '-') ?> <?= !empty($order['delivered_gps']) ? '[GPS: ' . Security::e($order['delivered_gps']) . ']' : '' ?>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Uraian Barang / Muatan</th>
                    <th>Jumlah Ritase</th>
                    <th>Volume Total</th>
                    <th>Metode Bayar</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>Air Bersih Sumber Mata Air Pegunungan</td>
                    <td><?= (int)$order['tank_count'] ?> Tangki</td>
                    <td><strong><?= number_format((int)$order['volume_liters'], 0, ',', '.') ?> Liter</strong></td>
                    <td><?= strtoupper(Security::e($order['payment_method'])) ?> (<?= Helper::rupiah($order['total_amount']) ?>)</td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($order['notes'])): ?>
            <div style="font-size:0.85rem;color:#475569;margin-bottom:10px;">
                <strong>Catatan Pengiriman:</strong> <?= Security::e($order['notes']) ?>
            </div>
        <?php endif; ?>

        <div class="sign-grid">
            <div class="sign-box">
                <div><strong>Admin / Petugas Sumber Air</strong></div>
                <div style="font-size:0.78rem;color:#64748b;margin-top:40px;">( ____________________ )<br><?= Security::e($appName) ?></div>
            </div>
            <div class="sign-box">
                <div><strong>Sopir Armada Pengirim</strong></div>
                <div style="font-size:0.78rem;color:#0f172a;margin-top:40px;">( <strong><?= Security::e($order['driver_name'] ?? '____________________') ?></strong> )<br><?= Security::e($order['plate_number'] ?? '') ?></div>
            </div>
            <div class="sign-box">
                <div><strong>Penerima di Lokasi</strong></div>
                <?php if ($hasSigFile): ?>
                    <img src="<?= Security::e($order['recipient_signature']) ?>" alt="TTD Penerima" style="max-height:68px;margin:4px auto;object-fit:contain;">
                <?php else: ?>
                    <div style="height:50px;"></div>
                <?php endif; ?>
                <div style="font-size:0.78rem;color:#0f172a;">
                    ( <strong><?= Security::e($order['recipient_name'] ?? '____________________') ?></strong> )
                    <?php if (!empty($order['delivered_at'])): ?>
                        <br><span style="font-size:0.7rem;color:#16a34a;">Tercatat: <?= Security::e($order['delivered_at']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="margin-top:22px;padding-top:12px;border-top:1px dashed #cbd5e1;font-size:0.8rem;color:#64748b;text-align:center;">
            <?= Security::e($footerNote) ?>
        </div>
    </div>
</body>
</html>