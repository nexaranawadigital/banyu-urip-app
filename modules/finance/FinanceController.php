<?php
declare(strict_types=1);

class FinanceController
{
    /**
     * Otomatis menandai tagihan yang melewati tanggal jatuh tempo menjadi 'overdue'
     */
    public static function syncOverdueOrders(PDO $pdo): void
    {
        $pdo->exec(
            "UPDATE orders 
             SET payment_status = 'overdue' 
             WHERE payment_status IN ('unpaid', 'partial') 
               AND delivery_status != 'cancelled' 
               AND due_date < CURDATE()"
        );
    }

    /**
     * Mencatat & memverifikasi pembayaran tunai sopir, transfer bank, atau pelunasan tempo
     */
    public static function handleRecordPayment(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (!Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid. Silakan coba lagi.');
            Helper::redirect('finance');
        }

        $orderId     = (int)($_POST['order_id'] ?? 0);
        $paymentDate = trim((string)($_POST['payment_date'] ?? date('Y-m-d')));
        $amount      = max(0, (float)preg_replace('/[^0-9]/', '', (string)($_POST['amount'] ?? '0')));
        $method      = ($_POST['method'] ?? 'cash') === 'transfer' ? 'transfer' : 'cash';
        $notes       = trim((string)($_POST['notes'] ?? ''));

        if ($orderId <= 0 || $amount <= 0) {
            Helper::setFlash('error', 'Pilih tagihan order dan masukkan nominal pembayaran yang valid.');
            Helper::redirect('finance');
        }

        // Ambil data order & hitung total yang sudah pernah dibayar sebelumnya
        $stmtOrd = $pdo->prepare(
            "SELECT o.*, COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.order_id = o.id), 0) AS paid_so_far
             FROM orders o WHERE o.id = :id LIMIT 1"
        );
        $stmtOrd->execute(['id' => $orderId]);
        $order = $stmtOrd->fetch();

        if (!$order) {
            Helper::setFlash('error', 'Data order tidak ditemukan.');
            Helper::redirect('finance');
        }

        $totalAmount = (float)$order['total_amount'];
        $paidSoFar   = (float)$order['paid_so_far'];
        $remaining   = max(0, $totalAmount - $paidSoFar);

        if ($remaining <= 0) {
            Helper::setFlash('warning', 'Order ini sudah berstatus LUNAS.');
            Helper::redirect('finance');
        }

        if ($amount > $remaining) {
            Helper::setFlash('error', 'Nominal pembayaran (' . Helper::rupiah($amount) . ') melebihi sisa tagihan (' . Helper::rupiah($remaining) . ').');
            Helper::redirect('finance');
        }

        // Proses upload bukti transfer / kwitansi jika ada
        $proofFile = null;
        if (!empty($_FILES['proof_file']['name']) && ($_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Security::uploadSafeImage($_FILES['proof_file'], PUBLIC_PATH . '/uploads', 'bayar');
            if (!$upload['ok']) {
                Helper::setFlash('error', 'Upload bukti pembayaran gagal: ' . $upload['error']);
                Helper::redirect('finance');
            }
            $proofFile = 'uploads/' . $upload['filename'];
        }

        try {
            $pdo->beginTransaction();

            $dateCode = date('Ymd', strtotime($paymentDate));
            $seq      = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM payments")->fetchColumn();
            $payNo    = 'PAY-' . $dateCode . '-' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);

            $ins = $pdo->prepare(
                "INSERT INTO payments (payment_number, order_id, customer_id, payment_date, amount, method, proof_file, verified_by, notes) 
                 VALUES (:pno, :oid, :cid, :pdate, :amt, :method, :proof, :verifier, :notes)"
            );
            $ins->execute([
                'pno'      => $payNo,
                'oid'      => $orderId,
                'cid'      => (int)$order['customer_id'],
                'pdate'    => $paymentDate,
                'amt'      => $amount,
                'method'   => $method,
                'proof'    => $proofFile,
                'verifier' => (int)Auth::user()['id'],
                'notes'    => $notes !== '' ? $notes : null,
            ]);

            $newTotalPaid = $paidSoFar + $amount;
            if ($newTotalPaid >= $totalAmount) {
                $newStatus = 'paid';
            } else {
                $newStatus = ($order['due_date'] < date('Y-m-d')) ? 'overdue' : 'partial';
            }

            $upd = $pdo->prepare("UPDATE orders SET payment_status = :st WHERE id = :id");
            $upd->execute(['st' => $newStatus, 'id' => $orderId]);

            $pdo->commit();

            Security::logEvent(
                $pdo,
                (int)Auth::user()['id'],
                'RECORD_PAYMENT',
                "Verifikasi pembayaran {$payNo} sebesar " . Helper::rupiah($amount) . " untuk order {$order['order_number']}"
            );
            Helper::setFlash('success', "Pembayaran {$payNo} (" . Helper::rupiah($amount) . ") berhasil dicatat!");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Payment Error: ' . $e->getMessage());
            Helper::setFlash('error', 'Terjadi kesalahan saat menyimpan pembayaran.');
        }

        Helper::redirect('finance');
    }
}