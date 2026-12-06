<?php
/** @var PDO $pdo */
$appName       = Settings::get($pdo, 'app_name', 'BANYU URIP APP');
$companyName   = Settings::get($pdo, 'company_name', 'Banyu Urip');
$appLogo       = Settings::get($pdo, 'app_logo', '');
$officialWa    = Settings::get($pdo, 'official_whatsapp', '082110007896');
$officialEm    = Settings::get($pdo, 'official_email', 'banyuuripapp@gmail.com');
$maintMode     = Settings::get($pdo, 'maintenance_mode', '0');
$currentUser   = Auth::user();
$role          = $currentUser['role'] ?? '';
$flash         = Helper::getFlash();
$hasLogoFile   = ($appLogo !== '' && file_exists(PUBLIC_PATH . '/' . $appLogo));

$notif         = Notifications::getSummary($pdo, $currentUser ?? []);
$badges        = $notif['badges'];
$announcements = Notifications::getActiveAnnouncements($pdo, $role);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($pageTitle ?? 'Dashboard') ?> — <?= Security::e($appName) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-wrapper">
    <aside class="sidebar">
        <div class="brand-box">
            <?php if ($hasLogoFile): ?>
                <img src="<?= Security::e($appLogo) ?>" alt="Logo" class="brand-logo">
            <?php else: ?>
                <div class="brand-logo" style="display:flex;align-items:center;justify-content:center;color:#0284c7;font-weight:900;font-size:1.2rem;">💧</div>
            <?php endif; ?>
            <div>
                <div class="brand-title"><?= Security::e($appName) ?></div>
                <div class="brand-sub"><?= Security::e($companyName) ?></div>
            </div>
        </div>

        <nav class="nav-menu">
            <div class="nav-section">Utama</div>
            <a href="index.php?page=dashboard" class="nav-link <?= ($activePage === 'dashboard') ? 'active' : '' ?>">📊 Dashboard</a>

            <?php if (Auth::can(['super_admin', 'admin'])): ?>
                <div class="nav-section">Operasional & Keuangan</div>
                <a href="index.php?page=orders" class="nav-link <?= ($activePage === 'orders') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>🚚 Order & Surat Jalan</span>
                    <?php if ($badges['orders'] > 0): ?>
                        <span class="badge badge-red"><?= $badges['orders'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=customers" class="nav-link <?= ($activePage === 'customers') ? 'active' : '' ?>">🏢 Pelanggan B2B & B2C</a>
                <a href="index.php?page=fleet" class="nav-link <?= ($activePage === 'fleet') ? 'active' : '' ?>">🚛 Armada 3 Truk (8.000 L)</a>
                <a href="index.php?page=operations" class="nav-link <?= ($activePage === 'operations') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>⛽ BBM & Setoran Sopir</span>
                    <?php if (($badges['operations'] ?? 0) > 0): ?>
                        <span class="badge badge-red"><?= $badges['operations'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=finance" class="nav-link <?= ($activePage === 'finance') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>💰 Pembayaran & Piutang</span>
                    <?php if ($badges['finance'] > 0): ?>
                        <span class="badge badge-red"><?= $badges['finance'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=reports" class="nav-link <?= ($activePage === 'reports') ? 'active' : '' ?>">📒 Buku Kas & Laporan</a>
            <?php endif; ?>

            <?php if (Auth::can(['driver'])): ?>
                <div class="nav-section">Tugas Lapangan</div>
                <a href="index.php?page=orders" class="nav-link <?= ($activePage === 'orders') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>🚛 Tugas Pengiriman Saya</span>
                    <?php if ($badges['orders'] > 0): ?>
                        <span class="badge badge-red"><?= $badges['orders'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=operations" class="nav-link <?= ($activePage === 'operations') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>⛽ Biaya BBM & Setor COD</span>
                    <?php if (($badges['operations'] ?? 0) > 0): ?>
                        <span class="badge badge-red"><?= $badges['operations'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if (Auth::can(['customer'])): ?>
                <div class="nav-section">Layanan Pelanggan</div>
                <a href="index.php?page=orders" class="nav-link <?= ($activePage === 'orders') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>💧 Pesan Air & Pengiriman</span>
                    <?php if ($badges['orders'] > 0): ?>
                        <span class="badge badge-blue"><?= $badges['orders'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=customer_bills" class="nav-link <?= ($activePage === 'customer_bills') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>🧾 Tagihan & Invoice Saya</span>
                    <?php if ($badges['customer_bills'] > 0): ?>
                        <span class="badge badge-red"><?= $badges['customer_bills'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if (Auth::can(['super_admin'])): ?>
                <div class="nav-section">Kontrol Super Admin</div>
                <a href="index.php?page=settings" class="nav-link <?= ($activePage === 'settings') ? 'active' : '' ?>">⚙️ Identitas & Profil App</a>
                <a href="index.php?page=announcements" class="nav-link <?= ($activePage === 'announcements') ? 'active' : '' ?>" style="justify-content:space-between;">
                    <span>📢 Info & Maintenance</span>
                    <?php if ($maintMode === '1'): ?>
                        <span class="badge badge-red">ON</span>
                    <?php endif; ?>
                </a>
                <a href="index.php?page=users" class="nav-link <?= ($activePage === 'users') ? 'active' : '' ?>">👥 Akun Pengguna</a>
                <a href="index.php?page=security_logs" class="nav-link <?= ($activePage === 'security_logs') ? 'active' : '' ?>">🛡️ Jejak Keamanan</a>
            <?php endif; ?>

            <div class="nav-section">Akun Saya</div>
            <a href="index.php?page=profile" class="nav-link <?= ($activePage === 'profile') ? 'active' : '' ?>">🔐 Ganti Password</a>
            <a href="index.php?page=logout" class="nav-link" style="color:#fca5a5;">🚪 Keluar</a>
        </nav>

        <div class="sidebar-footer">
            <div>WA Official: <strong><?= Security::e($officialWa) ?></strong></div>
            <div>Email: <?= Security::e($officialEm) ?></div>
        </div>
    </aside>

    <div class="main-content">
        <header class="topbar">
            <div>
                <strong><?= Security::e($pageTitle ?? 'Dashboard') ?></strong>
            </div>
            <div style="font-size:0.85rem;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <?php if ($notif['total'] > 0): ?>
                    <span class="badge badge-red">🔔 <?= $notif['total'] ?> Perlu Tindak Lanjut</span>
                <?php endif; ?>
                <span>Halo, <strong><?= Security::e($currentUser['full_name'] ?? '') ?></strong></span>
                <span class="badge badge-blue"><?= Security::e(Helper::roleLabel($role)) ?></span>
            </div>
        </header>

        <main class="page-body">
            <?php if ($maintMode === '1' && $role === 'super_admin'): ?>
                <div class="alert alert-error" style="display:flex;justify-content:space-between;align-items:center;">
                    <span>⚠️ <strong>MODE MAINTENANCE SEDANG AKTIF:</strong> Pengguna selain Super Admin tidak dapat masuk ke sistem.</span>
                    <a href="index.php?page=announcements" class="btn btn-outline btn-sm">Matikan Maintenance</a>
                </div>
            <?php endif; ?>

            <?php foreach ($announcements as $ann): ?>
                <?php
                $annClass = match ($ann['priority']) {
                    'urgent'  => 'alert-error',
                    'warning' => 'alert-warning',
                    default   => 'alert-success',
                };
                ?>
                <div class="alert <?= $annClass ?>">
                    <strong>📢 <?= Security::e($ann['title']) ?>:</strong> <?= Security::e($ann['content']) ?>
                </div>
            <?php endforeach; ?>

            <?php if (!empty($notif['items'])): ?>
                <div class="card" style="padding:14px 18px;border-left:4px solid #dc2626;background:#fffafa;">
                    <div style="font-weight:700;font-size:0.88rem;color:#991b1b;margin-bottom:8px;">
                        🔔 Notifikasi Penting (Otomatis hilang setelah ditindaklanjuti):
                    </div>
                    <?php foreach ($notif['items'] as $n): ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:6px 0;border-top:1px solid #fee2e2;font-size:0.86rem;">
                            <span>• <?= Security::e($n['text']) ?></span>
                            <a href="<?= Security::e($n['link']) ?>" class="btn btn-primary btn-sm"><?= Security::e($n['label']) ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($flash): ?>
                <div class="alert alert-<?= Security::e($flash['type']) ?>">
                    <?= Security::e($flash['message']) ?>
                </div>
            <?php endif; ?>