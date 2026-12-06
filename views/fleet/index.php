<?php
/** @var PDO $pdo */
$trucks = $pdo->query(
    "SELECT t.*, u.full_name AS driver_name, u.phone_wa AS driver_wa 
     FROM trucks t 
     LEFT JOIN users u ON t.default_driver_id = u.id 
     ORDER BY t.id ASC"
)->fetchAll();

$drivers = $pdo->query("SELECT id, full_name, phone_wa FROM users WHERE role = 'driver' AND is_active = 1 ORDER BY full_name ASC")->fetchAll();
?>

<div class="card">
    <div class="card-title">Kontrol Armada 3 Truk Tangki (Kapasitas 8.000 Liter)</div>
    <p style="font-size:0.88rem;color:#64748b;margin-bottom:16px;">
        Atur plat nomor asli truk Anda, pasangkan dengan sopir tetapnya, dan pantau kesiapan unit sebelum menerima jadwal pengiriman harian.
    </p>

    <?php if (empty($drivers)): ?>
        <div class="alert alert-warning">
            Belum ada akun dengan peran <strong>Sopir Armada</strong>. Silakan tambahkan terlebih dahulu di menu <strong>Akun Admin & Sopir</strong> (khusus Super Admin).
        </div>
    <?php endif; ?>

    <div class="grid-2">
        <?php foreach ($trucks as $t): ?>
            <div class="card" style="border:1px solid #cbd5e1; margin-bottom:0;">
                <form method="POST" action="index.php?page=fleet&action=update">
                    <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                    <input type="hidden" name="truck_id" value="<?= (int)$t['id'] ?>">

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                        <strong><?= Security::e($t['truck_name']) ?></strong>
                        <?php if ($t['status'] === 'available'): ?>
                            <span class="badge badge-green">Ready / Siap Kirim</span>
                        <?php elseif ($t['status'] === 'on_delivery'): ?>
                            <span class="badge badge-blue">Sedang Kirim</span>
                        <?php else: ?>
                            <span class="badge badge-red">Perawatan / Servis</span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nomor Polisi (Plat Truk)</label>
                        <input type="text" name="plate_number" value="<?= Security::e($t['plate_number']) ?>" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nama / Kode Armada</label>
                        <input type="text" name="truck_name" value="<?= Security::e($t['truck_name']) ?>" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Kapasitas Tangki (Liter)</label>
                        <input type="number" name="capacity_liters" value="<?= (int)$t['capacity_liters'] ?>" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Sopir Tetap (Default Driver)</label>
                        <select name="default_driver_id" class="form-control">
                            <option value="0">-- Belum Dipasangkan Sopir --</option>
                            <?php foreach ($drivers as $d): ?>
                                <option value="<?= (int)$d['id'] ?>" <?= ((int)$t['default_driver_id'] === (int)$d['id']) ? 'selected' : '' ?>>
                                    <?= Security::e($d['full_name']) ?> (<?= Security::e($d['phone_wa']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status Operasional Truk</label>
                        <select name="status" class="form-control">
                            <option value="available" <?= $t['status'] === 'available' ? 'selected' : '' ?>>Ready / Siap Kirim</option>
                            <option value="on_delivery" <?= $t['status'] === 'on_delivery' ? 'selected' : '' ?>>Sedang Kirim di Jalan</option>
                            <option value="maintenance" <?= $t['status'] === 'maintenance' ? 'selected' : '' ?>>Perawatan / Bengkel</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Kondisi Truk / Jadwal Servis</label>
                        <input type="text" name="notes" value="<?= Security::e($t['notes'] ?? '') ?>" class="form-control" placeholder="Contoh: Ganti oli tgl 20, ban baru">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;">💾 Simpan Perubahan Armada</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>