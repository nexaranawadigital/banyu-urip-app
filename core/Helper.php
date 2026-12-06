<?php
declare(strict_types=1);

class Helper
{
    public static function rupiah(float|int|string $amount): string
    {
        return 'Rp ' . number_format((float)$amount, 0, ',', '.');
    }

    public static function tanggalIndo(?string $date): string
    {
        if (empty($date)) {
            return '-';
        }
        $bulan = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
        ];
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return $date;
        }
        $tgl = date('d', $timestamp);
        $bln = $bulan[(int)date('n', $timestamp)];
        $thn = date('Y', $timestamp);
        return "{$tgl} {$bln} {$thn}";
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'super_admin' => 'Super Admin (Owner)',
            'admin'       => 'Admin Operasional',
            'driver'      => 'Sopir Armada',
            'customer'    => 'Pelanggan (B2B/B2C)',
            default       => ucfirst($role),
        };
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['_flash'] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    public static function getFlash(): ?array
    {
        if (empty($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    public static function redirect(string $page): never
    {
        header('Location: index.php?page=' . urlencode($page));
        exit;
    }
}