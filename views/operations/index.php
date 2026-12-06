<?php
/** @var PDO $pdo */
$user     = Auth::user();
$role     = $user['role'] ?? '';
$isDriver = $role === 'driver';

$trucks    = $pdo->query("SELECT id, plate_number, truck_name FROM trucks ORDER BY id ASC")->fetchAll();
$drivers   = !$isDriver ? $pdo->query("SELECT id, full_name FROM users WHERE role = 'driver' AND is_active = 1 ORDER BY full_name ASC")->fetchAll() : [];
$employees = !$isDriver ? $pdo->query("SELECT id, full_name, role FROM users WHERE role IN ('super_admin', 'admin', 'driver') AND is_active = 1 ORDER BY full_name ASC")->fetchAll() : [];

// Hitung uang tunai COD yang saat ini masih dipegang sopir (jika login sebagai sopir)
$heldGrossCash  = 0.0;
$heldCount      = 0;
$todayDriverExp = 0.0;

if ($isDriver) {
    $did = (int)$user['id'];
    $stmtH = $pdo->prepare(
        "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total_cash 
         FROM orders 
         WHERE driver_id = :did AND payment_method = 'cash' AND delivery_status = 'delivered' AND driver_cash_status = 'held_by_driver'"
    );
    $stmtH->execute(['did' => $did]);
    $hRow = $stmtH->fetch();
    $heldCount     = (int)($hRow['cnt'] ?? 0);
    $heldGrossCash = (float)($hRow['total_cash'] ?? 0);

    $stmtE = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM operational_expenses WHERE driver_id = :did AND expense_group = 'field' AND expense_date = CURDATE()");
    $stmtE->execute(['did' => $did]);
    $todayDriverExp = (float)$stmtE->fetchColumn();
}

// Daftar Pengeluaran (Sopir hanya melihat biaya lapangan miliknya; Admin/Owner melihat lapangan + pokok)
if ($isDriver) {
    $stmtExpList = $pdo->prepare(
        "SELECT e.*, t.plate_number, u.full_name AS person_name 
         FROM operational_expenses e
         LEFT JOIN trucks t ON e.truck_id = t.id
         LEFT JOIN users u ON e.driver_id = u.id
         WHERE e.driver_id = :did AND e.expense_group = 'field'
         ORDER BY e.id DESC LIMIT 30"
    );
    $stmtExpList->execute(['did' => (int)$user['id']]);
    $expenses = $stmtExpList->fetchAll();
} else {
    $expenses = $pdo->query(
        "SELECT e.*, t.plate_number, u.full_name AS person_name 
         FROM operational_expenses e
         LEFT JOIN trucks t ON e.truck_id = t.id
         LEFT JOIN users u ON e.driver_id = u.id
         ORDER BY e.id DESC LIMIT 50"
    )->fetchAll();
}

// Daftar Setoran Sopir ke Owner
if ($isDriver) {
    $stmtRem = $pdo->prepare(
        "SELECT r.*, d.full_name AS driver_name, v.full_name AS verifier_name
         FROM driver_remittances r
         JOIN users d ON r.driver_id = d.id
         LEFT JOIN users v ON r.verified_by = v.id
         WHERE r.driver_id = :did
         ORDER BY r.id DESC LIMIT 25"
    );
    $stmtRem->execute(['did' => (int)$user['id']]);
    $remittances = $stmtRem->fetchAll();
} else {
    $remittances = $pdo->query(
        "SELECT r.*, d.full_name AS driver_name, v.full_name AS verifier_name
         FROM driver_remittances r
         JOIN users d ON r.driver_id = d.id
         LEFT JOIN users v ON r.verified_by = v.id
         ORDER BY FIELD(r.status, 'pending', 'verified', 'rejected'), r.id DESC LIMIT 40"
    )->fetchAll();
}

$fieldCatLabels = [
    'bbm'              => '⛽ Solar / BBM Armada',
    'retribusi'        => '💧 Retribusi Sumber Air / Desa',
    'tol_parkir'       => '🛣️ Tol, Parkir & Timbangan',
    'perawatan'        => '🔧 Servis, Oli, Ban & Perawatan',
    'operasional_lain' => '📦 Biaya Lapangan Lainnya',
];

$fixedCatLabels = [
    'gaji'              => '👨‍✈️ Gaji, Upah & Komisi Karyawan/Sopir',
    'listrik_utilitas'  => '⚡ Listrik Pompa Air, Air & Internet',
    'pajak_kir'         => '📄 Pajak Kendaraan (STNK), KIR & Izin',
    'angsuran_asuransi' => '🏦 Angsuran / Leasing Truk & Asuransi',
    'overhead_lain'     => '🏢 Biaya Kantor, ATK & Pokok Lainnya',
];

