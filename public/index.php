<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once BASE_PATH . '/modules/auth/AuthController.php';
require_once BASE_PATH . '/modules/settings/SettingsController.php';
require_once BASE_PATH . '/modules/settings/AnnouncementController.php';
require_once BASE_PATH . '/modules/customers/CustomerController.php';
require_once BASE_PATH . '/modules/fleet/FleetController.php';
require_once BASE_PATH . '/modules/orders/OrderController.php';
require_once BASE_PATH . '/modules/operations/FieldOperationsController.php';
require_once BASE_PATH . '/modules/notifications/WhatsAppHelper.php';
require_once BASE_PATH . '/modules/finance/FinanceController.php';
require_once BASE_PATH . '/modules/reports/ReportController.php';

$pdo = getDatabaseConnection();
$page = $_GET['page'] ?? (Auth::check() ? 'dashboard' : 'login');

// Gatekeeper Mode Maintenance: Blokir seluruh akses non-Super Admin saat maintenance aktif
$isMaintenance = Settings::get($pdo, 'maintenance_mode', '0') === '1';
if ($isMaintenance && !in_array($page, ['login', 'logout'], true)) {
    if (!Auth::check() || (Auth::user()['role'] ?? '') !== 'super_admin') {
        http_response_code(503);
        require BASE_PATH . '/views/maintenance.php';
        exit;
    }
}

switch ($page) {
    case 'login':
        if (Auth::check()) {
            Helper::redirect('dashboard');
        }
        AuthController::handleLogin($pdo);
        require BASE_PATH . '/views/auth/login.php';
        break;

    case 'logout':
        Auth::logout($pdo);
        Helper::redirect('login');
        break;

    case 'dashboard':
        Auth::requireLogin();
        $activePage = 'dashboard';
        $pageTitle  = 'Dashboard Utama';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/dashboard/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'customers':
        Auth::requireRole(['super_admin', 'admin']);
        $action = $_GET['action'] ?? '';
        if ($action === 'create') {
            CustomerController::handleCreate($pdo);
        } elseif ($action === 'toggle') {
            CustomerController::handleToggleStatus($pdo);
        }
        $activePage = 'customers';
        $pageTitle  = 'Manajemen Pelanggan B2B & B2C';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/customers/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'fleet':
        Auth::requireRole(['super_admin', 'admin']);
        if (($_GET['action'] ?? '') === 'update') {
            FleetController::handleUpdateTruck($pdo);
        }
        $activePage = 'fleet';
        $pageTitle  = 'Manajemen Armada 3 Truk Tangki (8.000 L)';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/fleet/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'orders':
        Auth::requireRole(['super_admin', 'admin', 'driver', 'customer']);
        $action = $_GET['action'] ?? '';
        if ($action === 'create') {
            OrderController::handleCreate($pdo);
        } elseif ($action === 'assign') {
            OrderController::handleAssignFleet($pdo);
        } elseif ($action === 'start') {
            OrderController::handleStartDelivery($pdo);
        } elseif ($action === 'complete') {
            OrderController::handleCompleteDelivery($pdo);
        }
        $activePage = 'orders';
        $pageTitle  = 'Order Pengiriman & Surat Jalan Digital';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/orders/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'delivery_note':
        Auth::requireRole(['super_admin', 'admin', 'driver', 'customer']);
        require BASE_PATH . '/views/orders/delivery_note.php';
        break;

    case 'operations':
        Auth::requireRole(['super_admin', 'admin', 'driver']);
        $action = $_GET['action'] ?? '';
        if ($action === 'expense') {
            FieldOperationsController::handleCreateExpense($pdo);
        } elseif ($action === 'remit') {
            FieldOperationsController::handleSubmitRemittance($pdo);
        } elseif ($action === 'verify_remit') {
            FieldOperationsController::handleVerifyRemittance($pdo);
        }
        $activePage = 'operations';
        $pageTitle  = 'Biaya Operasional Lapangan & Setoran Tunai Sopir';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/operations/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;    

    case 'finance':
        Auth::requireRole(['super_admin', 'admin']);
        if (($_GET['action'] ?? '') === 'pay') {
            FinanceController::handleRecordPayment($pdo);
        }
        $activePage = 'finance';
        $pageTitle  = 'Keuangan, Verifikasi Pembayaran & Piutang Tempo';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/finance/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'invoice':
        Auth::requireRole(['super_admin', 'admin', 'customer']);
        require BASE_PATH . '/views/finance/invoice.php';
        break;

    case 'reports':
        Auth::requireRole(['super_admin', 'admin']);
        $activePage = 'reports';
        $pageTitle  = 'Buku Kas Operasional & Laporan Periodik';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/reports/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'report_print':
        Auth::requireRole(['super_admin', 'admin']);
        require BASE_PATH . '/views/reports/print.php';
        break;    
        
    case 'customer_bills':
        Auth::requireRole(['customer']);
        $activePage = 'customer_bills';
        $pageTitle  = 'Tagihan & Invoice Saya';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/finance/customer_bills.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'settings':
        Auth::requireRole(['super_admin']);
        SettingsController::handleUpdateSettings($pdo);
        $activePage = 'settings';
        $pageTitle  = 'Pengaturan Identitas & Profil Aplikasi';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/settings/index.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'announcements':
        Auth::requireRole(['super_admin']);
        $action = $_GET['action'] ?? '';
        if ($action === 'maintenance') {
            AnnouncementController::handleToggleMaintenance($pdo);
        } elseif ($action === 'create') {
            AnnouncementController::handleCreateAnnouncement($pdo);
        } elseif ($action === 'toggle') {
            AnnouncementController::handleToggleAnnouncement($pdo);
        }
        $activePage = 'announcements';
        $pageTitle  = 'Informasi Pengumuman & Mode Maintenance';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/settings/announcements.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'users':
        Auth::requireRole(['super_admin']);
        $action = $_GET['action'] ?? '';
        if ($action === 'create') {
            SettingsController::handleCreateUser($pdo);
        } elseif ($action === 'toggle') {
            SettingsController::handleToggleUserStatus($pdo);
        }
        $activePage = 'users';
        $pageTitle  = 'Manajemen Akun Pengguna';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/settings/users.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'security_logs':
        Auth::requireRole(['super_admin']);
        $activePage = 'security_logs';
        $pageTitle  = 'Audit & Jejak Keamanan Sistem';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/settings/security_logs.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    case 'profile':
        Auth::requireLogin();
        AuthController::handleChangePassword($pdo);
        $activePage = 'profile';
        $pageTitle  = 'Keamanan & Ganti Password';
        require BASE_PATH . '/views/layouts/header.php';
        require BASE_PATH . '/views/auth/profile.php';
        require BASE_PATH . '/views/layouts/footer.php';
        break;

    default:
        Helper::redirect(Auth::check() ? 'dashboard' : 'login');
}