<?php
/** @var PDO $pdo */
FinanceController::syncOverdueOrders($pdo);

$periodMeta = ReportController::resolvePeriod($_GET);
$period     = $periodMeta['period'];
$label      = $periodMeta['label'];
$startDate  = $periodMeta['start_date'];
$endDate    = $periodMeta['end_date'];

$report     = ReportController::buildReportData($pdo, $startDate, $endDate);
$waUrl      = ReportController::buildWhatsappSummaryLink($pdo, $label, $report);
$printUrl   = 'index.php?page=report_print&period=' . urlencode($period) . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate);

$rangeDisplay = ($startDate === $endDate)
    ? Helper::tanggalIndo($startDate)
    : Helper::tanggalIndo($startDate) . ' s/d ' . Helper::tanggalIndo($endDate);
?>

<!-- PANEL FILTER PERIODE & TOMBOL CETAK / PDF -->
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
        <div>
            <div style="font-size:1.05rem;font-weight:800;color:#0f172a;"><?= Security::e($label) ?></div>
            <div style="font-size:0.85rem;color:#0284c7;font-weight:600;">Periode Aktif: <?= Security::e($rangeDisplay) ?></div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= Security::e($printUrl) ?>" target="_blank" class="btn btn-primary">
                🖨️ Cetak / Simpan PDF Laporan
            </a>
            <a href="<?= Security::e($waUrl) ?>" target="_blank" class="btn btn-primary" style="background:#16a34a;">
                📲 Kirim Ringkasan ke WA Owner
            </a>
        </div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;padding-top:12px;border-top:1px solid #e2e8f0;">
        <a href="index.php?page=reports&period=daily" class="btn <?= $period === 'daily' ? 'btn-primary' : 'btn-outline' ?> btn-sm">
            📅 Harian (Hari Ini)
        </a>
        <a href="index.php?page=reports&period=weekly" class="btn <?= $period === 'weekly' ? 'btn-primary' : 'btn-outline' ?> btn-sm">
            📆 Mingguan (7 Hari)
        </a>
        <a href="index.php?page=reports&period=monthly" class="btn <?= $period === 'monthly' ? 'btn-primary' : 'btn-outline' ?> btn-sm">
            🗓️ Bulanan (Bulan Ini)
        </a>

        <form method="GET" action="index.php" style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap;margin-left:auto;">
            <input type="hidden" name="page" value="reports">
            <input type="hidden" name="period" value="custom">
            <div>
                <label style="display:block;font-size:0.74rem;font-weight:600;color:#64748b;">Dari Tanggal</label>
                <input type="date" name="start_date" value="<?= Security::e($startDate) ?>" class="form-control" style="padding:5px 8px;font-size:0.84rem;" required>
            </div>
            <div>
                <label style="display:block;font-size:0.74rem;font-weight:600;color:#64748b;">Sampai Tanggal</label>
                <input type="date" name="end_date" value="<?= Security::e($endDate) ?>" class="form-control" style="padding:5px 8px;font-size:0.84rem;" required>
            </div>
            <button type="submit" class="btn btn-outline btn-sm" style="height:33px;">🔍 Tampilkan Rentang</button>
        </form>
    </div>
</div>