$allCatLabels = array_merge($fieldCatLabels, $fixedCatLabels);
?>

<div class="grid-2">
    <!-- FORM 1: CATAT BIAYA OPERASIONAL LAPANGAN (BBM, RETRIBUSI, PERAWATAN) -->
    <div class="card">
        <div class="card-title">⛽ Catat Biaya Operasional Lapangan</div>
        <form method="POST" action="index.php?page=operations&action=expense" enctype="multipart/form-data">
            <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

            <div class="form-group">
                <label class="form-label">Tanggal Pengeluaran *</label>
                <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Kategori Biaya Lapangan *</label>
                <select name="category" class="form-control">
                    <?php foreach ($fieldCatLabels as $k => $lbl): ?>
                        <option value="<?= Security::e($k) ?>"><?= Security::e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Armada Truk Terkait (Opsional)</label>
                <select name="truck_id" class="form-control">
                    <option value="0">-- Pilih Armada Truk --</option>
                    <?php foreach ($trucks as $t): ?>
                        <option value="<?= (int)$t['id'] ?>"><?= Security::e($t['plate_number']) ?> — <?= Security::e($t['truck_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (!$isDriver): ?>
                <div class="form-group">
                    <label class="form-label">Sopir Terkait (Opsional)</label>
                    <select name="driver_id" class="form-control">
                        <option value="0">-- Pilih Sopir --</option>
                        <?php foreach ($drivers as $d): ?>
                            <option value="<?= (int)$d['id'] ?>"><?= Security::e($d['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">Nominal Pengeluaran (Rp) *</label>
                <input type="number" name="amount" min="1" class="form-control" placeholder="Contoh: 150000" required>
            </div>

            <div class="form-group">
                <label class="form-label">Keterangan / Nama SPBU / Pos Retribusi *</label>
                <input type="text" name="description" class="form-control" placeholder="Contoh: Solar Dexlite 20L SPBU Bawen / Retribusi Sumber" required>
            </div>

            <div class="form-group">
                <label class="form-label">Foto Nota / Struk (Opsional, Maks 2 MB)</label>
                <input type="file" name="receipt_photo" accept="image/jpeg,image/png,image/webp" class="form-control">
            </div>

            <button type="submit" class="btn btn-primary">💾 Simpan Biaya Lapangan</button>
        </form>
    </div>

    <!-- FORM 2: PENGELUARAN POKOK & TETAP (KHUSUS ADMIN/OWNER) ATAU SETORAN COD (SOPIR) -->
    <?php if (!$isDriver): ?>
        <div class="card" style="border-top:4px solid #0f172a;">
            <div class="card-title">🏢 Catat Pengeluaran Pokok & Overhead Tetap</div>
            <form method="POST" action="index.php?page=operations&action=expense" enctype="multipart/form-data">
                <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

                <div class="form-group">
                    <label class="form-label">Tanggal Pembayaran / Beban *</label>
                    <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Kategori Pengeluaran Pokok *</label>
                    <select name="category" class="form-control">
                        <?php foreach ($fixedCatLabels as $k => $lbl): ?>
                            <option value="<?= Security::e($k) ?>"><?= Security::e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Karyawan / Sopir Penerima (Khusus Gaji/Komisi, Opsional)</label>
                    <select name="driver_id" class="form-control">
                        <option value="0">-- Umum / Bukan Perorangan --</option>
                        <?php foreach ($employees as $emp): ?>
                            <option value="<?= (int)$emp['id'] ?>">
                                <?= Security::e($emp['full_name']) ?> (<?= Security::e(Helper::roleLabel($emp['role'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Unit Truk Terkait (Khusus Pajak STNK / KIR / Angsuran, Opsional)</label>
                    <select name="truck_id" class="form-control">
                        <option value="0">-- Umum / Kantor --</option>
                        <?php foreach ($trucks as $t): ?>
                            <option value="<?= (int)$t['id'] ?>"><?= Security::e($t['plate_number']) ?> — <?= Security::e($t['truck_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Nominal Pengeluaran Pokok (Rp) *</label>
                    <input type="number" name="amount" min="1" class="form-control" placeholder="Contoh: 3500000" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Uraian / Periode Pembayaran *</label>
                    <input type="text" name="description" class="form-control" placeholder="Contoh: Gaji Bulanan Sopir Budi Desember 2026 / Token Listrik Pompa" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Bukti Transfer / Slip Gaji / Kwitansi (Opsional, Maks 2 MB)</label>
                    <input type="file" name="receipt_photo" accept="image/jpeg,image/png,image/webp" class="form-control">
                </div>

                <button type="submit" class="btn btn-primary" style="background:#0f172a;">📑 Simpan Pengeluaran Pokok</button>
            </form>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-title">💵 Setoran Uang Tunai COD ke Owner</div>
            <div style="background:#f0f9ff;border:1px solid #bae6fd;padding:12px;border-radius:8px;margin-bottom:14px;font-size:0.88rem;">
                <div><strong>Uang Tunai COD Dipegang Saat Ini:</strong> <span style="color:#dc2626;font-weight:800;"><?= Helper::rupiah($heldGrossCash) ?></span> (<?= $heldCount ?> pengiriman)</div>
                <div style="margin-top:4px;"><strong>Biaya BBM/Retribusi Anda Hari Ini:</strong> <?= Helper::rupiah($todayDriverExp) ?></div>
            </div>

            <?php if ($heldGrossCash > 0): ?>
                <form method="POST" action="index.php?page=operations&action=remit" enctype="multipart/form-data">
                    <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

                    <div class="form-group">
                        <label class="form-label">Tanggal Setoran *</label>
                        <input type="date" name="remittance_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Total Uang COD Terkumpul (Rp)</label>
                        <input type="text" class="form-control" value="<?= Helper::rupiah($heldGrossCash) ?>" readonly style="background:#f8fafc;font-weight:700;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Potongan Biaya Lapangan BBM/Retribusi (Rp)</label>
                        <input type="number" name="expense_deducted" id="expDeductInput" min="0" max="<?= (int)$heldGrossCash ?>"
                               value="<?= (int)min($heldGrossCash, $todayDriverExp) ?>" class="form-control" oninput="calcNetRemit()">
                        <small style="color:#64748b;font-size:0.78rem;">Isi 0 jika uang COD disetor penuh tanpa dipotong biaya BBM/retribusi.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nominal Bersih Disetorkan ke Owner</label>
                        <input type="text" id="netRemitPreview" class="form-control"
                               value="<?= Helper::rupiah(max(0, $heldGrossCash - min($heldGrossCash, $todayDriverExp))) ?>"
                               readonly style="background:#dcfce7;color:#166534;font-weight:800;">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bukti Transfer Setoran / Foto Serah Terima Tunai (Opsional)</label>
                        <input type="file" name="transfer_proof" accept="image/jpeg,image/png,image/webp" class="form-control">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Setoran (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Contoh: Transfer ke BCA Owner jam 17.00 / Serah tunai di kantor">
                    </div>

                    <button type="submit" class="btn btn-primary" style="background:#16a34a;">📤 Ajukan Setoran ke Owner</button>
                </form>

                <script>
                function calcNetRemit() {
                    var gross = <?= (int)$heldGrossCash ?>;
                    var ded = parseInt(document.getElementById('expDeductInput').value) || 0;
                    var net = Math.max(0, gross - ded);
                    document.getElementById('netRemitPreview').value = 'Rp ' + net.toLocaleString('id-ID');
                }
                </script>
            <?php else: ?>
                <p style="font-size:0.9rem;color:#16a34a;font-weight:600;">
                    ✅ Tidak ada tunggakan uang tunai COD yang perlu disetorkan saat ini.
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- TABEL RIWAYAT SETORAN TUNAI SOPIR -->
<div class="card">
    <div class="card-title">💵 Riwayat Setoran Tunai COD Sopir ke Owner</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Setoran & Tanggal</th>
                    <th>Sopir</th>
                    <th>Rincian Gross, Potongan & Bersih</th>
                    <th>Status & Bukti</th>
                    <?php if (!$isDriver): ?><th>Verifikasi Owner</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($remittances)): ?>
                    <tr><td colspan="<?= $isDriver ? 4 : 5 ?>" style="text-align:center;color:#64748b;">Belum ada riwayat setoran sopir.</td></tr>
                <?php endif; ?>
                <?php foreach ($remittances as $r): ?>
                    <tr>
                        <td>
                            <strong><?= Security::e($r['remittance_number']) ?></strong><br>
                            <small style="color:#64748b;"><?= Helper::tanggalIndo($r['remittance_date']) ?></small>
                        </td>
                        <td><strong><?= Security::e($r['driver_name']) ?></strong></td>
                        <td>
                            <div style="font-size:0.82rem;">Gross COD: <?= Helper::rupiah($r['gross_cash_collected']) ?></div>
                            <div style="font-size:0.82rem;color:#d97706;">Potongan Biaya: -<?= Helper::rupiah($r['expense_deducted']) ?></div>
                            <div style="font-size:0.9rem;color:#16a34a;font-weight:800;">Setor Bersih: <?= Helper::rupiah($r['net_amount_submitted']) ?></div>
                        </td>
                        <td>
                            <?php
                            $rBadge = match ($r['status']) {
                                'verified' => ['Terverifikasi Lunas', 'badge-green'],
                                'rejected' => ['Ditolak / Revisi', 'badge-red'],
                                default    => ['Menunggu Verifikasi', 'badge-blue'],
                            };
                            ?>
                            <span class="badge <?= $rBadge[1] ?>"><?= $rBadge[0] ?></span>
                            <?php if (!empty($r['transfer_proof'])): ?>
                                <br><a href="<?= Security::e($r['transfer_proof']) ?>" target="_blank" style="font-size:0.78rem;color:#0284c7;font-weight:600;">🖼️ Bukti Setor</a>
                            <?php endif; ?>
                            <?php if (!empty($r['notes'])): ?>
                                <br><small style="color:#64748b;"><?= Security::e($r['notes']) ?></small>
                            <?php endif; ?>
                        </td>
                        <?php if (!$isDriver): ?>
                            <td>
                                <?php if ($r['status'] === 'pending'): ?>
                                    <form method="POST" action="index.php?page=operations&action=verify_remit" style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                                        <input type="hidden" name="remittance_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" name="decision" value="verify" class="btn btn-primary btn-sm" style="background:#16a34a;">✅ Verifikasi Terima</button>
                                        <button type="submit" name="decision" value="reject" class="btn btn-outline btn-sm" style="color:#dc2626;border-color:#fca5a5;">❌ Tolak</button>
                                    </form>
                                <?php else: ?>
                                    <small style="color:#64748b;">Oleh: <?= Security::e($r['verifier_name'] ?? '-') ?></small>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- TABEL RIWAYAT PENGELUARAN (LAPANGAN & POKOK) -->
<div class="card">
    <div class="card-title">
        <?= $isDriver ? 'Daftar Biaya Operasional Lapangan Saya' : 'Daftar Seluruh Pengeluaran (Biaya Lapangan & Pengeluaran Pokok)' ?>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Bukti & Tanggal</th>
                    <th>Jenis & Kategori</th>
                    <th>Terkait Armada / Personel</th>
                    <th>Nominal & Keterangan</th>
                    <th>Bukti</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($expenses)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada pengeluaran tercatat.</td></tr>
                <?php endif; ?>
                <?php foreach ($expenses as $e): ?>
                    <?php $isFixed = ($e['expense_group'] ?? 'field') === 'fixed'; ?>
                    <tr>
                        <td>
                            <strong><?= Security::e($e['expense_number']) ?></strong><br>
                            <small style="color:#64748b;"><?= Helper::tanggalIndo($e['expense_date']) ?></small>
                        </td>
                        <td>
                            <?php if (!$isDriver): ?>
                                <span class="badge <?= $isFixed ? 'badge-red' : 'badge-blue' ?>" style="font-size:0.68rem;margin-bottom:3px;">
                                    <?= $isFixed ? '🏢 Pengeluaran Pokok' : '⛽ Biaya Lapangan' ?>
                                </span><br>
                            <?php endif; ?>
                            <strong style="font-size:0.84rem;"><?= Security::e($allCatLabels[$e['category']] ?? $e['category']) ?></strong>
                        </td>
                        <td>
                            <strong><?= Security::e($e['plate_number'] ?? 'Umum / Kantor') ?></strong><br>
                            <small style="color:#64748b;"><?= Security::e($e['person_name'] ?? '-') ?></small>
                        </td>
                        <td>
                            <strong style="color:#dc2626;"><?= Helper::rupiah($e['amount']) ?></strong><br>
                            <small><?= Security::e($e['description']) ?></small>
                        </td>
                        <td>
                            <?php if (!empty($e['receipt_photo'])): ?>
                                <a href="<?= Security::e($e['receipt_photo']) ?>" target="_blank" class="btn btn-outline btn-sm">🖼️ Lihat Nota</a>
                            <?php else: ?>
                                <small style="color:#94a3b8;">-</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>