<?php
declare(strict_types=1);

class ReportController
{
    public static function resolvePeriod(array $query): array
    {
        $period = (string)($query['period'] ?? 'daily');
        $today  = date('Y-m-d');

        if ($period === 'weekly') {
            $startDate = date('Y-m-d', strtotime('-6 days'));
            $endDate   = $today;
            $label     = 'Laporan Mingguan (7 Hari Terakhir)';
        } elseif ($period === 'monthly') {
            $startDate = date('Y-m-01');
            $endDate   = date('Y-m-t');
            $label     = 'Laporan Bulanan (' . date('F Y') . ')';
        } elseif ($period === 'custom') {
            $rawStart  = trim((string)($query['start_date'] ?? $today));
            $rawEnd    = trim((string)($query['end_date'] ?? $today));
            $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) ? $rawStart : $today;
            $endDate   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd) ? $rawEnd : $today;

            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $label = 'Laporan Periode Kustom';
        } else {
            $period    = 'daily';
            $startDate = $today;
            $endDate   = $today;
            $label     = 'Laporan Harian';
        }

        return [
            'period'     => $period,
            'label'      => $label,
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ];
    }

    public static function buildReportData(PDO $pdo, string $startDate, string $endDate): array
    {
        // 1. Hitung Saldo Awal Kas sebelum startDate
        $stmtPrevIn = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_date < :s1");
        $stmtPrevIn->execute(['s1' => $startDate]);
        $prevIn = (float)$stmtPrevIn->fetchColumn();

        $stmtPrevOut = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM operational_expenses WHERE expense_date < :s2");
        $stmtPrevOut->execute(['s2' => $startDate]);
        $prevOut = (float)$stmtPrevOut->fetchColumn();

        $openingBalance = $prevIn - $prevOut;

        // 2. Ambil Mutasi Kas Masuk (payments)
        $stmtIn = $pdo->prepare(
            "SELECT p.id, p.payment_number AS ref_no, p.payment_date AS tx_date, p.amount, p.method, p.notes,
                    o.order_number, c.name AS customer_name, c.customer_type
             FROM payments p
             JOIN orders o ON p.order_id = o.id
             JOIN customers c ON p.customer_id = c.id
             WHERE p.payment_date BETWEEN :s_in AND :e_in
             ORDER BY p.payment_date ASC, p.id ASC"
        );
        $stmtIn->execute(['s_in' => $startDate, 'e_in' => $endDate]);
        $inRows = $stmtIn->fetchAll();

        // 3. Ambil Mutasi Kas Keluar (operational_expenses: lapangan + pokok)
        $stmtOut = $pdo->prepare(
            "SELECT e.id, e.expense_number AS ref_no, e.expense_date AS tx_date, e.expense_group, e.amount, e.category, e.description,
                    t.plate_number, u.full_name AS person_name
             FROM operational_expenses e
             LEFT JOIN trucks t ON e.truck_id = t.id
             LEFT JOIN users u ON e.driver_id = u.id
             WHERE e.expense_date BETWEEN :s_out AND :e_out
             ORDER BY e.expense_date ASC, e.id ASC"
        );
        $stmtOut->execute(['s_out' => $startDate, 'e_out' => $endDate]);
        $outRows = $stmtOut->fetchAll();

        $catLabels = [
            'bbm'               => ['label' => 'Solar / BBM Armada', 'group' => 'field'],
            'retribusi'         => ['label' => 'Retribusi Sumber Air / Desa', 'group' => 'field'],
            'tol_parkir'        => ['label' => 'Tol, Parkir & Timbangan', 'group' => 'field'],
            'perawatan'         => ['label' => 'Servis, Oli, Ban & Perawatan', 'group' => 'field'],
            'operasional_lain'  => ['label' => 'Biaya Lapangan Lainnya', 'group' => 'field'],
            'gaji'              => ['label' => 'Gaji, Upah & Komisi Karyawan/Sopir', 'group' => 'fixed'],
            'listrik_utilitas'  => ['label' => 'Listrik Pompa Air, Air & Internet', 'group' => 'fixed'],
            'pajak_kir'         => ['label' => 'Pajak Kendaraan (STNK), KIR & Izin', 'group' => 'fixed'],
            'angsuran_asuransi' => ['label' => 'Angsuran / Leasing Truk & Asuransi', 'group' => 'fixed'],
            'overhead_lain'     => ['label' => 'Biaya Kantor, ATK & Pokok Lainnya', 'group' => 'fixed'],
        ];

        $entries       = [];
        $totalIn       = 0.0;
        $cashIn        = 0.0;
        $transferIn    = 0.0;
        $totalOut      = 0.0;
        $fieldOut      = 0.0;
        $fixedOut      = 0.0;
        $catSummary    = [];

        foreach ($catLabels as $k => $meta) {
            $catSummary[$k] = [
                'label' => $meta['label'],
                'group' => $meta['group'],
                'count' => 0,
                'total' => 0.0,
            ];
        }

        foreach ($inRows as $r) {
            $amt = (float)$r['amount'];
            $totalIn += $amt;
            if ($r['method'] === 'transfer') {
                $transferIn += $amt;
                $methodText = 'Transfer Bank';
            } else {
                $cashIn += $amt;
                $methodText = 'Tunai (Cash)';
            }

            $desc = "Pembayaran {$r['order_number']} — {$r['customer_name']} ({$r['customer_type']}) [{$methodText}]";
            if (!empty($r['notes'])) {
                $desc .= ' • ' . $r['notes'];
            }

            $entries[] = [
                'tx_date'     => $r['tx_date'],
                'sort_type'   => 1,
                'id'          => (int)$r['id'],
                'ref_no'      => $r['ref_no'],
                'type'        => 'in',
                'group'       => 'income',
                'category'    => 'Penerimaan ' . $methodText,
                'description' => $desc,
                'debit'       => $amt,
                'credit'      => 0.0,
            ];
        }

        foreach ($outRows as $r) {
            $amt    = (float)$r['amount'];
            $catKey = $r['category'] ?? 'operasional_lain';
            if (!isset($catSummary[$catKey])) {
                $catKey = 'operasional_lain';
            }

            $grp = $r['expense_group'] ?? $catSummary[$catKey]['group'];
            $totalOut += $amt;
            if ($grp === 'fixed') {
                $fixedOut += $amt;
            } else {
                $fieldOut += $amt;
            }

            $catSummary[$catKey]['count']++;
            $catSummary[$catKey]['total'] += $amt;

            $prefixTruck  = !empty($r['plate_number']) ? "[{$r['plate_number']}] " : '';
            $suffixPerson = !empty($r['person_name']) ? " ({$r['person_name']})" : '';

            $entries[] = [
                'tx_date'     => $r['tx_date'],
                'sort_type'   => 2,
                'id'          => (int)$r['id'],
                'ref_no'      => $r['ref_no'],
                'type'        => 'out',
                'group'       => $grp,
                'category'    => $catSummary[$catKey]['label'],
                'description' => $prefixTruck . $r['description'] . $suffixPerson,
                'debit'       => 0.0,
                'credit'      => $amt,
            ];
        }

        usort($entries, function (array $a, array $b): int {
            if ($a['tx_date'] !== $b['tx_date']) {
                return strcmp($a['tx_date'], $b['tx_date']);
            }
            if ($a['sort_type'] !== $b['sort_type']) {
                return $a['sort_type'] <=> $b['sort_type'];
            }
            return $a['id'] <=> $b['id'];
        });

        $runningBalance = $openingBalance;
        foreach ($entries as &$entry) {
            $runningBalance += ($entry['debit'] - $entry['credit']);
            $entry['balance'] = $runningBalance;
        }
        unset($entry);

        $netCashflow    = $totalIn - $totalOut;
        $closingBalance = $openingBalance + $netCashflow;

        // 4. Ringkasan Penjualan & Volume Distribusi
        $stmtSales = $pdo->prepare(
            "SELECT 
                COUNT(*) AS total_orders,
                SUM(CASE WHEN o.delivery_status = 'delivered' THEN 1 ELSE 0 END) AS delivered_orders,
                COALESCE(SUM(o.tank_count), 0) AS total_tanks,
                COALESCE(SUM(o.volume_liters), 0) AS total_liters,
                COALESCE(SUM(o.total_amount), 0) AS gross_sales,
                COALESCE(SUM(CASE WHEN c.customer_type = 'B2B' THEN o.total_amount ELSE 0 END), 0) AS b2b_sales,
                COALESCE(SUM(CASE WHEN c.customer_type = 'B2C' THEN o.total_amount ELSE 0 END), 0) AS b2c_sales
             FROM orders o
             JOIN customers c ON o.customer_id = c.id
             WHERE o.scheduled_date BETWEEN :s_ord AND :e_ord
               AND o.delivery_status != 'cancelled'"
        );
        $stmtSales->execute(['s_ord' => $startDate, 'e_ord' => $endDate]);
        $salesRow = $stmtSales->fetch() ?: [];

        // 5. Rekap Kinerja & Biaya Lapangan per Armada Truk
        $stmtTrucks = $pdo->prepare(
            "SELECT t.id, t.plate_number, t.truck_name,
                    COALESCE(ord_stat.trips, 0) AS trips,
                    COALESCE(ord_stat.tanks, 0) AS tanks,
                    COALESCE(ord_stat.liters, 0) AS liters,
                    COALESCE(ord_stat.revenue, 0) AS revenue,
                    COALESCE(exp_stat.expense, 0) AS expense
             FROM trucks t
             LEFT JOIN (
                 SELECT truck_id,
                        COUNT(*) AS trips,
                        SUM(tank_count) AS tanks,
                        SUM(volume_liters) AS liters,
                        SUM(total_amount) AS revenue
                 FROM orders
                 WHERE scheduled_date BETWEEN :s_t1 AND :e_t1
                   AND delivery_status != 'cancelled'
                   AND truck_id IS NOT NULL
                 GROUP BY truck_id
             ) ord_stat ON ord_stat.truck_id = t.id
             LEFT JOIN (
                 SELECT truck_id,
                        SUM(amount) AS expense
                 FROM operational_expenses
                 WHERE expense_date BETWEEN :s_t2 AND :e_t2
                   AND truck_id IS NOT NULL
                 GROUP BY truck_id
             ) exp_stat ON exp_stat.truck_id = t.id
             ORDER BY t.id ASC"
        );
        $stmtTrucks->execute([
            's_t1' => $startDate,
            'e_t1' => $endDate,
            's_t2' => $startDate,
            'e_t2' => $endDate,
        ]);
        $truckSummary = $stmtTrucks->fetchAll();

        return [
            'start_date'      => $startDate,
            'end_date'        => $endDate,
            'opening_balance' => $openingBalance,
            'total_in'        => $totalIn,
            'cash_in'         => $cashIn,
            'transfer_in'     => $transferIn,
            'field_out'       => $fieldOut,
            'fixed_out'       => $fixedOut,
            'total_out'       => $totalOut,
            'net_cashflow'    => $netCashflow,
            'closing_balance' => $closingBalance,
            'entries'         => $entries,
            'cat_summary'     => $catSummary,
            'truck_summary'   => $truckSummary,
            'sales'           => [
                'total_orders'     => (int)($salesRow['total_orders'] ?? 0),
                'delivered_orders' => (int)($salesRow['delivered_orders'] ?? 0),
                'total_tanks'      => (int)($salesRow['total_tanks'] ?? 0),
                'total_liters'     => (int)($salesRow['total_liters'] ?? 0),
                'gross_sales'      => (float)($salesRow['gross_sales'] ?? 0),
                'b2b_sales'        => (float)($salesRow['b2b_sales'] ?? 0),
                'b2c_sales'        => (float)($salesRow['b2c_sales'] ?? 0),
            ],
        ];
    }

    public static function buildWhatsappSummaryLink(PDO $pdo, string $periodLabel, array $report): string
    {
        $officialWa = Settings::get($pdo, 'official_whatsapp', '082110007896');
        $waDigits   = WhatsAppHelper::formatPhone($officialWa);
        $appName    = Settings::get($pdo, 'app_name', 'BANYU URIP APP');

        $rangeText = ($report['start_date'] === $report['end_date'])
            ? Helper::tanggalIndo($report['start_date'])
            : Helper::tanggalIndo($report['start_date']) . ' s/d ' . Helper::tanggalIndo($report['end_date']);

        $s = $report['sales'];

        $msg =
            "*{$periodLabel} — {$appName}*\n" .
            "Periode: *{$rangeText}*\n\n" .
            "*A. RINGKASAN BUKU KAS*\n" .
            "• Saldo Awal Kas: " . Helper::rupiah($report['opening_balance']) . "\n" .
            "• Total Kas Masuk: *" . Helper::rupiah($report['total_in']) . "*\n" .
            "  - Tunai (Cash): " . Helper::rupiah($report['cash_in']) . "\n" .
            "  - Transfer Bank: " . Helper::rupiah($report['transfer_in']) . "\n" .
            "• Total Pengeluaran: *" . Helper::rupiah($report['total_out']) . "*\n" .
            "  - Biaya Lapangan (BBM/Retribusi): " . Helper::rupiah($report['field_out']) . "\n" .
            "  - Pengeluaran Pokok (Gaji/Tetap): " . Helper::rupiah($report['fixed_out']) . "\n" .
            "• Arus Kas Bersih: *" . Helper::rupiah($report['net_cashflow']) . "*\n" .
            "• Saldo Akhir Kas: *" . Helper::rupiah($report['closing_balance']) . "*\n\n" .
            "*B. OPERASIONAL & VOLUME DISTRIBUSI*\n" .
            "• Total Pengiriman: {$s['total_orders']} Order ({$s['delivered_orders']} Selesai)\n" .
            "• Volume Terdistribusi: *{$s['total_tanks']} Tangki* (" . number_format($s['total_liters'], 0, ',', '.') . " Liter)\n" .
            "• Total Omzet Penjualan: *" . Helper::rupiah($s['gross_sales']) . "* (B2B: " . Helper::rupiah($s['b2b_sales']) . " | B2C: " . Helper::rupiah($s['b2c_sales']) . ")\n\n" .
            "Dicetak otomatis dari sistem {$appName}.";

        return 'https://wa.me/' . $waDigits . '?text=' . urlencode($msg);
    }
}