<?php
/** @var PDO $pdo */
$user         = Auth::user();
$role         = $user['role'] ?? '';
$defaultPrice = Settings::get($pdo, 'default_price_per_tank', '350000');

// =========================================================================
// 1. TAMPILAN DASHBOARD KHUSUS PELANGGAN (B2B / B2C)
// =========================================================================
if ($role === 'customer') {
    $cid = (int)($user['customer_id'] ?? 0);
    $stmtC = $pdo->prepare("SELECT * FROM customers WHERE id = :cid LIMIT 1");
    $stmtC->execute(['cid' => $cid]);
    $cust = $stmtC->fetch();

    $myTarif = ($cust && $cust['custom_price_per_tank'] !== null && (float)$cust['custom_price_per_tank'] > 0)
        ? (float)$cust['custom_price_per_tank']
        : (float)$defaultPrice;

    $stmtAct = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = :cid AND delivery_status IN ('pending', 'assigned', 'on_the_way')");
    $stmtAct->execute(['cid' => $cid]);
    $activeOrders = (int)$stmtAct->fetchColumn();

    $stmtDone = $pdo->prepare("SELECT COALESCE(SUM(tank_count), 0) FROM orders WHERE customer_id = :cid AND delivery_status = 'delivered'");
    $stmtDone->execute(['cid' => $cid]);
    $totalDeliveredTanks = (int)$stmtDone->fetchColumn();

    $stmtUnpaid = $pdo->prepare(
        "SELECT COALESCE(SUM(o.total_amount - COALESCE(p.paid, 0)), 0)
         FROM orders o
         LEFT JOIN (SELECT order_id, SUM(amount) AS paid FROM payments GROUP BY order_id) p ON p.order_id = o.id
         WHERE o.customer_id = :cid AND o.payment_status IN ('unpaid', 'partial', 'overdue') AND o.delivery_status != 'cancelled'"
    );
    $stmtUnpaid->execute(['cid' => $cid]);
    $unpaidTotal = (float)$stmtUnpaid->fetchColumn();

    $stmtRecent = $pdo->prepare(
        "SELECT o.*, t.plate_number FROM orders o LEFT JOIN trucks t ON o.truck_id = t.id WHERE o.customer_id = :cid ORDER BY o.id DESC LIMIT 5"
    );
    $stmtRecent->execute(['cid' => $cid]);
    $recentOrders = $stmtRecent->fetchAll();
    ?>

    <div class="grid-4" style="margin-bottom:20px;">
        <div class="stat-card">
            <div class="stat-label">Pengiriman Sedang Diproses</div>
            <div class="stat-value" style="color:#0284c7;"><?= $activeOrders ?> Pesanan</div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;">Dalam antrean / perjalanan</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Sisa Tagihan Belum Lunas</div>
            <div class="stat-value" style="color:<?= $unpaidTotal > 0 ? '#dc2626' : '#16a34a' ?>;"><?= Helper::rupiah($unpaidTotal) ?></div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;">Transparansi saldo tagihan</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Air Diterima</div>
            <div class="stat-value"><?= $totalDeliveredTanks ?> Tangki</div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;"><?= number_format($totalDeliveredTanks * 8000, 0, ',', '.') ?> Liter selesai bongkar</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Tarif Kontrak Anda</div>
            <div class="stat-value"><?= Helper::rupiah($myTarif) ?></div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;">Segmen <?= Security::e($cust['customer_type'] ?? 'B2C') ?> / 8.000 L</div>
        </div>
    </div>

    <div class="card" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div>
            <strong>Selamat Datang, <?= Security::e($cust['name'] ?? $user['full_name']) ?>!</strong>
            <div style="font-size:0.85rem;color:#64748b;">Pesan pengiriman air bersih kapan saja dan pantau status armada secara langsung.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="index.php?page=orders" class="btn btn-primary">💧 Pesan Air Sekarang</a>
            <a href="index.php?page=customer_bills" class="btn btn-outline">🧾 Lihat Tagihan & Invoice</a>
        </div>
    </div>

    <div class="card">
        <div class="card-title">5 Pesanan Pengiriman Terakhir Anda</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No. Order</th>
                        <th>Tanggal Kirim</th>
                        <th>Volume</th>
                        <th>Tagihan</th>
                        <th>Status Kirim</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada riwayat pesanan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentOrders as $ro): ?>
                        <tr>
                            <td><strong><?= Security::e($ro['order_number']) ?></strong></td>
                            <td><?= Helper::tanggalIndo($ro['scheduled_date']) ?></td>
                            <td><?= (int)$ro['tank_count'] ?> Tangki (<?= number_format((int)$ro['volume_liters'], 0, ',', '.') ?> L)</td>
                            <td><?= Helper::rupiah($ro['total_amount']) ?></td>
                            <td><span class="badge badge-blue"><?= strtoupper(Security::e($ro['delivery_status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    return;
}

// =========================================================================
// 2. TAMPILAN DASHBOARD KHUSUS SOPIR ARMADA
// =========================================================================
if ($role === 'driver') {
    $did = (int)$user['id'];
    $stmtTask = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE driver_id = :did AND delivery_status IN ('assigned', 'on_the_way')");
    $stmtTask->execute(['did' => $did]);
    $activeTasks = (int)$stmtTask->fetchColumn();

    $stmtDoneD = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE driver_id = :did AND delivery_status = 'delivered' AND MONTH(delivered_at) = MONTH(CURDATE()) AND YEAR(delivered_at) = YEAR(CURDATE())");
    $stmtDoneD->execute(['did' => $did]);
    $monthTrips = (int)$stmtDoneD->fetchColumn();

    $stmtCod = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE driver_id = :did AND payment_method = 'cash' AND delivery_status = 'delivered' AND driver_cash_status = 'held_by_driver'");
    $stmtCod->execute(['did' => $did]);
    $heldCod = (float)$stmtCod->fetchColumn();

    $stmtExpD = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM operational_expenses WHERE driver_id = :did AND expense_group = 'field' AND expense_date = CURDATE()");
    $stmtExpD->execute(['did' => $did]);
    $todayExpD = (float)$stmtExpD->fetchColumn();
    ?>

    <div class="grid-4" style="margin-bottom:20px;">
        <div class="stat-card">
            <div class="stat-label">Tugas Pengiriman Aktif</div>
            <div class="stat-value" style="color:#0284c7;"><?= $activeTasks ?> Tugas</div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;">Siap berangkat / di jalan</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Uang Tunai COD Dipegang</div>
            <div class="stat-value" style="color:<?= $heldCod > 0 ? '#dc2626' : '#16a34a' ?>;"><?= Helper::rupiah($heldCod) ?></div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;">Wajib disetorkan ke Owner</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Biaya BBM/Retribusi Hari Ini</div>
            <div class="stat-value"><?= Helper::rupiah($todayExpD) ?></div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;">Tercatat di sistem lapangan</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Kiriman Selesai Bulan Ini</div>
            <div class="stat-value" style="color:#16a34a;"><?= $monthTrips ?> Ritase</div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:4px;">Pengiriman tuntas</div>
        </div>
    </div>

    <div class="card" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div>
            <strong>Halo, <?= Security::e($user['full_name']) ?>!</strong>
            <div style="font-size:0.85rem;color:#64748b;">Gunakan tombol cepat di bawah untuk memperbarui status kiriman atau menyetorkan uang COD.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="index.php?page=orders" class="btn btn-primary">🚛 Buka Tugas Pengiriman Saya</a>
            <a href="index.php?page=operations" class="btn btn-outline">⛽ Catat BBM & Setor COD</a>
        </div>
    </div>
    <?php
    return;
}

// =========================================================================
// 3. DASHBOARD EKSEKUTIF OWNER (SUPER ADMIN) & ADMIN OPERASIONAL
// =========================================================================
FinanceController::syncOverdueOrders($pdo);

$bankName   = Settings::get($pdo, 'bank_name', 'Bank BCA');
$bankAcc    = Settings::get($pdo, 'bank_account_number', '-');
$bankHolder = Settings::get($pdo, 'bank_account_holder', '-');

$totalTrucks = (int)$pdo->query("SELECT COUNT(*) FROM trucks")->fetchColumn();
$readyTrucks = (int)$pdo->query("SELECT COUNT(*) FROM trucks WHERE status = 'available'")->fetchColumn();
$todayOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE scheduled_date = CURDATE() AND delivery_status != 'cancelled'")->fetchColumn();

$monthTanks  = (int)$pdo->query("SELECT COALESCE(SUM(tank_count), 0) FROM orders WHERE YEAR(scheduled_date) = YEAR(CURDATE()) AND MONTH(scheduled_date) = MONTH(CURDATE()) AND delivery_status != 'cancelled'")->fetchColumn();
$monthIn     = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())")->fetchColumn();
$monthOut    = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM operational_expenses WHERE YEAR(expense_date) = YEAR(CURDATE()) AND MONTH(expense_date) = MONTH(CURDATE())")->fetchColumn();
$monthSurplus = $monthIn - $monthOut;

$receivables = (float)$pdo->query(
    "SELECT COALESCE(SUM(o.total_amount - COALESCE(p.paid, 0)), 0)
     FROM orders o
     LEFT JOIN (SELECT order_id, SUM(amount) AS paid FROM payments GROUP BY order_id) p ON p.order_id = o.id
     WHERE o.payment_status IN ('unpaid', 'partial', 'overdue') AND o.delivery_status != 'cancelled'"
)->fetchColumn();

// DATA GRAFIK 1: Tren 7 Hari Terakhir (Kas Masuk vs Total Pengeluaran)
$trendLabels = [];
$trendInData = [];
$trendOutData = [];

for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $trendLabels[] = date('d/m', strtotime($d));

    $stIn = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_date = :d");
    $stIn->execute(['d' => $d]);
    $trendInData[] = (float)$stIn->fetchColumn();

    $stOut = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM operational_expenses WHERE expense_date = :d");
    $stOut->execute(['d' => $d]);
    $trendOutData[] = (float)$stOut->fetchColumn();
}

