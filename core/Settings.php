<?php
declare(strict_types=1);

class Settings
{
    private static ?array $cache = null;

    /**
     * Mengambil semua pengaturan dari tabel app_settings (di-cache agar cepat)
     */
    public static function all(PDO $pdo): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $stmt = $pdo->query("SELECT * FROM app_settings ORDER BY id ASC");
        $rows = $stmt->fetchAll();

        $mapped = [];
        foreach ($rows as $row) {
            $mapped[$row['setting_key']] = $row;
        }

        self::$cache = $mapped;
        return self::$cache;
    }

    /**
     * Mengambil satu nilai pengaturan berdasarkan kuncinya
     */
    public static function get(PDO $pdo, string $key, string $default = ''): string
    {
        $all = self::all($pdo);
        return $all[$key]['setting_value'] ?? $default;
    }

    /**
     * Mengelompokkan pengaturan untuk form UI Super Admin
     */
    public static function getAllGrouped(PDO $pdo): array
    {
        $all = self::all($pdo);
        $grouped = [
            'identity'    => [],
            'contact'     => [],
            'finance'     => [],
            'operational' => [],
        ];

        foreach ($all as $item) {
            $group = $item['setting_group'];
            if (isset($grouped[$group])) {
                $grouped[$group][] = $item;
            }
        }

        return $grouped;
    }

    /**
     * Menyimpan perubahan nilai pengaturan dari antarmuka Super Admin
     */
    public static function updateValue(PDO $pdo, string $key, string $value): void
    {
        $stmt = $pdo->prepare("UPDATE app_settings SET setting_value = :val WHERE setting_key = :key");
        $stmt->execute([
            'val' => $value,
            'key' => $key,
        ]);
        self::$cache = null; // Reset cache agar tampilan langsung berubah
    }
}