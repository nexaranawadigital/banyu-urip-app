<?php
declare(strict_types=1);

class Auth
{
    public static function attemptLogin(PDO $pdo, string $username, string $password): array
    {
        $ip = Security::getClientIp();
        $username = trim($username);

        if (Security::isLoginBlocked($pdo, $ip)) {
            Security::logEvent($pdo, null, 'LOGIN_BLOCKED', "IP diblokir karena percobaan login berulang untuk username: {$username}");
            return [
                'ok' => false,
                'error' => 'Terlalu banyak percobaan login gagal. Demi keamanan, akses dikunci selama 15 menit.'
            ];
        }

        if ($username === '' || $password === '') {
            return ['ok' => false, 'error' => 'Username dan password wajib diisi.'];
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username AND is_active = 1 LIMIT 1");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Security::recordFailedLogin($pdo, $ip, $username);
            Security::logEvent($pdo, $user['id'] ?? null, 'LOGIN_FAILED', "Gagal login dengan username: {$username}");
            return ['ok' => false, 'error' => 'Username atau password salah, atau akun dinonaktifkan.'];
        }

        // Jika Mode Maintenance aktif, hanya Super Admin yang diizinkan masuk
        $isMaintenance = Settings::get($pdo, 'maintenance_mode', '0') === '1';
        if ($isMaintenance && $user['role'] !== 'super_admin') {
            return [
                'ok' => false,
                'error' => 'Sistem sedang dalam Mode Maintenance. Hanya Super Admin yang dapat mengakses saat ini.'
            ];
        }

        Security::clearLoginAttempts($pdo, $ip);
        session_regenerate_id(true);

        $_SESSION['auth_user'] = [
            'id'          => (int)$user['id'],
            'full_name'   => $user['full_name'],
            'username'    => $user['username'],
            'role'        => $user['role'],
            'customer_id' => $user['customer_id'] !== null ? (int)$user['customer_id'] : null,
        ];
        $_SESSION['_last_regeneration'] = time();

        $upd = $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
        $upd->execute(['id' => $user['id']]);

        Security::logEvent($pdo, (int)$user['id'], 'LOGIN_SUCCESS', "Login berhasil sebagai {$user['role']}");

        return ['ok' => true];
    }

    public static function check(): bool
    {
        return !empty($_SESSION['auth_user']['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION['auth_user'] ?? null;
    }

    /**
     * Mengecek izin akses tanpa redirect (digunakan agar menu yang dibatasi tidak tampil sama sekali)
     */
    public static function can(array $allowedRoles): bool
    {
        if (!self::check()) {
            return false;
        }
        $currentRole = $_SESSION['auth_user']['role'] ?? '';
        return in_array($currentRole, $allowedRoles, true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            Helper::setFlash('warning', 'Silakan masuk terlebih dahulu untuk mengakses sistem.');
            Helper::redirect('login');
        }
    }

    /**
     * Pembatasan akses ketat di setiap halaman & endpoint POST/GET
     */
    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();
        $currentRole = $_SESSION['auth_user']['role'] ?? '';
        if (!in_array($currentRole, $allowedRoles, true)) {
            http_response_code(403);
            Helper::setFlash('error', 'Akses dibatasi: Halaman atau tindakan tersebut tidak tersedia untuk peran Anda.');
            Helper::redirect('dashboard');
        }
    }

    public static function changePassword(PDO $pdo, int $userId, string $oldPassword, string $newPassword): array
    {
        if (strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => 'Password baru minimal harus 8 karakter.'];
        }

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $userId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($oldPassword, (string)$hash)) {
            return ['ok' => false, 'error' => 'Password lama tidak sesuai.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        $upd->execute(['hash' => $newHash, 'id' => $userId]);

        Security::logEvent($pdo, $userId, 'CHANGE_PASSWORD', 'Pengguna memperbarui password akun.');
        return ['ok' => true];
    }

    public static function logout(PDO $pdo): void
    {
        $userId = $_SESSION['auth_user']['id'] ?? null;
        if ($userId) {
            Security::logEvent($pdo, (int)$userId, 'LOGOUT', 'Pengguna keluar dari sistem.');
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}