// DATA GRAFIK 2: Distribusi Volume Air per Armada Truk (Bulan Ini)
$truckStats = $pdo->query(
    "SELECT t.plate_number, t.truck_name,
            COALESCE(SUM(o.tank_count), 0) AS tanks,
            COALESCE(SUM(o.volume_liters), 0) AS liters
     FROM trucks t
     LEFT JOIN orders o ON o.truck_id = t.id
          AND o.delivery_status != 'cancelled'
          AND YEAR(o.scheduled_date) = YEAR(CURDATE())
          AND MONTH(o.scheduled_date) = MONTH(CURDATE())
     GROUP BY t.id, t.plate_number, t.truck_name
     ORDER BY t.id ASC"
)->fetchAll();

$truckLabels = [];
$truckTanksData = [];
foreach ($truckStats as $ts) {
    $truckLabels[] = $ts['plate_number'];
    $truckTanksData[] = (int)$ts['tanks'];
}

// DATA GRAFIK 3: Komposisi Pengeluaran Bulan Ini (Lapangan vs Pokok)
$expGroupRows = $pdo->query(
    "SELECT category, COALESCE(SUM(amount), 0) AS total
     FROM operational_expenses
     WHERE YEAR(expense_date) = YEAR(CURDATE()) AND MONTH(expense_date) = MONTH(CURDATE())
     GROUP BY category
     HAVING total > 0
     ORDER BY total DESC"
)->fetchAll();

