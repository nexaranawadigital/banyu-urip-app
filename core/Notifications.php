<?php
declare(strict_types=1);

class Notifications
{
    /**
     * Menghitung notifikasi aktif per peran yang otomatis berkurang/hilang setelah ditindaklanjuti
     */
    public static function getSummary(PDO $pdo, array $user): array
    {
        $role = $user['role'] ?? '';
        $items = [];
        $badges = [
            'orders'         => 0,
            'operations'     => 0,
            'finance'        => 0,
            'customer_bills' => 0,
        ];

        if (in_array($role, ['super_admin', 'admin'], true)) {
            // 1. Order mandiri dari portal pelanggan yang menunggu penugasan truk
            $pendingSelfOrders = (int)$pdo->query(
                "SELECT COUNT(*) FROM orders WHERE order_source = 'customer_portal' AND delivery_status = 'pending'"
            )->fetchColumn();
            if ($pendingSelfOrders > 0) {
                $badges['orders'] += $pendingSelfOrders;
                $items[] = [
                    'type'  => 'warning',
                    'text'  => "{$pendingSelfOrders} pesanan mandiri pelanggan menunggu penugasan truk.",
                    'link'  => 'index.php?page=orders',
                    'label' => 'Tindak Lanjuti',
                ];
            }

            // 2. Setoran tunai sopir yang menunggu verifikasi Owner/Admin
            $pendingRemit = (int)$pdo->query(
                "SELECT COUNT(*) FROM driver_remittances WHERE status = 'pending'"
            )->fetchColumn();
            if ($pendingRemit > 0) {
                $badges['operations'] += $pendingRemit;
                $items[] = [
                    'type'  => 'warning',
                    'text'  => "{$pendingRemit} setoran tunai sopir menunggu verifikasi masuk kas.",
                    'link'  => 'index.php?page=operations',
                    'label' => 'Verifikasi Sekarang',
                ];
            }

            // 3. Tagihan jatuh tempo (overdue) yang belum lunas
            $overdueCount = (int)$pdo->query(
                "SELECT COUNT(*) FROM orders WHERE payment_status = 'overdue' AND delivery_status != 'cancelled'"
            )->fetchColumn();
            if ($overdueCount > 0) {
                $badges['finance'] += $overdueCount;
                $items[] = [
                    'type'  => 'error',
                    'text'  => "{$overdueCount} tagihan pelanggan melewati jatuh tempo (Overdue).",
                    'link'  => 'index.php?page=finance',
                    'label' => 'Lihat Tagihan',
                ];
            }
        } elseif ($role === 'driver') {
            $driverId = (int)$user['id'];

            // 1. Tugas pengiriman aktif untuk sopir ini
            $stmtDel = $pdo->prepare(
                "SELECT COUNT(*) FROM orders WHERE driver_id = :did AND delivery_status IN ('assigned', 'on_the_way')"
            );
            $stmtDel->execute(['did' => $driverId]);
            $activeDel = (int)$stmtDel->fetchColumn();
            if ($activeDel > 0) {
                $badges['orders'] += $activeDel;
                $items[] = [
                    'type'  => 'warning',
                    'text'  => "Anda memiliki {$activeDel} tugas pengiriman aktif yang perlu diselesaikan.",
                    'link'  => 'index.php?page=orders',
                    'label' => 'Buka Tugas Kirim',
                ];
            }

            // 2. Uang tunai COD yang masih dipegang sopir dan belum disetorkan
            $stmtCash = $pdo->prepare(
                "SELECT COUNT(*) FROM orders WHERE driver_id = :did AND payment_method = 'cash' AND delivery_status = 'delivered' AND driver_cash_status = 'held_by_driver'"
            );
            $stmtCash->execute(['did' => $driverId]);
            $heldCash = (int)$stmtCash->fetchColumn();
            if ($heldCash > 0) {
                $badges['operations'] += $heldCash;
                $items[] = [
                    'type'  => 'error',
                    'text'  => "{$heldCash} transaksi tunai (COD) sudah dibongkar dan menunggu setoran ke Owner.",
                    'link'  => 'index.php?page=operations',
                    'label' => 'Proses Setoran',
                ];
            }
        } elseif ($role === 'customer' && !empty($user['customer_id'])) {
            $cid = (int)$user['customer_id'];

            // 1. Pengiriman sedang diproses / di jalan
            $stmtShip = $pdo->prepare(
                "SELECT COUNT(*) FROM orders WHERE customer_id = :cid AND delivery_status IN ('pending', 'assigned', 'on_the_way')"
            );
            $stmtShip->execute(['cid' => $cid]);
            $activeShip = (int)$stmtShip->fetchColumn();
            if ($activeShip > 0) {
                $badges['orders'] += $activeShip;
                $items[] = [
                    'type'  => 'warning',
                    'text'  => "{$activeShip} pesanan air Anda sedang diproses / dalam perjalanan.",
                    'link'  => 'index.php?page=orders',
                    'label' => 'Pantau Status',
                ];
            }

            // 2. Tagihan belum lunas
            $stmtBill = $pdo->prepare(
                "SELECT COUNT(*) FROM orders WHERE customer_id = :cid AND payment_status IN ('unpaid', 'partial', 'overdue') AND delivery_status != 'cancelled'"
            );
            $stmtBill->execute(['cid' => $cid]);
            $unpaidBills = (int)$stmtBill->fetchColumn();
            if ($unpaidBills > 0) {
                $badges['customer_bills'] += $unpaidBills;
                $items[] = [
                    'type'  => 'error',
                    'text'  => "Terdapat {$unpaidBills} tagihan / invoice yang menunggu pembayaran.",
                    'link'  => 'index.php?page=customer_bills',
                    'label' => 'Lihat Tagihan',
                ];
            }
        }

        return [
            'total'  => count($items),
            'items'  => $items,
            'badges' => $badges,
        ];
    }

    /**
     * Mengambil pengumuman aktif sesuai peran pengguna
     */
    public static function getActiveAnnouncements(PDO $pdo, string $role): array
    {
        if ($role === 'super_admin') {
            $stmt = $pdo->query(
                "SELECT * FROM announcements WHERE is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) ORDER BY FIELD(priority, 'urgent', 'warning', 'info'), id DESC"
            );
            return $stmt->fetchAll();
        }

        $stmt = $pdo->prepare(
            "SELECT * FROM announcements 
             WHERE is_active = 1 
               AND (expires_at IS NULL OR expires_at >= CURDATE())
               AND target_role IN ('all', :role)
             ORDER BY FIELD(priority, 'urgent', 'warning', 'info'), id DESC"
        );
        $stmt->execute(['role' => $role]);
        return $stmt->fetchAll();
    }
}