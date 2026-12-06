<?php
/** @var PDO $pdo */
$usersList = $pdo->query(
    "SELECT u.id, u.full_name, u.username, u.email, u.phone_wa, u.role, u.is_active, u.last_login_at,
            c.name AS customer_name, c.customer_code, c.customer_type
     FROM users u
     LEFT JOIN customers c ON u.customer_id = c.id
     ORDER BY u.id ASC"
)->fetchAll();

$customersList = $pdo->query("SELECT id, customer_code, customer_type, name FROM customers WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
?>

<div class="grid-2">
    <div class="card">
        <div class="card-title">Tambah Akun Baru (Admin, Sopir, atau Pelanggan)</div>
        <form method="POST" action="index.php?page=users&action=create">
            <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

            <div class="form-group">
                <label class="form-label">Peran (Hak Akses) *</label>
                <select name="role" id="userRoleSelect" class="form-control" onchange="toggleCustomerLink()">
                    <option value="driver">Sopir Armada (Tugas kirim, update GPS/TTD & setoran)</option>
                    <option value="customer">Pelanggan (Pesan air mandiri, lacak kirim & cek tagihan)</option>
                    <option value="admin">Admin Operasional (Kelola order, truk & verifikasi bayar)</option>
                    <option value="super_admin">Super Admin (Akses penuh termasuk identitas aplikasi)</option>
                </select>
            </div>

            <div class="form-group" id="customerLinkBox" style="display:none;padding:10px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;">
                <label class="form-label" style="color:#0369a1;">Tautkan ke Profil Pelanggan (Wajib untuk Akun Pelanggan) *</label>
                <select name="customer_id" class="form-control">
                    <option value="0">-- Pilih Pelanggan B2B / B2C --</option>
                    <?php foreach ($customersList as $c): ?>
                        <option value="<?= (int)$c['id'] ?>">
                            [<?= Security::e($c['customer_type']) ?>] <?= Security::e($c['customer_code']) ?> — <?= Security::e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Nama Lengkap / PIC *</label>
                <input type="text" name="full_name" class="form-control" placeholder="Contoh: Budi Santoso / PT Tirta Jaya" required>
            </div>
            <div class="form-group">
                <label class="form-label">Username Login *</label>
                <input type="text" name="username" class="form-control" placeholder="Contoh: sopir1 atau pttirtajaya" required>
            </div>
            <div class="form-group">
                <label class="form-label">Nomor WhatsApp *</label>
                <input type="text" name="phone_wa" class="form-control" placeholder="Contoh: 081234567890" required>
            </div>
            <div class="form-group">
                <label class="form-label">Password Awal (Minimal 8 karakter) *</label>
                <input type="password" name="password" class="form-control" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary">➕ Buat Akun Pengguna</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Daftar Pengguna Terdaftar</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama & Username</th>
                        <th>Peran & Tautan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usersList as $u): ?>
                        <tr>
                            <td>
                                <strong><?= Security::e($u['full_name']) ?></strong><br>
                                <small style="color:#64748b;">@<?= Security::e($u['username']) ?> | WA: <?= Security::e($u['phone_wa']) ?></small>
                            </td>
                            <td>
                                <span class="badge badge-blue"><?= Security::e(Helper::roleLabel($u['role'])) ?></span>
                                <?php if (!empty($u['customer_name'])): ?>
                                    <br><small style="color:#0369a1;font-weight:600;">🏢 <?= Security::e($u['customer_code']) ?> — <?= Security::e($u['customer_name']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$u['is_active'] === 1): ?>
                                    <span class="badge badge-green">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-red">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)Auth::user()['id']): ?>
                                    <form method="POST" action="index.php?page=users&action=toggle" style="display:inline;">
                                        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <?= ((int)$u['is_active'] === 1) ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <small style="color:#64748b;">Akun Anda</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleCustomerLink() {
    var role = document.getElementById('userRoleSelect').value;
    document.getElementById('customerLinkBox').style.display = (role === 'customer') ? 'block' : 'none';
}
</script>