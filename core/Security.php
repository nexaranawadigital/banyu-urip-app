<?php
declare(strict_types=1);

class Security
{
    /**
     * Memulai sesi PHP dengan konfigurasi keamanan tinggi
     */
    public static function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                   || (($_SERVER['SERVER_PORT'] ?? 80) == 443);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        session_start();

        // Regenerasi ID sesi otomatis tiap 30 menit untuk mencegah Session Hijacking
        if (!isset($_SESSION['_last_regeneration'])) {
            $_SESSION['_last_regeneration'] = time();
        } elseif (time() - $_SESSION['_last_regeneration'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['_last_regeneration'] = time();
        }
    }

    /**
     * Membuat & memvalidasi CSRF Token pada setiap form
     */
    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if (empty($_SESSION['_csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    /**
     * Sanitasi output HTML untuk mencegah serangan XSS
     */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Mendapatkan alamat IP asli pengguna secara aman
     */
    public static function getClientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Cek apakah IP sedang diblokir karena salah login 5x dalam 15 menit terakhir
     */
    public static function isLoginBlocked(PDO $pdo, string $ip): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM login_attempts 
             WHERE ip_address = :ip AND attempted_at > (NOW() - INTERVAL 15 MINUTE)"
        );
        $stmt->execute(['ip' => $ip]);
        return (int)$stmt->fetchColumn() >= 5;
    }

    public static function recordFailedLogin(PDO $pdo, string $ip, string $username): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO login_attempts (ip_address, username_attempted, attempted_at) 
             VALUES (:ip, :username, NOW())"
        );
        $stmt->execute(['ip' => $ip, 'username' => mb_substr($username, 0, 50)]);
    }

    public static function clearLoginAttempts(PDO $pdo, string $ip): void
    {
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = :ip");
        $stmt->execute(['ip' => $ip]);
    }

    /**
     * Mencatat aktivitas penting ke tabel security_logs
     */
    public static function logEvent(PDO $pdo, ?int $userId, string $action, string $description): void
    {
        $stmt = $pdo->prepare(
            "INSERT INTO security_logs (user_id, action, description, ip_address, user_agent) 
             VALUES (:uid, :action, :desc, :ip, :ua)"
        );
        $stmt->execute([
            'uid'    => $userId,
            'action' => $action,
            'desc'   => $description,
            'ip'     => self::getClientIp(),
            'ua'     => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255),
        ]);
    }

    /**
     * Validasi & simpan upload gambar aman (Logo, Bukti Transfer, Foto Bongkar Air)
     */
    public static function uploadSafeImage(array $file, string $targetDir, string $prefix = 'img'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Gagal mengunggah file gambar.'];
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Ukuran file maksimal 2 MB.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowedMimes[$mimeType])) {
            return ['ok' => false, 'error' => 'Format file tidak diizinkan. Gunakan JPG, PNG, atau WEBP.'];
        }

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $safeFileName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mimeType];
        $destination = rtrim($targetDir, '/') . '/' . $safeFileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file ke server.'];
        }

        return ['ok' => true, 'filename' => $safeFileName];
    }

    /**
     * Memvalidasi dan menyimpan gambar tanda tangan digital (Canvas PNG Base64) secara aman
     */
    public static function saveBase64Signature(?string $dataUrl, string $targetDir, string $prefix = 'ttd'): array
    {
        if (empty($dataUrl) || !str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return ['ok' => false, 'error' => 'Tanda tangan digital penerima wajib diisi.'];
        }

        $base64Data = substr($dataUrl, strlen('data:image/png;base64,'));
        $binary = base64_decode($base64Data, true);

        if ($binary === false || strlen($binary) < 150) {
            return ['ok' => false, 'error' => 'Goresan tanda tangan tidak valid atau masih kosong.'];
        }

        if (strlen($binary) > 512 * 1024) {
            return ['ok' => false, 'error' => 'Ukuran data tanda tangan terlalu besar (maksimal 500 KB).'];
        }

        $imgInfo = @getimagesizefromstring($binary);
        if ($imgInfo === false || ($imgInfo[2] ?? 0) !== IMAGETYPE_PNG) {
            return ['ok' => false, 'error' => 'Format tanda tangan ditolak oleh filter keamanan.'];
        }

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $safeFileName = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.png';
        $destination  = rtrim($targetDir, '/') . '/' . $safeFileName;

        if (file_put_contents($destination, $binary) === false) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file tanda tangan ke server.'];
        }

        return ['ok' => true, 'filename' => $safeFileName];
    }
}