<?php
/** @var PDO $pdo */
FinanceController::syncOverdueOrders($pdo);

$periodMeta = ReportController::resolvePeriod($_GET);
$label      = $periodMeta['label'];
$startDate  = $periodMeta['start_date'];
$endDate    = $periodMeta['end_date'];

$report     = ReportController::buildReportData($pdo, $startDate, $endDate);
$waUrl      = ReportController::buildWhatsappSummaryLink($pdo, $label, $report);

$appName     = Settings::get($pdo, 'app_name', 'BANYU URIP APP');
$companyName = Settings::get($pdo, 'company_name', 'Banyu Urip Mata Air Pegunungan');
$appLogo     = Settings::get($pdo, 'app_logo', '');
$officeAddr  = Settings::get($pdo, 'office_address', '');
$officialWa  = Settings::get($pdo, 'official_whatsapp', '082110007896');
$officialEm  = Settings::get($pdo, 'official_email', 'banyuuripapp@gmail.com');
$hasLogoFile = ($appLogo !== '' && file_exists(PUBLIC_PATH . '/' . $appLogo));

$rangeDisplay = ($startDate === $endDate)
    ? Helper::tanggalIndo($startDate)
    : Helper::tanggalIndo($startDate) . ' s/d ' . Helper::tanggalIndo($endDate);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($label) ?> — <?= Security::e($appName) ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #1e293b; background: #f1f5f9; padding: 20px; font-size: 0.88rem; }
        .sheet { max-width: 960px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 10px; border: 1px solid #cbd5e1; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0284c7; padding-bottom: 14px; margin-bottom: 16px; }
        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
        .sum-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #f8fafc; }
        .sum-lbl { font-size: 0.74rem; color: #64748b; font-weight: 700; }
        .sum-val { font-size: 1.02rem; font-weight: 800; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0 18px; font-size: 0.82rem; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        th { background: #f1f5f9; font-weight: 700; }
        .sign-row { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 32px; text-align: center; }
        .no-print { max-width: 960px; margin: 0 auto 14px; display: flex; gap: 10px; }
        .btn { padding: 9px 16px; border-radius: 7px; text-decoration: none; font-weight: 700; font-size: 0.86rem; cursor: pointer; border: none; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; padding: 0; max-width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn" style="background:#0284c7;color:#fff;">🖨️ Cetak / Simpan PDF Laporan</button>
        <a href="<?= Security::e($waUrl) ?>" target="_blank" class="btn" style="background:#16a34a;color:#fff;">📲 Kirim Ringkasan ke WA Owner</a>
    </div>

    <div class="sheet">
        <div class="header">
            <div style="display:flex;gap:14px;align-items:center;">
                <?php if ($hasLogoFile): ?>
                    <img src="<?= Security::e($appLogo) ?>" alt="Logo" style="width:56px;height:56px;object-fit:contain;">
                <?php endif; ?>
                <div>
                    <h2 style="margin:0;color:#0f172a;"><?= Security::e($appName) ?></h2>
                    <div style="font-weight:700;color:#0284c7;"><?= Security::e($companyName) ?></div>
                    <div style="font-size:0.78rem;color:#475569;"><?= Security::e($officeAddr) ?></div>
                    <div style="font-size:0.78rem;color:#475569;">WA Official: <?= Security::e($officialWa) ?> | Email: <?= Security::e($officialEm) ?></div>
                </div>
            </div>
            <div style="text-align:right;">
                <h2 style="margin:0;color:#0f172a;"><?= strtoupper(Security::e($label)) ?></h2>
                <div style="font-weight:700;color:#0284c7;margin-top:4px;">Periode: <?= Security::e($rangeDisplay) ?></div>
                <div style="font-size:0.76rem;color:#64748b;margin-top:2px;">Dicetak: <?= date('d/m/Y H:i') ?> WIB</div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="sum-box">
                <div class="sum-lbl">SALDO AWAL KAS</div>
                <div class="sum-val"><?= Helper::rupiah($report['opening_balance']) ?></div>
            </div>
            <div class="sum-box">
                <div class="sum-lbl">TOTAL KAS MASUK</div>
                <div class="sum-val" style="color:#16a34a;"><?= Helper::rupiah($report['total_in']) ?></div>
                <div style="font-size:0.7rem;color:#64748b;">Tunai: <?= Helper::rupiah($report['cash_in']) ?> | TF: <?= Helper::rupiah($report['transfer_in']) ?></div>
            </div>
            <div class="sum-box">
                <div class="sum-lbl">TOTAL PENGELUARAN OPS</div>
                <div class="sum-val" style="color:#dc2626;"><?= Helper::rupiah($report['total_out']) ?></div>
            </div>
            <div class="sum-box">
                <div class="sum-lbl">SALDO AKHIR KAS</div>
                <div class="sum-val" style="color:#0284c7;"><?= Helper::rupiah($report['closing_balance']) ?></div>
                <div style="font-size:0.7rem;color:#64748b;">Surplus Periode: <?= Helper::rupiah($report['net_cashflow']) ?></div>
            </div>
        </div>

        <h4 style="margin:0 0 6px;">I. BUKU KAS OPERASIONAL (MUTASI KRONOLOGIS)</h4>
        <table>
            <thead>
                <tr>
                    <th style="width:95px;">Tanggal</th>
                    <th style="width:130px;">No. Bukti</th>
                    <th>Uraian Transaksi</th>
                    <th style="text-align:right;width:115px;">Masuk (Debet)</th>
                    <th style="text-align:right;width:115px;">Keluar (Kredit)</th>
                    <th style="text-align:right;width:125px;">Saldo Kas</th>
                </tr>
            </thead>
            <tbody>
                <tr style="background:#f8fafc;font-weight:700;">
                    <td><?= Helper::tanggalIndo($startDate) ?></td>
                    <td>-</td>
                    <td>SALDO AWAL KAS</td>
                    <td style="text-align:right;">-</td>
                    <td style="text-align:right;">-</td>
                    <td style="text-align:right;"><?= Helper::rupiah($report['opening_balance']) ?></td>
                </tr>
                <?php if (empty($report['entries'])): ?>
                    <tr><td colspan="6" style="text-align:center;color:#64748b;">Tidak ada transaksi kas pada periode ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($report['entries'] as $row): ?>
                    <tr>
                        <td><?= Helper::tanggalIndo($row['tx_date']) ?></td>
                        <td><?= Security::e($row['ref_no']) ?></td>
                        <td><strong>[<?= Security::e($row['category']) ?>]</strong> <?= Security::e($row['description']) ?></td>
                        <td style="text-align:right;"><?= $row['debit'] > 0 ? Helper::rupiah($row['debit']) : '-' ?></td>
                        <td style="text-align:right;"><?= $row['credit'] > 0 ? Helper::rupiah($row['credit']) : '-' ?></td>
                        <td style="text-align:right;font-weight:700;"><?= Helper::rupiah($row['balance']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:#f1f5f9;font-weight:800;">
                    <td colspan="3" style="text-align:right;">TOTAL MUTASI & SALDO AKHIR KAS</td>
                    <td style="text-align:right;"><?= Helper::rupiah($report['total_in']) ?></td>
                    <td style="text-align:right;"><?= Helper::rupiah($report['total_out']) ?></td>
                    <td style="text-align:right;"><?= Helper::rupiah($report['closing_balance']) ?></td>
                </tr>
            </tbody>
        </table>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div>
                <h4 style="margin:0 0 6px;">II. REKAP PENGELUARAN PER KATEGORI</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th style="text-align:center;">Jml</th>
                            <th style="text-align:right;">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['cat_summary'] as $cat): ?>
                            <tr>
                                <td><?= Security::e($cat['label']) ?></td>
                                <td style="text-align:center;"><?= (int)$cat['count'] ?>x</td>
                                <td style="text-align:right;"><?= Helper::rupiah($cat['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div>
                <h4 style="margin:0 0 6px;">III. REKAP ARMADA & VOLUME DISTRIBUSI</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Armada</th>
                            <th style="text-align:center;">Tangki / Liter</th>
                            <th style="text-align:right;">Omzet</th>
                            <th style="text-align:right;">Biaya Ops</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['truck_summary'] as $tr): ?>
                            <tr>
                                <td><strong><?= Security::e($tr['plate_number']) ?></strong></td>
                                <td style="text-align:center;"><?= (int)$tr['tanks'] ?> Tgk (<?= number_format((int)$tr['liters'], 0, ',', '.') ?> L)</td>
                                <td style="text-align:right;"><?= Helper::rupiah($tr['revenue']) ?></td>
                                <td style="text-align:right;"><?= Helper::rupiah($tr['expense']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background:#f8fafc;font-weight:700;">
                            <td>TOTAL OMZET</td>
                            <td style="text-align:center;"><?= $report['sales']['total_tanks'] ?> Tgk (<?= number_format($report['sales']['total_liters'], 0, ',', '.') ?> L)</td>
                            <td colspan="2" style="text-align:right;"><?= Helper::rupiah($report['sales']['gross_sales']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sign-row">
            <div>
                <div>Dibuat Oleh,</div>
                <div style="margin-top:55px;font-weight:700;">( <?= Security::e(Auth::user()['full_name'] ?? 'Admin Operasional') ?> )</div>
                <div style="font-size:0.76rem;color:#64748b;">Admin Operasional & Keuangan</div>
            </div>
            <div>
                <div>Disetujui / Diketahui Oleh,</div>
                <div style="margin-top:55px;font-weight:700;">( ____________________ )</div>
                <div style="font-size:0.76rem;color:#64748b;">Owner / Pimpinan <?= Security::e($companyName) ?></div>
            </div>
        </div>
    </div>
</body>
</html>