<?php
declare(strict_types=1);

class OrderController
{
    /**
     * Membuat order pengiriman (oleh Admin maupun Pemesanan Mandiri Pelanggan)
     */
    public static function handleCreate(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin', 'customer']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('orders');
        }

        $user          = Auth::user();
        $isCustomer    = ($user['role'] ?? '') === 'customer';
        $orderSource   = $isCustomer ? 'customer_portal' : 'admin';

        // Jika login sebagai pelanggan, kunci customer_id wajib milik akunnya sendiri
        $customerId    = $isCustomer ? (int)($user['customer_id'] ?? 0) : (int)($_POST['customer_id'] ?? 0);
        $scheduledDate = trim((string)($_POST['scheduled_date'] ?? date('Y-m-d')));
        $tankCount     = max(1, (int)($_POST['tank_count'] ?? 1));
        $paymentMethod = $_POST['payment_method'] ?? 'cash';
        $truckId       = $isCustomer ? 0 : (int)($_POST['truck_id'] ?? 0);
        $driverId      = $isCustomer ? 0 : (int)($_POST['driver_id'] ?? 0);
        $notes         = trim((string)($_POST['notes'] ?? ''));

        if ($scheduledDate < date('Y-m-d')) {
            Helper::setFlash('error', 'Tanggal jadwal pengiriman tidak boleh mundur ke hari kemarin.');
            Helper::redirect('orders');
        }

        if (!in_array($paymentMethod, ['cash', 'transfer', 'tempo'], true)) {
            $paymentMethod = 'cash';
        }

        $stmtCust = $pdo->prepare("SELECT * FROM customers WHERE id = :id AND is_active = 1 LIMIT 1");
        $stmtCust->execute(['id' => $customerId]);
        $customer = $stmtCust->fetch();

        if (!$customer) {
            Helper::setFlash('error', 'Profil pelanggan tidak ditemukan atau sedang nonaktif.');
            Helper::redirect('orders');
        }

        // Validasi segmen & metode pembayaran tempo
        if ($paymentMethod === 'tempo' && ($customer['customer_type'] !== 'B2B' || (int)$customer['payment_terms_days'] <= 0)) {
            Helper::setFlash('error', 'Pembayaran bertempo hanya tersedia untuk pelanggan kontrak B2B.');
            Helper::redirect('orders');
        }

        $defaultPrice = (float)Settings::get($pdo, 'default_price_per_tank', '350000');
        $unitPrice    = ($customer['custom_price_per_tank'] !== null && (float)$customer['custom_price_per_tank'] > 0)
                        ? (float)$customer['custom_price_per_tank']
                        : $defaultPrice;

        $volumeLiters = $tankCount * 8000;
        $totalAmount  = $tankCount * $unitPrice;

        // Cek Plafon Limit Piutang jika metode pembayaran = tempo
        if ($paymentMethod === 'tempo') {
            $stmtDebt = $pdo->prepare(
                "SELECT COALESCE(SUM(o.total_amount - COALESCE(p.paid, 0)), 0) 
                 FROM orders o
                 LEFT JOIN (SELECT order_id, SUM(amount) AS paid FROM payments GROUP BY order_id) p ON p.order_id = o.id
                 WHERE o.customer_id = :cid AND o.payment_status IN ('unpaid', 'partial', 'overdue') AND o.delivery_status != 'cancelled'"
            );
            $stmtDebt->execute(['cid' => $customerId]);
            $currentDebt = (float)$stmtDebt->fetchColumn();
            $creditLimit = (float)$customer['credit_limit'];

            if ($creditLimit > 0 && ($currentDebt + $totalAmount) > $creditLimit) {
                Helper::setFlash(
                    'error',
                    'Pesanan ditolak: Total tagihan melebihi Plafon Limit Piutang B2B (' . Helper::rupiah($creditLimit) .
                    '). Sisa piutang berjalan saat ini: ' . Helper::rupiah($currentDebt) . '.'
                );
                Helper::redirect('orders');
            }
        }

        $termsDays = ($paymentMethod === 'tempo') ? max(1, (int)$customer['payment_terms_days']) : 0;
        $dueDate   = date('Y-m-d', strtotime($scheduledDate . " +{$termsDays} days"));