<!-- 4 KARTU RINGKASAN POSISI KAS & SURPLUS PERIODE -->
<div class="grid-4" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-label">Total Kas Masuk Periode</div>
        <div class="stat-value" style="color:#16a34a;"><?= Helper::rupiah($report['total_in']) ?></div>
        <div style="font-size:0.75rem;color:#64748b;margin-top:4px;">
            Tunai: <?= Helper::rupiah($report['cash_in']) ?> | TF: <?= Helper::rupiah($report['transfer_in']) ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Pengeluaran Periode</div>
        <div class="stat-value" style="color:#dc2626;"><?= Helper::rupiah($report['total_out']) ?></div>
        <div style="font-size:0.75rem;color:#64748b;margin-top:4px;">
            Lapangan: <?= Helper::rupiah($report['field_out']) ?> | Pokok: <?= Helper::rupiah($report['fixed_out']) ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Arus Kas Bersih (Surplus/Defisit)</div>
        <div class="stat-value" style="color:<?= $report['net_cashflow'] >= 0 ? '#0284c7' : '#dc2626' ?>;">
            <?= Helper::rupiah($report['net_cashflow']) ?>
        </div>
        <div style="font-size:0.75rem;color:#64748b;margin-top:4px;">
            Saldo Awal: <?= Helper::rupiah($report['opening_balance']) ?>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Saldo Akhir Kas & Volume Air</div>
        <div class="stat-value"><?= Helper::rupiah($report['closing_balance']) ?></div>
        <div style="font-size:0.75rem;color:#0284c7;font-weight:600;margin-top:4px;">
            <?= $report['sales']['total_tanks'] ?> Tangki (<?= number_format($report['sales']['total_liters'], 0, ',', '.') ?> L)
        </div>
    </div>
</div>

<!-- RINGKASAN OMZET PENJUALAN & SEGMEN -->
<div class="card" style="background:#f8fafc;">
    <div class="card-title">Ringkasan Penjualan & Distribusi Air Bersih Periode Ini</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;font-size:0.88rem;">
        <div>
            <span style="color:#64748b;">Total Order Dijadwalkan:</span><br>
            <strong><?= $report['sales']['total_orders'] ?> Order</strong> (<?= $report['sales']['delivered_orders'] ?> Selesai Bongkar)
        </div>
        <div>
            <span style="color:#64748b;">Total Nilai Penjualan (Omzet):</span><br>
            <strong style="color:#0f172a;"><?= Helper::rupiah($report['sales']['gross_sales']) ?></strong>
        </div>
        <div>
            <span style="color:#64748b;">Kontribusi Segmen B2B:</span><br>
            <strong style="color:#0284c7;"><?= Helper::rupiah($report['sales']['b2b_sales']) ?></strong>
        </div>
        <div>
            <span style="color:#64748b;">Kontribusi Segmen B2C / UMKM:</span><br>
            <strong style="color:#16a34a;"><?= Helper::rupiah($report['sales']['b2c_sales']) ?></strong>
        </div>
    </div>
</div>

