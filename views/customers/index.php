<?php
/** @var PDO $pdo */
$defaultPrice = (float)Settings::get($pdo, 'default_price_per_tank', '350000');

$customers = $pdo->query(
    "SELECT c.*, 
            COALESCE((SELECT SUM(total_amount) FROM orders o 
                      WHERE o.customer_id = c.id AND o.payment_status IN ('unpaid', 'partial', 'overdue') 
                      AND o.delivery_status != 'cancelled'), 0) AS active_debt
     FROM customers c 
     ORDER BY c.id DESC"
)->fetchAll();
?>

<div class="grid-2">
    <div class="card">
        <div class="card-title">Tambah Pelanggan Baru (Segmen B2B & B2C)</div>
        <form method="POST" action="index.php?page=customers&action=create">
            <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

            <div class="form-group">
                <label class="form-label">Segmen Pelanggan</label>
                <select name="customer_type" id="custTypeSelect" class="form-control" onchange="toggleB2BFields()">
                    <option value="B2C">B2C / Retail / UMKM (Bayar Tunai / Transfer Langsung)</option>
                    <option value="B2B">B2B / Korporasi / Pabrik / Hotel (Bisa Tempo & Harga Kontrak)</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Nama Perusahaan / Pelanggan *</label>
                <input type="text" name="name" class="form-control" placeholder="Contoh: PT Tirta Sejahtera / Depot Air Berkah" required>
            </div>

            <div class="form-group">
                <label class="form-label">Nama Penanggung Jawab (PIC)</label>
                <input type="text" name="pic_name" class="form-control" placeholder="Contoh: Bapak Hendra">
            </div>

            <div class="form-group">
                <label class="form-label">Nomor WhatsApp Pelanggan * (Untuk kirim Surat Jalan & Invoice)</label>
                <input type="text" name="phone_wa" class="form-control" placeholder="Contoh: 081234567890" required>
            </div>

            <div class="form-group">
                <label class="form-label">Alamat Lengkap Lokasi Bongkar Air *</label>
                <textarea name="address" rows="2" class="form-control" placeholder="Jalan, Desa/Kelurahan, Kecamatan, Patokan lokasi" required></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Link Google Maps Lokasi (Opsional — Memudahkan Sopir)</label>
                <input type="url" name="maps_url" class="form-control" placeholder="https://maps.google.com/...">
            </div>

            <div class="form-group">
                <label class="form-label">Harga Khusus per Tangki 8.000 L (Rp) — Kosongkan jika ikut tarif standar (<?= Helper::rupiah($defaultPrice) ?>)</label>
                <input type="number" name="custom_price_per_tank" class="form-control" placeholder="Contoh: 325000">
            </div>

            <div id="b2bOnlyFields" style="display:none; padding:12px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; margin-bottom:14px;">
                <div style="font-weight:700; font-size:0.85rem; color:#0369a1; margin-bottom:10px;">Pengaturan Kontrak Tempo (Khusus B2B)</div>
                <div class="form-group">
                    <label class="form-label">Jangka Waktu Tempo (Hari)</label>
                    <select name="payment_terms_days" class="form-control">
                        <option value="0">0 Hari (Tunai / Transfer Langsung)</option>
                        <option value="7">Tempo 7 Hari</option>
                        <option value="14" selected>Tempo 14 Hari</option>
                        <option value="30">Tempo 30 Hari</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Plafon Limit Piutang Maksimal (Rp)</label>
                    <input type="number" name="credit_limit" class="form-control" value="5000000" placeholder="Contoh: 10000000">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">➕ Simpan Data Pelanggan</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Daftar Pelanggan Terdaftar (<?= count($customers) ?>)</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode & Pelanggan</th>
                        <th>Segmen & Tarif</th>
                        <th>Piutang Aktif</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr><td colspan="4" style="text-align:center;color:#64748b;">Belum ada data pelanggan. Silakan tambahkan di form sebelah kiri.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($customers as $c): ?>
                        <?php $tarif = ($c['custom_price_per_tank'] !== null) ? (float)$c['custom_price_per_tank'] : $defaultPrice; ?>
                        <tr>
                            <td>
                                <strong><?= Security::e($c['customer_code']) ?> — <?= Security::e($c['name']) ?></strong><br>
                                <small style="color:#64748b;">WA: <?= Security::e($c['phone_wa']) ?> | <?= Security::e($c['address']) ?></small>
                                <?php if (!empty($c['maps_url'])): ?>
                                    <br><a href="<?= Security::e($c['maps_url']) ?>" target="_blank" style="font-size:0.78rem;color:#0284c7;">📍 Buka Google Maps</a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $c['customer_type'] === 'B2B' ? 'badge-blue' : 'badge-green' ?>">
                                    <?= Security::e($c['customer_type']) ?>
                                </span><br>
                                <small><?= Helper::rupiah($tarif) ?> / tangki</small>
                                <?php if ($c['customer_type'] === 'B2B'): ?>
                                    <br><small style="color:#64748b;">TOP: <?= (int)$c['payment_terms_days'] ?> hari</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= Helper::rupiah($c['active_debt']) ?></strong>
                                <?php if ($c['customer_type'] === 'B2B' && (float)$c['credit_limit'] > 0): ?>
                                    <br><small style="color:#64748b;">Limit: <?= Helper::rupiah($c['credit_limit']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="index.php?page=customers&action=toggle">
                                    <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                                    <input type="hidden" name="customer_id" value="<?= (int)$c['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">
                                        <?= ((int)$c['is_active'] === 1) ? 'Nonaktifkan' : 'Aktifkan' ?>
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

<script>
function toggleB2BFields() {
    var sel = document.getElementById('custTypeSelect').value;
    document.getElementById('b2bOnlyFields').style.display = (sel === 'B2B') ? 'block' : 'none';
}
</script>