        $deliveryStatus = 'pending';
        if ($truckId > 0) {
            $deliveryStatus = 'assigned';
            if ($driverId <= 0) {
                $stmtTrk = $pdo->prepare("SELECT default_driver_id FROM trucks WHERE id = :tid");
                $stmtTrk->execute(['tid' => $truckId]);
                $driverId = (int)$stmtTrk->fetchColumn();
            }
        }

        $dateCode = date('Ymd', strtotime($scheduledDate));
        $seq      = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM orders")->fetchColumn();
        $seqPad   = str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
        $orderNo  = "ORD-{$dateCode}-{$seqPad}";
        $sjNo     = "SJ-{$dateCode}-{$seqPad}";

        $stmt = $pdo->prepare(
            "INSERT INTO orders 
            (order_number, delivery_note_number, customer_id, order_source, truck_id, driver_id, order_date, scheduled_date, 
             tank_count, volume_liters, unit_price, total_amount, payment_method, payment_status, due_date, 
             delivery_status, notes, created_by) 
            VALUES 
            (:ord, :sj, :cid, :src, :tid, :did, CURDATE(), :sched, :tanks, :vol, :price, :total, :pmethod, 'unpaid', :due, :dstatus, :notes, :creator)"
        );
        $stmt->execute([
            'ord'     => $orderNo,
            'sj'      => $sjNo,
            'cid'     => $customerId,
            'src'     => $orderSource,
            'tid'     => $truckId > 0 ? $truckId : null,
            'did'     => $driverId > 0 ? $driverId : null,
            'sched'   => $scheduledDate,
            'tanks'   => $tankCount,
            'vol'     => $volumeLiters,
            'price'   => $unitPrice,
            'total'   => $totalAmount,
            'pmethod' => $paymentMethod,
            'due'     => $dueDate,
            'dstatus' => $deliveryStatus,
            'notes'   => $notes !== '' ? $notes : null,
            'creator' => (int)$user['id'],
        ]);