<!-- BUKU KAS OPERASIONAL KRONOLOGIS (DEBET, KREDIT & SALDO BERJALAN) -->
<div class="card">
    <div class="card-title">📒 Buku Kas Operasional (Mutasi Debet, Kredit & Saldo Berjalan)</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. Bukti</th>
                    <th>Kategori & Uraian Transaksi</th>
                    <th style="text-align:right;">Kas Masuk (Debet)</th>
                    <th style="text-align:right;">Kas Keluar (Kredit)</th>
                    <th style="text-align:right;">Saldo Kas</th>
                </tr>
            </thead>
            <tbody>
                <tr style="background:#f1f5f9;font-weight:700;">
                    <td><?= Helper::tanggalIndo($startDate) ?></td>
                    <td>-</td>
                    <td>SALDO AWAL KAS (Akumulasi sebelum periode ini)</td>
                    <td style="text-align:right;">-</td>
                    <td style="text-align:right;">-</td>
                    <td style="text-align:right;"><?= Helper::rupiah($report['opening_balance']) ?></td>
                </tr>

                <?php if (empty($report['entries'])): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:#64748b;padding:18px;">
                            Tidak ada transaksi kas masuk maupun kas keluar pada rentang tanggal ini.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($report['entries'] as $row): ?>
                    <tr>
                        <td style="white-space:nowrap;"><?= Helper::tanggalIndo($row['tx_date']) ?></td>
                        <td style="white-space:nowrap;"><strong><?= Security::e($row['ref_no']) ?></strong></td>
                        <td>
                            <span class="badge <?= $row['type'] === 'in' ? 'badge-green' : 'badge-red' ?>" style="font-size:0.7rem;">
                                <?= Security::e($row['category']) ?>
                            </span><br>
                            <span style="font-size:0.84rem;"><?= Security::e($row['description']) ?></span>
                        </td>
                        <td style="text-align:right;color:#16a34a;font-weight:600;white-space:nowrap;">
                            <?= $row['debit'] > 0 ? Helper::rupiah($row['debit']) : '-' ?>
                        </td>
                        <td style="text-align:right;color:#dc2626;font-weight:600;white-space:nowrap;">
                            <?= $row['credit'] > 0 ? Helper::rupiah($row['credit']) : '-' ?>
                        </td>
                        <td style="text-align:right;font-weight:700;white-space:nowrap;">
                            <?= Helper::rupiah($row['balance']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <tr style="background:#f0f9ff;font-weight:800;border-top:2px solid #0284c7;">
                    <td colspan="3" style="text-align:right;">TOTAL MUTASI & SALDO AKHIR KAS PERIODE INI</td>
                    <td style="text-align:right;color:#16a34a;"><?= Helper::rupiah($report['total_in']) ?></td>
                    <td style="text-align:right;color:#dc2626;"><?= Helper::rupiah($report['total_out']) ?></td>
                    <td style="text-align:right;color:#0f172a;"><?= Helper::rupiah($report['closing_balance']) ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- GRID 2 KOLOM: REKAP PENGELUARAN PER KATEGORI & PERFORMA 3 ARMADA TRUK -->
<div class="grid-2">
    <div class="card">
        <div class="card-title">Rekap Pengeluaran (Biaya Lapangan vs Pengeluaran Pokok)</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pilar & Kategori Biaya</th>
                        <th style="text-align:center;">Transaksi</th>
                        <th style="text-align:right;">Total Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['cat_summary'] as $cat): ?>
                        <tr>
                            <td>
                                <span class="badge <?= $cat['group'] === 'fixed' ? 'badge-red' : 'badge-blue' ?>" style="font-size:0.66rem;">
                                    <?= $cat['group'] === 'fixed' ? 'Pokok' : 'Lapangan' ?>
                                </span>
                                <?= Security::e($cat['label']) ?>
                            </td>
                            <td style="text-align:center;"><?= (int)$cat['count'] ?>x</td>
                            <td style="text-align:right;font-weight:700;color:<?= $cat['total'] > 0 ? '#dc2626' : '#64748b' ?>;">
                                <?= Helper::rupiah($cat['total']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="background:#f8fafc;font-weight:700;">
                        <td colspan="2">Subtotal Biaya Lapangan / Pengeluaran Pokok</td>
                        <td style="text-align:right;font-size:0.8rem;">
                            Lapangan: <?= Helper::rupiah($report['field_out']) ?> | Pokok: <?= Helper::rupiah($report['fixed_out']) ?>
                        </td>
                    </tr>
                    <tr style="background:#fef2f2;font-weight:800;">
                        <td>TOTAL SELURUH PENGELUARAN</td>
                        <td style="text-align:center;">-</td>
                        <td style="text-align:right;color:#dc2626;"><?= Helper::rupiah($report['total_out']) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Produktivitas & Biaya per Armada Truk</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Armada Truk</th>
                        <th style="text-align:center;">Ritase / Liter</th>
                        <th style="text-align:right;">Omzet</th>
                        <th style="text-align:right;">Biaya Ops</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['truck_summary'] as $tr): ?>
                        <tr>
                            <td>
                                <strong><?= Security::e($tr['plate_number']) ?></strong><br>
                                <small style="color:#64748b;"><?= Security::e($tr['truck_name']) ?></small>
                            </td>
                            <td style="text-align:center;">
                                <strong><?= (int)$tr['tanks'] ?> Tangki</strong><br>
                                <small style="color:#64748b;"><?= number_format((int)$tr['liters'], 0, ',', '.') ?> L</small>
                            </td>
                            <td style="text-align:right;color:#16a34a;font-weight:600;">
                                <?= Helper::rupiah($tr['revenue']) ?>
                            </td>
                            <td style="text-align:right;color:#dc2626;font-weight:600;">
                                <?= Helper::rupiah($tr['expense']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>