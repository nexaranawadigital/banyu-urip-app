<?php
declare(strict_types=1);

class FieldOperationsController
{
    /**
     * Mencatat pengeluaran operasional lapangan maupun pengeluaran pokok/tetap (gaji, listrik, pajak, angsuran)
     */
    public static function handleCreateExpense(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin', 'driver']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('operations');
        }

        $user        = Auth::user();
        $isDriver    = ($user['role'] ?? '') === 'driver';
        $expenseDate = trim((string)($_POST['expense_date'] ?? date('Y-m-d')));
        $truckId     = (int)($_POST['truck_id'] ?? 0);
        $driverId    = $isDriver ? (int)$user['id'] : (int)($_POST['driver_id'] ?? 0);
        $category    = trim((string)($_POST['category'] ?? 'bbm'));
        $amount      = max(0, (float)preg_replace('/[^0-9]/', '', (string)($_POST['amount'] ?? '0')));
        $description = trim((string)($_POST['description'] ?? ''));

        $fieldCats = ['bbm', 'retribusi', 'tol_parkir', 'perawatan', 'operasional_lain'];
        $fixedCats = ['gaji', 'listrik_utilitas', 'pajak_kir', 'angsuran_asuransi', 'overhead_lain'];

        if ($isDriver) {
            // Sopir hanya diizinkan mencatat pengeluaran operasional lapangan
            if (!in_array($category, $fieldCats, true)) {
                $category = 'bbm';
            }
            $expenseGroup = 'field';
        } else {
            if (in_array($category, $fixedCats, true)) {
                $expenseGroup = 'fixed';
            } elseif (in_array($category, $fieldCats, true)) {
                $expenseGroup = 'field';
            } else {
                $category     = 'bbm';
                $expenseGroup = 'field';
            }
        }

        if ($amount <= 0 || $description === '') {
            Helper::setFlash('error', 'Nominal pengeluaran dan keterangan wajib diisi.');
            Helper::redirect('operations');
        }