$catNamesMap = [
    'bbm'               => 'Solar / BBM',
    'retribusi'         => 'Retribusi Air',
    'tol_parkir'        => 'Tol & Parkir',
    'perawatan'         => 'Perawatan Truk',
    'operasional_lain'  => 'Lapangan Lain',
    'gaji'              => 'Gaji & Komisi',
    'listrik_utilitas'  => 'Listrik & Utilitas',
    'pajak_kir'         => 'Pajak STNK / KIR',
    'angsuran_asuransi' => 'Angsuran & Asuransi',
    'overhead_lain'     => 'Kantor & Pokok Lain',
];

$expCatLabels = [];
$expCatValues = [];
foreach ($expGroupRows as $eg) {
    $expCatLabels[] = $catNamesMap[$eg['category']] ?? $eg['category'];
    $expCatValues[] = (float)$eg['total'];
}

// DATA GRAFIK 4: Status Pembayaran Order Bulan Ini
$payStatusRow = $pdo->query(
    "SELECT 
        SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_cnt,
        SUM(CASE WHEN payment_status IN ('unpaid', 'partial') THEN 1 ELSE 0 END) AS unpaid_cnt,
        SUM(CASE WHEN payment_status = 'overdue' THEN 1 ELSE 0 END) AS overdue_cnt
     FROM orders
     WHERE YEAR(scheduled_date) = YEAR(CURDATE()) AND MONTH(scheduled_date) = MONTH(CURDATE())
       AND delivery_status != 'cancelled'"
)->fetch() ?: [];

$payStatusData = [
    (int)($payStatusRow['paid_cnt'] ?? 0),
    (int)($payStatusRow['unpaid_cnt'] ?? 0),
    (int)($payStatusRow['overdue_cnt'] ?? 0),
];

