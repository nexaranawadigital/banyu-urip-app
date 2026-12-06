<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH . '/public');

require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/core/Security.php';
require_once BASE_PATH . '/core/Helper.php';
require_once BASE_PATH . '/core/Settings.php';
require_once BASE_PATH . '/core/Auth.php';
require_once BASE_PATH . '/core/Notifications.php';

if (($_ENV['APP_ENV'] ?? 'local') === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
} else {
    ini_set('display_errors', '1');
}

Security::startSecureSession();