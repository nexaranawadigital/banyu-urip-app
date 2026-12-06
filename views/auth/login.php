<?php
/** @var PDO $pdo */
$appName     = Settings::get($pdo, 'app_name', 'BANYU URIP APP');
$tagline     = Settings::get($pdo, 'tagline', 'Distribusi Air Bersih Sumber Mata Air Pegunungan');
$appLogo     = Settings::get($pdo, 'app_logo', '');
$officialWa  = Settings::get($pdo, 'official_whatsapp', '082110007896');
$officialEm  = Settings::get($pdo, 'official_email', 'banyuuripapp@gmail.com');
$flash       = Helper::getFlash();
$hasLogoFile = ($appLogo !== '' && file_exists(PUBLIC_PATH . '/' . $appLogo));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Sistem — <?= Security::e($appName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <div style="text-align:center; margin-bottom:20px;">
            <?php if ($hasLogoFile): ?>
                <img src="<?= Security::e($appLogo) ?>" alt="Logo" style="width:68px;height:68px;object-fit:contain;margin-bottom:8px;">
            <?php else: ?>
                <div style="font-size:2.4rem;margin-bottom:6px;">💧</div>
            <?php endif; ?>
            <h2 style="color:#0f172a; font-size:1.3rem;"><?= Security::e($appName) ?></h2>
            <p style="color:#64748b; font-size:0.83rem; margin-top:4px;"><?= Security::e($tagline) ?></p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= Security::e($flash['type']) ?>">
                <?= Security::e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=login">
            <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username Anda" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Masukkan password Anda" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:6px;">
                Masuk ke Sistem
            </button>
        </form>

        <div style="margin-top:20px; padding-top:14px; border-top:1px solid #e2e8f0; text-align:center; font-size:0.78rem; color:#64748b;">
            Butuh bantuan akses? Hubungi Official:<br>
            WA: <strong><?= Security::e($officialWa) ?></strong> | Email: <strong><?= Security::e($officialEm) ?></strong>
        </div>
    </div>
</body>
</html>