// TOP 5 PELANGGAN BULAN INI
$topCustomers = $pdo->query(
    "SELECT c.name, c.customer_type,
            COUNT(o.id) AS order_cnt,
            COALESCE(SUM(o.tank_count), 0) AS total_tanks,
            COALESCE(SUM(o.volume_liters), 0) AS total_liters,
            COALESCE(SUM(o.total_amount), 0) AS total_revenue
     FROM customers c
     JOIN orders o ON o.customer_id = c.id
     WHERE YEAR(o.scheduled_date) = YEAR(CURDATE()) AND MONTH(o.scheduled_date) = MONTH(CURDATE())
       AND o.delivery_status != 'cancelled'
     GROUP BY c.id, c.name, c.customer_type
     ORDER BY total_revenue DESC
     LIMIT 5"
)->fetchAll();
?>

<!-- 4 KARTU KPI EKSEKUTIF -->
<div class="grid-4" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-label">Armada Ready & Order Hari Ini</div>
        <div class="stat-value"><?= $readyTrucks ?>/<?= $totalTrucks ?> Truk • <?= $todayOrders ?> Order</div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Bulan ini: <?= $monthTanks ?> tangki (<?= number_format($monthTanks * 8000, 0, ',', '.') ?> L)</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Kas Masuk Bulan Ini</div>
        <div class="stat-value" style="color:#16a34a;"><?= Helper::rupiah($monthIn) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Pembayaran tunai & transfer lunas</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Pengeluaran Bulan Ini</div>
        <div class="stat-value" style="color:#dc2626;"><?= Helper::rupiah($monthOut) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Gabungan biaya lapangan & gaji/pokok</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Surplus Kas & Piutang Aktif</div>
        <div class="stat-value" style="color:<?= $monthSurplus >= 0 ? '#0284c7' : '#dc2626' ?>;"><?= Helper::rupiah($monthSurplus) ?></div>
        <div style="font-size:0.76rem;color:#64748b;margin-top:4px;">Piutang berjalan: <?= Helper::rupiah($receivables) ?></div>
    </div>
</div>

<!-- BARIS GRAFIK 1: TREN KAS 7 HARI & PRODUKTIVITAS 3 ARMADA TRUK -->
<div class="grid-2">
    <div class="card">
        <div class="card-title">📈 Tren Kas Masuk vs Pengeluaran (7 Hari Terakhir)</div>
        <div style="position:relative;height:250px;">
            <canvas id="chartCashTrend"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-title">🚛 Volume Pengiriman per Armada Truk (Bulan Ini)</div>
        <div style="position:relative;height:250px;">
            <canvas id="chartTruckVolume"></canvas>
        </div>
    </div>
</div>

<!-- BARIS GRAFIK 2: KOMPOSISI PENGELUARAN & STATUS INVOICE BULAN INI -->
<div class="grid-2">
    <div class="card">
        <div class="card-title">📊 Komposisi Pengeluaran Bulan Ini (Lapangan & Pokok)</div>
        <?php if (empty($expCatValues)): ?>
            <p style="font-size:0.88rem;color:#64748b;padding:24px 0;text-align:center;">Belum ada pengeluaran tercatat pada bulan ini.</p>
        <?php else: ?>
            <div style="position:relative;height:240px;">
                <canvas id="chartExpenseMix"></canvas>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title">🧾 Status Pembayaran Order Bulan Ini</div>
        <?php if (array_sum($payStatusData) === 0): ?>
            <p style="font-size:0.88rem;color:#64748b;padding:24px 0;text-align:center;">Belum ada order terjadwal pada bulan ini.</p>
        <?php else: ?>
            <div style="position:relative;height:240px;">
                <canvas id="chartInvoiceStatus"></canvas>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- TABEL TOP 5 PELANGGAN BULAN INI -->
