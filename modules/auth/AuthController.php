<?php
declare(strict_types=1);

class AuthController
{
    public static function handleLogin(PDO $pdo): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
            Helper::redirect('login');
        }

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = Auth::attemptLogin($pdo, $username, $password);
        if (!$result['ok']) {
            Helper::setFlash('error', $result['error']);
            Helper::redirect('login');
        }

        Helper::setFlash('success', 'Selamat datang kembali, ' . Auth::user()['full_name'] . '!');
        Helper::redirect('dashboard');
    }

    public static function handleChangePassword(PDO $pdo): void
    {
        Auth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('profile');
        }

        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($newPass !== $confirm) {
            Helper::setFlash('error', 'Konfirmasi password baru tidak cocok.');
            Helper::redirect('profile');
        }

        $result = Auth::changePassword($pdo, (int)Auth::user()['id'], $oldPass, $newPass);
        if (!$result['ok']) {
            Helper::setFlash('error', $result['error']);
            Helper::redirect('profile');
        }

        Helper::setFlash('success', 'Password akun berhasil diperbarui! Gunakan password baru ini saat login berikutnya.');
        Helper::redirect('profile');
    }
}