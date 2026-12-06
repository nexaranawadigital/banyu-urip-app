<?php
declare(strict_types=1);

class SettingsController
{
    public static function handleUpdateSettings(PDO $pdo): void
    {
        Auth::requireRole(['super_admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            Helper::redirect('settings');
        }

        $allSettings = Settings::all($pdo);

        foreach ($allSettings as $key => $meta) {
            if ($meta['input_type'] === 'image') {
                if (!empty($_FILES[$key]['name']) && ($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $upload = Security::uploadSafeImage($_FILES[$key], PUBLIC_PATH . '/assets/img', 'logo');
                    if (!$upload['ok']) {
                        Helper::setFlash('error', 'Upload Logo Gagal: ' . $upload['error']);
                        Helper::redirect('settings');
                    }
                    Settings::updateValue($pdo, $key, 'assets/img/' . $upload['filename']);
                }
                continue;
            }

            if (isset($_POST[$key])) {
                $val = trim((string)$_POST[$key]);
                if ($meta['input_type'] === 'number') {
                    $val = (string)max(0, (int)preg_replace('/[^0-9]/', '', $val));
                }
                Settings::updateValue($pdo, $key, $val);
            }
        }

        Security::logEvent($pdo, (int)Auth::user()['id'], 'UPDATE_SETTINGS', 'Super Admin memperbarui profil & identitas aplikasi.');
        Helper::setFlash('success', 'Identitas & profil aplikasi berhasil disimpan! Perubahan langsung aktif di seluruh sistem.');
        Helper::redirect('settings');
    }

    public static function handleCreateUser(PDO $pdo): void
    {
        Auth::requireRole(['super_admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('users');
        }

        $fullName   = trim((string)($_POST['full_name'] ?? ''));
        $username   = trim((string)($_POST['username'] ?? ''));
        $phoneWa    = trim((string)($_POST['phone_wa'] ?? ''));
        $email      = trim((string)($_POST['email'] ?? ''));
        $role       = $_POST['role'] ?? 'driver';
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $password   = (string)($_POST['password'] ?? '');

        if ($fullName === '' || $username === '' || $phoneWa === '' || strlen($password) < 8) {
            Helper::setFlash('error', 'Nama, username, nomor WA wajib diisi, dan password minimal 8 karakter.');
            Helper::redirect('users');
        }

        if (!in_array($role, ['super_admin', 'admin', 'driver', 'customer'], true)) {
            $role = 'driver';
        }

        if ($role === 'customer') {
            if ($customerId <= 0) {
                Helper::setFlash('error', 'Untuk akun Pelanggan, wajib memilih profil Pelanggan B2B/B2C yang ditautkan.');
                Helper::redirect('users');
            }
            $cekCust = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE id = :cid");
            $cekCust->execute(['cid' => $customerId]);
            if ((int)$cekCust->fetchColumn() === 0) {
                Helper::setFlash('error', 'Data pelanggan yang dipilih tidak ditemukan.');
                Helper::redirect('users');
            }
        } else {
            $customerId = 0;
        }

        $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :u");
        $cek->execute(['u' => $username]);
        if ((int)$cek->fetchColumn() > 0) {
            Helper::setFlash('error', "Username '{$username}' sudah digunakan. Pilih username lain.");
            Helper::redirect('users');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO users (full_name, username, email, phone_wa, password_hash, role, customer_id, is_active) 
             VALUES (:name, :user, :email, :wa, :hash, :role, :cid, 1)"
        );
        $stmt->execute([
            'name'  => $fullName,
            'user'  => $username,
            'email' => $email !== '' ? $email : null,
            'wa'    => $phoneWa,
            'hash'  => password_hash($password, PASSWORD_DEFAULT),
            'role'  => $role,
            'cid'   => $customerId > 0 ? $customerId : null,
        ]);

        Security::logEvent($pdo, (int)Auth::user()['id'], 'CREATE_USER', "Menambahkan akun baru: {$username} ({$role})");
        Helper::setFlash('success', "Akun pengguna '{$fullName}' berhasil ditambahkan.");
        Helper::redirect('users');
    }

    public static function handleToggleUserStatus(PDO $pdo): void
    {
        Auth::requireRole(['super_admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Permintaan tidak valid.');
            Helper::redirect('users');
        }

        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId === (int)Auth::user()['id']) {
            Helper::setFlash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            Helper::redirect('users');
        }

        $stmt = $pdo->prepare("UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
        $stmt->execute(['id' => $targetId]);

        Security::logEvent($pdo, (int)Auth::user()['id'], 'TOGGLE_USER', "Mengubah status aktif user ID #{$targetId}");
        Helper::setFlash('success', 'Status akses pengguna berhasil diperbarui.');
        Helper::redirect('users');
    }
}