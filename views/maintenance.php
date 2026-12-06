<?php
/** @var PDO $pdo */
$appName     = Settings::get($pdo, 'app_name', 'BANYU URIP APP');
$companyName = Settings::get($pdo, 'company_name', 'Banyu Urip Mata Air Pegunungan');
$maintMsg    = Settings::get($pdo, 'maintenance_message', 'Sistem sedang dalam pemeliharaan berkala.');
$officialWa  = Settings::get($pdo, 'official_whatsapp', '082110007896');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeliharaan Sistem — <?= Security::e($appName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-box" style="max-width:480px;text-align:center;">
        <div style="font-size:3rem;margin-bottom:10px;">🛠️</div>
        <h2 style="color:#0f172a;margin-bottom:6px;">Mode Maintenance Aktif</h2>
        <div style="font-size:0.85rem;color:#0284c7;font-weight:700;margin-bottom:16px;">
            <?= Security::e($appName) ?> — <?= Security::e($companyName) ?>
        </div>
        <div class="alert alert-warning" style="text-align:left;">
            <?= nl2br(Security::e($maintMsg)) ?>
        </div>
        <p style="font-size:0.84rem;color:#64748b;margin-bottom:18px;">
            Untuk kebutuhan pengiriman air mendesak, silakan hubungi WhatsApp Official kami di <strong><?= Security::e($officialWa) ?></strong>.
        </p>
        <a href="index.php?page=logout" class="btn btn-outline">🚪 Keluar dari Sesi</a>
    </div>
</body>
</html>