<div class="card">
    <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;">
        <span>🏆 Top 5 Pelanggan Teraktif Bulan Ini</span>
        <a href="index.php?page=reports&period=monthly" class="btn btn-outline btn-sm">📒 Buka Buku Kas & Laporan Lengkap</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Peringkat & Pelanggan</th>
                    <th>Segmen</th>
                    <th style="text-align:center;">Jumlah Order</th>
                    <th style="text-align:center;">Total Volume Air</th>
                    <th style="text-align:right;">Total Nilai Transaksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topCustomers)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada data transaksi pelanggan pada bulan ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($topCustomers as $idx => $tc): ?>
                    <tr>
                        <td><strong>#<?= $idx + 1 ?> — <?= Security::e($tc['name']) ?></strong></td>
                        <td><span class="badge <?= $tc['customer_type'] === 'B2B' ? 'badge-blue' : 'badge-green' ?>"><?= Security::e($tc['customer_type']) ?></span></td>
                        <td style="text-align:center;"><?= (int)$tc['order_cnt'] ?> Order</td>
                        <td style="text-align:center;"><strong><?= (int)$tc['total_tanks'] ?> Tangki</strong> (<?= number_format((int)$tc['total_liters'], 0, ',', '.') ?> L)</td>
                        <td style="text-align:right;font-weight:700;color:#0284c7;"><?= Helper::rupiah($tc['total_revenue']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- PROFIL OPERASIONAL AKTIF -->
<div class="card">
    <div class="card-title">Profil Operasional Aktif (Otomatis dari Pengaturan Super Admin)</div>
    <table>
        <tr><th style="width:240px;">Nama Badan Usaha</th><td><?= Security::e(Settings::get($pdo, 'company_name')) ?></td></tr>
        <tr><th>Alamat Sumber Mata Air</th><td><?= Security::e(Settings::get($pdo, 'office_address')) ?></td></tr>
        <tr><th>WhatsApp & Email Official</th><td><?= Security::e(Settings::get($pdo, 'official_whatsapp')) ?> | <?= Security::e(Settings::get($pdo, 'official_email')) ?></td></tr>
        <tr><th>Rekening Pembayaran Resmi</th><td><strong><?= Security::e($bankName) ?></strong> — <?= Security::e($bankAcc) ?> (a.n. <?= Security::e($bankHolder) ?>)</td></tr>
    </table>

    <?php if ($role === 'super_admin'): ?>
        <div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap;">
            <a href="index.php?page=settings" class="btn btn-primary">⚙️ Ubah Identitas & Profil Aplikasi</a>
            <a href="index.php?page=operations" class="btn btn-outline">⛽ Catat Pengeluaran / Gaji</a>
            <a href="index.php?page=profile" class="btn btn-outline">🔐 Ganti Password</a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    // 1. Grafik Tren Arus Kas 7 Hari
    var ctxTrend = document.getElementById('chartCashTrend');
    if (ctxTrend) {
        new Chart(ctxTrend, {
            type: 'bar',
            data: {
                labels: <?= json_encode($trendLabels) ?>,
                datasets: [
                    {
                        label: 'Kas Masuk (Rp)',
                        data: <?= json_encode($trendInData) ?>,
                        backgroundColor: 'rgba(22, 163, 74, 0.8)',
                        borderRadius: 5
                    },
                    {
                        label: 'Pengeluaran (Rp)',
                        data: <?= json_encode($trendOutData) ?>,
                        backgroundColor: 'rgba(220, 38, 38, 0.78)',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    // 2. Grafik Volume Pengiriman per Truk
    var ctxTruck = document.getElementById('chartTruckVolume');
    if (ctxTruck) {
        new Chart(ctxTruck, {
            type: 'bar',
            data: {
                labels: <?= json_encode($truckLabels) ?>,
                datasets: [{
                    label: 'Jumlah Tangki Terkirim (1 Tangki = 8.000 L)',
                    data: <?= json_encode($truckTanksData) ?>,
                    backgroundColor: ['#0284c7', '#0ea5e9', '#38bdf8'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    // 3. Grafik Komposisi Pengeluaran
    var ctxExp = document.getElementById('chartExpenseMix');
    if (ctxExp) {
        new Chart(ctxExp, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($expCatLabels) ?>,
                datasets: [{
                    data: <?= json_encode($expCatValues) ?>,
                    backgroundColor: ['#ef4444', '#f97316', '#eab308', '#0284c7', '#6366f1', '#14b8a6', '#8b5cf6', '#ec4899', '#64748b', '#0f172a']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right' } }
            }
        });
    }

    // 4. Grafik Status Pembayaran Invoice
    var ctxPay = document.getElementById('chartInvoiceStatus');
    if (ctxPay) {
        new Chart(ctxPay, {
            type: 'doughnut',
            data: {
                labels: ['Lunas', 'Belum Lunas / Cicilan', 'Jatuh Tempo (Overdue)'],
                datasets: [{
                    data: <?= json_encode($payStatusData) ?>,
                    backgroundColor: ['#16a34a', '#0284c7', '#dc2626']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right' } }
            }
        });
    }
});
</script>