        $receiptPath = null;
        if (!empty($_FILES['receipt_photo']['name']) && ($_FILES['receipt_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Security::uploadSafeImage($_FILES['receipt_photo'], PUBLIC_PATH . '/uploads', 'nota');
            if (!$upload['ok']) {
                Helper::setFlash('error', 'Upload foto bukti gagal: ' . $upload['error']);
                Helper::redirect('operations');
            }
            $receiptPath = 'uploads/' . $upload['filename'];
        }

        $dateCode = date('Ymd', strtotime($expenseDate));
        $seq      = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM operational_expenses")->fetchColumn();
        $prefix   = ($expenseGroup === 'fixed') ? 'FIX-' : 'EXP-';
        $expNo    = $prefix . $dateCode . '-' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare(
            "INSERT INTO operational_expenses 
            (expense_number, expense_date, expense_group, truck_id, driver_id, category, amount, description, receipt_photo, recorded_by) 
            VALUES (:eno, :edate, :egroup, :tid, :did, :cat, :amt, :desc, :photo, :rec)"
        );
        $stmt->execute([
            'eno'    => $expNo,
            'edate'  => $expenseDate,
            'egroup' => $expenseGroup,
            'tid'    => $truckId > 0 ? $truckId : null,
            'did'    => $driverId > 0 ? $driverId : null,
            'cat'    => $category,
            'amt'    => $amount,
            'desc'   => $description,
            'photo'  => $receiptPath,
            'rec'    => (int)$user['id'],
        ]);

        $groupLabel = ($expenseGroup === 'fixed') ? 'Pengeluaran Pokok/Tetap' : 'Biaya Operasional Lapangan';
        Security::logEvent($pdo, (int)$user['id'], 'CREATE_EXPENSE', "Mencatat {$groupLabel} {$expNo} ({$category}) sebesar " . Helper::rupiah($amount));
        Helper::setFlash('success', "{$groupLabel} {$expNo} (" . Helper::rupiah($amount) . ") berhasil dicatat dan terintegrasi ke Buku Kas.");
        Helper::redirect('operations');
    }

    /**
     * Sopir mengajukan setoran uang tunai COD ke Owner (otomatis dikurangi potongan biaya lapangan jika ada)
     */
    public static function handleSubmitRemittance(PDO $pdo): void
    {
        Auth::requireRole(['driver']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('operations');
        }

        $driverId        = (int)Auth::user()['id'];
        $remittanceDate  = trim((string)($_POST['remittance_date'] ?? date('Y-m-d')));
        $expenseDeducted = max(0, (float)preg_replace('/[^0-9]/', '', (string)($_POST['expense_deducted'] ?? '0')));
        $notes           = trim((string)($_POST['notes'] ?? ''));

        // Hitung total uang tunai COD yang saat ini masih dipegang sopir
        $stmtHeld = $pdo->prepare(
            "SELECT id, total_amount FROM orders 
             WHERE driver_id = :did AND payment_method = 'cash' AND delivery_status = 'delivered' AND driver_cash_status = 'held_by_driver'"
        );
        $stmtHeld->execute(['did' => $driverId]);
        $heldOrders = $stmtHeld->fetchAll();

        if (empty($heldOrders)) {
            Helper::setFlash('warning', 'Tidak ada uang tunai COD yang perlu disetorkan saat ini.');
            Helper::redirect('operations');
        }

        $grossCash = 0.0;
        foreach ($heldOrders as $ho) {
            $grossCash += (float)$ho['total_amount'];
        }

        if ($expenseDeducted > $grossCash) {
            Helper::setFlash('error', 'Potongan biaya lapangan tidak boleh melebihi total uang tunai COD (' . Helper::rupiah($grossCash) . ').');
            Helper::redirect('operations');
        }

        $netSubmitted = $grossCash - $expenseDeducted;

        $proofPath = null;
        if (!empty($_FILES['transfer_proof']['name']) && ($_FILES['transfer_proof']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Security::uploadSafeImage($_FILES['transfer_proof'], PUBLIC_PATH . '/uploads', 'setor');
            if (!$upload['ok']) {
                Helper::setFlash('error', 'Upload bukti setoran gagal: ' . $upload['error']);
                Helper::redirect('operations');
            }
            $proofPath = 'uploads/' . $upload['filename'];
        }

        try {
            $pdo->beginTransaction();

            $dateCode = date('Ymd', strtotime($remittanceDate));
            $seq      = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM driver_remittances")->fetchColumn();
            $remitNo  = 'SETOR-' . $dateCode . '-' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);

            $ins = $pdo->prepare(
                "INSERT INTO driver_remittances 
                (remittance_number, driver_id, remittance_date, gross_cash_collected, expense_deducted, net_amount_submitted, transfer_proof, status, notes) 
                VALUES (:rno, :did, :rdate, :gross, :exp, :net, :proof, 'pending', :notes)"
            );
            $ins->execute([
                'rno'   => $remitNo,
                'did'   => $driverId,
                'rdate' => $remittanceDate,
                'gross' => $grossCash,
                'exp'   => $expenseDeducted,
                'net'   => $netSubmitted,
                'proof' => $proofPath,
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $updOrd = $pdo->prepare(
                "UPDATE orders SET driver_cash_status = 'submitted' 
                 WHERE driver_id = :did AND payment_method = 'cash' AND delivery_status = 'delivered' AND driver_cash_status = 'held_by_driver'"
            );
            $updOrd->execute(['did' => $driverId]);

            $pdo->commit();

            Security::logEvent($pdo, $driverId, 'SUBMIT_REMITTANCE', "Sopir mengajukan setoran {$remitNo} bersih sebesar " . Helper::rupiah($netSubmitted));
            Helper::setFlash('success', "Pengajuan setoran {$remitNo} sebesar " . Helper::rupiah($netSubmitted) . " berhasil dikirim ke Owner untuk diverifikasi!");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Remittance Submit Error: ' . $e->getMessage());
            Helper::setFlash('error', 'Terjadi gangguan saat memproses setoran.');
        }

        Helper::redirect('operations');
    }

    /**
     * Super Admin / Admin memverifikasi setoran tunai sopir -> Otomatis melunasi tagihan order COD terkait
     */
    public static function handleVerifyRemittance(PDO $pdo): void
    {
        Auth::requireRole(['super_admin', 'admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Security::verifyCsrfToken($_POST['_csrf_token'] ?? null)) {
            Helper::setFlash('error', 'Token keamanan tidak valid.');
            Helper::redirect('operations');
        }

        $remitId = (int)($_POST['remittance_id'] ?? 0);
        $decision = ($_POST['decision'] ?? 'verify') === 'reject' ? 'rejected' : 'verified';

        $stmt = $pdo->prepare("SELECT * FROM driver_remittances WHERE id = :id AND status = 'pending' LIMIT 1");
        $stmt->execute(['id' => $remitId]);
        $remit = $stmt->fetch();

        if (!$remit) {
            Helper::setFlash('error', 'Data setoran tidak ditemukan atau sudah diproses.');
            Helper::redirect('operations');
        }

        $verifierId = (int)Auth::user()['id'];
        $driverId   = (int)$remit['driver_id'];

        try {
            $pdo->beginTransaction();

            $updRemit = $pdo->prepare(
                "UPDATE driver_remittances SET status = :st, verified_by = :vid, verified_at = NOW() WHERE id = :id"
            );
            $updRemit->execute(['st' => $decision, 'vid' => $verifierId, 'id' => $remitId]);

            if ($decision === 'verified') {
                // Ambil order COD milik sopir yang berstatus 'submitted'
                $stmtOrds = $pdo->prepare(
                    "SELECT o.*, COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.order_id = o.id), 0) AS paid_so_far
                     FROM orders o
                     WHERE o.driver_id = :did AND o.payment_method = 'cash' AND o.driver_cash_status = 'submitted'"
                );
                $stmtOrds->execute(['did' => $driverId]);
                $submittedOrders = $stmtOrds->fetchAll();

                $seqBase = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM payments")->fetchColumn();
                $dateCode = date('Ymd', strtotime($remit['remittance_date']));

                foreach ($submittedOrders as $ord) {
                    $remaining = max(0, (float)$ord['total_amount'] - (float)$ord['paid_so_far']);
                    if ($remaining > 0) {
                        $seqBase++;
                        $payNo = 'PAY-' . $dateCode . '-' . str_pad((string)$seqBase, 4, '0', STR_PAD_LEFT);
                        $insPay = $pdo->prepare(
                            "INSERT INTO payments (payment_number, order_id, customer_id, payment_date, amount, method, proof_file, verified_by, notes) 
                             VALUES (:pno, :oid, :cid, :pdate, :amt, 'cash', :proof, :vid, :notes)"
                        );
                        $insPay->execute([
                            'pno'   => $payNo,
                            'oid'   => (int)$ord['id'],
                            'cid'   => (int)$ord['customer_id'],
                            'pdate' => $remit['remittance_date'],
                            'amt'   => $remaining,
                            'proof' => $remit['transfer_proof'],
                            'vid'   => $verifierId,
                            'notes' => 'Verifikasi otomatis dari ' . $remit['remittance_number'],
                        ]);
                    }

                    $pdo->prepare("UPDATE orders SET payment_status = 'paid', driver_cash_status = 'verified' WHERE id = :id")
                        ->execute(['id' => (int)$ord['id']]);
                }

                Security::logEvent($pdo, $verifierId, 'VERIFY_REMITTANCE', "Memverifikasi setoran {$remit['remittance_number']} sebesar " . Helper::rupiah($remit['net_amount_submitted']));
                Helper::setFlash('success', "Setoran {$remit['remittance_number']} diverifikasi! Kas masuk & tagihan order COD terkait otomatis LUNAS.");
            } else {
                // Jika ditolak, kembalikan status uang order ke 'held_by_driver' agar sopir mengajukan ulang
                $pdo->prepare(
                    "UPDATE orders SET driver_cash_status = 'held_by_driver' 
                     WHERE driver_id = :did AND payment_method = 'cash' AND driver_cash_status = 'submitted'"
                )->execute(['did' => $driverId]);

                Security::logEvent($pdo, $verifierId, 'REJECT_REMITTANCE', "Menolak setoran {$remit['remittance_number']} untuk direvisi sopir");
                Helper::setFlash('warning', "Setoran {$remit['remittance_number']} ditolak dan dikembalikan ke akun sopir untuk diperbaiki.");
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Verify Remittance Error: ' . $e->getMessage());
            Helper::setFlash('error', 'Terjadi kesalahan saat memverifikasi setoran.');
        }

        Helper::redirect('operations');
    }
}