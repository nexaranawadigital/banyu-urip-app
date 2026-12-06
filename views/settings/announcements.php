<?php
/** @var PDO $pdo */
$maintMode = Settings::get($pdo, 'maintenance_mode', '0');
$maintMsg  = Settings::get($pdo, 'maintenance_message', '');
$list      = $pdo->query("SELECT * FROM announcements ORDER BY id DESC LIMIT 30")->fetchAll();
?>

<div class="card" style="border-left:5px solid <?= $maintMode === '1' ? '#dc2626' : '#16a34a' ?>;">
    <div class="card-title">Kontrol Mode Maintenance Sistem (Khusus Super Admin)</div>
    <form method="POST" action="index.php?page=announcements&action=maintenance">
        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

        <div class="form-group">
            <label class="form-label">Status Operasional Aplikasi</label>
            <select name="maintenance_mode" class="form-control">
                <option value="0" <?= $maintMode === '0' ? 'selected' : '' ?>>🟢 NORMAL — Seluruh pengguna (Admin, Sopir, Pelanggan) dapat mengakses sistem</option>
                <option value="1" <?= $maintMode === '1' ? 'selected' : '' ?>>🔴 MAINTENANCE AKTIF — Kunci akses non-Super Admin & tampilkan layar pemeliharaan</option>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Pesan Pemberitahuan di Layar Maintenance</label>
            <textarea name="maintenance_message" rows="2" class="form-control" required><?= Security::e($maintMsg) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">💾 Simpan Status Maintenance</button>
    </form>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-title">Terbitkan Informasi / Pengumuman Baru</div>
        <form method="POST" action="index.php?page=announcements&action=create">
            <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

            <div class="form-group">
                <label class="form-label">Judul Informasi *</label>
                <input type="text" name="title" class="form-control" placeholder="Contoh: Jadwal Operasional Libur Nasional / Penyesuaian Tarif" required>
            </div>

            <div class="form-group">
                <label class="form-label">Target Penerima Informasi</label>
                <select name="target_role" class="form-control">
                    <option value="all">Semua Pengguna (Admin, Sopir & Pelanggan)</option>
                    <option value="customer">Khusus Pelanggan (B2B & B2C)</option>
                    <option value="driver">Khusus Sopir Armada</option>
                    <option value="admin">Khusus Admin Operasional</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Tingkat Prioritas Tampilan</label>
                <select name="priority" class="form-control">
                    <option value="info">Biru — Informasi Umum</option>
                    <option value="warning">Kuning — Peringatan / Jadwal Khusus</option>
                    <option value="urgent">Merah — Sangat Penting / Darurat</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Tayang Sampai Tanggal (Opsional — Kosongkan jika tanpa batas)</label>
                <input type="date" name="expires_at" class="form-control">
            </div>

            <div class="form-group">
                <label class="form-label">Isi Pengumuman *</label>
                <textarea name="content" rows="3" class="form-control" placeholder="Tulis pesan informasi yang jelas bagi pengguna..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary">📢 Terbitkan Informasi</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Daftar Informasi & Pengumuman</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Judul & Isi</th>
                        <th>Target</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                        <tr><td colspan="4" style="text-align:center;color:#64748b;">Belum ada pengumuman diterbitkan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($list as $item): ?>
                        <tr>
                            <td>
                                <strong><?= Security::e($item['title']) ?></strong><br>
                                <small style="color:#475569;"><?= Security::e($item['content']) ?></small>
                                <?php if (!empty($item['expires_at'])): ?>
                                    <br><small style="color:#64748b;">s.d. <?= Helper::tanggalIndo($item['expires_at']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-blue"><?= strtoupper(Security::e($item['target_role'])) ?></span></td>
                            <td>
                                <?php if ((int)$item['is_active'] === 1): ?>
                                    <span class="badge badge-green">Tayang</span>
                                <?php else: ?>
                                    <span class="badge badge-red">Arsip</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="index.php?page=announcements&action=toggle">
                                    <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                                    <input type="hidden" name="announcement_id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">
                                        <?= ((int)$item['is_active'] === 1) ? 'Nonaktifkan' : 'Tayangkan' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>