        Security::logEvent($pdo, (int)$user['id'], 'CREATE_ORDER', "Order {$orderNo} ({$orderSource}) untuk {$customer['name']} ({$tankCount} tangki)");
        Helper::setFlash('success', "Pesanan {$orderNo} berhasil dikirim! Tim kami akan segera menjadwalkan armada pengiriman.");
        Helper::redirect('orders');
    }

    public static function handleAssignFleet(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('orders');
        }

        $orderId  = (int)($_POST['order_id'] ?? 0);
        $truckId  = (int)($_POST['truck_id'] ?? 0);
        $driverId = (int)($_POST['driver_id'] ?? 0);

        if ($orderId <= 0 || $truckId <= 0) {
            Helper::setFlash('error', 'Pilih armada truk terlebih dahulu.');
            Helper::redirect('orders');
        }

        if ($driverId <= 0) {
            $stmtTrk = $pdo->prepare("SELECT default_driver_id FROM trucks WHERE id = :tid");
            $stmtTrk->execute(['tid' => $truckId]);
            $driverId = (int)$stmtTrk->fetchColumn();
        }

        if ($driverId <= 0) {
            Helper::setFlash('error', 'Truk ini belum memiliki sopir tetap. Pilih sopir secara manual.');
            Helper::redirect('orders');
        }

        $stmt = $pdo->prepare(
            "UPDATE orders SET truck_id = :tid, driver_id = :did, delivery_status = 'assigned' WHERE id = :oid"
        );
        $stmt->execute(['tid' => $truckId, 'did' => $driverId, 'oid' => $orderId]);

        Helper::setFlash('success', 'Armada truk dan sopir berhasil ditugaskan.');
        Helper::redirect('orders');
    }

    public static function handleStartDelivery(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin', 'driver']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('orders');
        }

        $orderId = (int)($_POST['order_id'] ?? 0);
        $rawGps  = trim((string)($_POST['start_gps'] ?? ''));
        $startGps = preg_match('/^-?\d{1,3}\.\d+,-?\d{1,3}\.\d+$/', $rawGps) ? $rawGps : null;

        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            Helper::setFlash('error', 'Data order tidak ditemukan.');
            Helper::redirect('orders');
        }

        $user = Auth::user();
        if ($user['role'] === 'driver' && (int)$order['driver_id'] !== (int)$user['id']) {
            Helper::setFlash('error', 'Akses ditolak: Ini bukan tugas pengiriman Anda.');
            Helper::redirect('orders');
        }

        $upd = $pdo->prepare(
            "UPDATE orders SET delivery_status = 'on_the_way', started_at = NOW(), start_gps = :gps WHERE id = :id"
        );
        $upd->execute(['gps' => $startGps, 'id' => $orderId]);

        if (!empty($order['truck_id'])) {
            $pdo->prepare("UPDATE trucks SET status = 'on_delivery' WHERE id = :tid")->execute(['tid' => $order['truck_id']]);
        }

        Security::logEvent($pdo, (int)$user['id'], 'START_DELIVERY', "Mulai kirim order {$order['order_number']} (GPS: " . ($startGps ?? 'Tidak aktif') . ")");
        Helper::setFlash('success', 'Status diperbarui: Truk berangkat menuju lokasi pelanggan (Stempel waktu & GPS tercatat).');
        Helper::redirect('orders');
    }

    public static function handleCompleteDelivery(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin', 'driver']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('orders');
        }

        $orderId       = (int)($_POST['order_id'] ?? 0);
        $recipientName = trim((string)($_POST['recipient_name'] ?? ''));
        $signatureData = trim((string)($_POST['recipient_signature'] ?? ''));
        $rawGps        = trim((string)($_POST['delivered_gps'] ?? ''));
        $deliveredGps  = preg_match('/^-?\d{1,3}\.\d+,-?\d{1,3}\.\d+$/', $rawGps) ? $rawGps : null;

        if ($recipientName === '') {
            Helper::setFlash('error', 'Nama penerima air di lokasi wajib diisi.');
            Helper::redirect('orders');
        }

        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            Helper::setFlash('error', 'Data order tidak ditemukan.');
            Helper::redirect('orders');
        }

        $user = Auth::user();
        if ($user['role'] === 'driver' && (int)$order['driver_id'] !== (int)$user['id']) {
            Helper::setFlash('error', 'Akses ditolak: Ini bukan tugas pengiriman Anda.');
            Helper::redirect('orders');
        }

        // Validasi & simpan tanda tangan digital penerima
        $sigSave = Security::saveBase64Signature($signatureData, PUBLIC_PATH . '/uploads', 'ttd');
        if (!$sigSave['ok']) {
            Helper::setFlash('error', $sigSave['error']);
            Helper::redirect('orders');
        }
        $signaturePath = 'uploads/' . $sigSave['filename'];

        // Upload foto bukti bongkar (opsional)
        $proofPath = $order['delivery_proof_photo'];
        if (!empty($_FILES['proof_photo']['name']) && ($_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Security::uploadSafeImage($_FILES['proof_photo'], PUBLIC_PATH . '/uploads', 'bongkar');
            if (!$upload['ok']) {
                Helper::setFlash('error', 'Upload foto gagal: ' . $upload['error']);
                Helper::redirect('orders');
            }
            $proofPath = 'uploads/' . $upload['filename'];
        }

        $cashStatus = ($order['payment_method'] === 'cash') ? 'held_by_driver' : 'none';

        $upd = $pdo->prepare(
            "UPDATE orders 
             SET delivery_status = 'delivered', 
                 delivery_proof_photo = :photo, 
                 delivered_at = NOW(), 
                 delivered_gps = :gps,
                 recipient_name = :rname,
                 recipient_signature = :rsig,
                 driver_cash_status = :cstatus 
             WHERE id = :id"
        );
        $upd->execute([
            'photo'   => $proofPath,
            'gps'     => $deliveredGps,
            'rname'   => $recipientName,
            'rsig'    => $signaturePath,
            'cstatus' => $cashStatus,
            'id'      => $orderId,
        ]);

        if (!empty($order['truck_id'])) {
            $pdo->prepare("UPDATE trucks SET status = 'available' WHERE id = :tid")->execute(['tid' => $order['truck_id']]);
        }

        Security::logEvent($pdo, (int)$user['id'], 'COMPLETE_DELIVERY', "Selesai bongkar {$order['order_number']} diterima oleh {$recipientName}");
        Helper::setFlash('success', "Pengiriman {$order['order_number']} selesai! Tanda tangan digital, stempel waktu & GPS berhasil disimpan.");
        Helper::redirect('orders');
    }
}