<?php
declare(strict_types=1);

class AnnouncementController
{
    public static function handleToggleMaintenance(PDO $pdo): void
    {
        Auth::requireRole(['super_admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('announcements');
        }

        $mode    = ($_POST['maintenance_mode'] ?? '0') === '1' ? '1' : '0';
        $message = trim((string)($_POST['maintenance_message'] ?? ''));

        if ($message === '') {
            $message = 'Sistem sedang dalam pemeliharaan berkala. Silakan coba beberapa saat lagi.';
        }

        Settings::updateValue($pdo, 'maintenance_mode', $mode);
        Settings::updateValue($pdo, 'maintenance_message', $message);

        $statusLabel = ($mode === '1') ? 'AKTIF (Terkunci untuk non-Super Admin)' : 'NONAKTIF (Operasional Normal)';
        Security::logEvent($pdo, (int)Auth::user()['id'], 'MAINTENANCE_MODE', "Mengubah Mode Maintenance menjadi: {$statusLabel}");
        Helper::setFlash('success', "Status Mode Maintenance diperbarui: {$statusLabel}");
        Helper::redirect('announcements');
    }

    public static function handleCreateAnnouncement(PDO $pdo): void
    {
        Auth::requireRole(['super_admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('announcements');
        }

        $title      = trim((string)($_POST['title'] ?? ''));
        $content    = trim((string)($_POST['content'] ?? ''));
        $targetRole = $_POST['target_role'] ?? 'all';
        $priority   = $_POST['priority'] ?? 'info';
        $expiresAt  = trim((string)($_POST['expires_at'] ?? ''));

        if ($title === '' || $content === '') {
            Helper::setFlash('error', 'Judul dan isi pengumuman wajib diisi.');
            Helper::redirect('announcements');
        }

        if (!in_array($targetRole, ['all', 'customer', 'driver', 'admin'], true)) {
            $targetRole = 'all';
        }
        if (!in_array($priority, ['info', 'warning', 'urgent'], true)) {
            $priority = 'info';
        }

        $stmt = $pdo->prepare(
            "INSERT INTO announcements (title, content, target_role, priority, is_active, expires_at, created_by) 
             VALUES (:title, :content, :target, :prio, 1, :exp, :creator)"
        );
        $stmt->execute([
            'title'   => $title,
            'content' => $content,
            'target'  => $targetRole,
            'prio'    => $priority,
            'exp'     => $expiresAt !== '' ? $expiresAt : null,
            'creator' => (int)Auth::user()['id'],
        ]);

        Security::logEvent($pdo, (int)Auth::user()['id'], 'CREATE_ANNOUNCEMENT', "Menerbitkan informasi: {$title}");
        Helper::setFlash('success', 'Informasi / pengumuman berhasil diterbitkan.');
        Helper::redirect('announcements');
    }

    public static function handleToggleAnnouncement(PDO $pdo): void
    {
        Auth::requireRole(['super_admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Permintaan tidak valid.');
            Helper::redirect('announcements');
        }

        $id = (int)($_POST['announcement_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE announcements SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
        $stmt->execute(['id' => $id]);

        Helper::setFlash('success', 'Status tayang pengumuman diperbarui.');
        Helper::redirect('announcements');
    }
}