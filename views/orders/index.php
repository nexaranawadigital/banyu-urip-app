<?php
/** @var PDO $pdo */
$user         = Auth::user();
$role         = $user['role'] ?? '';
$isDriver     = $role === 'driver';
$isCustomer   = $role === 'customer';
$defaultPrice = (float)Settings::get($pdo, 'default_price_per_tank', '350000');

$myCustomer = null;
if ($isCustomer) {
    $stmtMy = $pdo->prepare("SELECT * FROM customers WHERE id = :cid LIMIT 1");
    $stmtMy->execute(['cid' => (int)($user['customer_id'] ?? 0)]);
    $myCustomer = $stmtMy->fetch();
}

$customers = !$isDriver && !$isCustomer
    ? $pdo->query("SELECT * FROM customers WHERE is_active = 1 ORDER BY name ASC")->fetchAll()
    : [];
$trucks  = !$isCustomer ? $pdo->query("SELECT * FROM trucks ORDER BY id ASC")->fetchAll() : [];
$drivers = !$isCustomer ? $pdo->query("SELECT id, full_name FROM users WHERE role = 'driver' AND is_active = 1 ORDER BY full_name ASC")->fetchAll() : [];

if ($isDriver) {
    $stmtOrd = $pdo->prepare(
        "SELECT o.*, c.name AS customer_name, c.customer_type, c.address AS customer_address, c.phone_wa AS customer_wa, c.maps_url,
                t.plate_number, u.full_name AS driver_name
         FROM orders o
         JOIN customers c ON o.customer_id = c.id
         LEFT JOIN trucks t ON o.truck_id = t.id
         LEFT JOIN users u ON o.driver_id = u.id
         WHERE o.driver_id = :did
         ORDER BY FIELD(o.delivery_status, 'on_the_way', 'assigned', 'pending', 'delivered', 'cancelled'), o.scheduled_date ASC, o.id DESC
         LIMIT 50"
    );
    $stmtOrd->execute(['did' => (int)$user['id']]);
    $orders = $stmtOrd->fetchAll();
} elseif ($isCustomer) {
    $stmtOrd = $pdo->prepare(
        "SELECT o.*, c.name AS customer_name, c.customer_type, c.address AS customer_address, c.phone_wa AS customer_wa, c.maps_url,
                t.plate_number, u.full_name AS driver_name, u.phone_wa AS driver_wa
         FROM orders o
         JOIN customers c ON o.customer_id = c.id
         LEFT JOIN trucks t ON o.truck_id = t.id
         LEFT JOIN users u ON o.driver_id = u.id
         WHERE o.customer_id = :cid
         ORDER BY o.id DESC
         LIMIT 50"
    );
    $stmtOrd->execute(['cid' => (int)($user['customer_id'] ?? 0)]);
    $orders = $stmtOrd->fetchAll();
} else {
    $orders = $pdo->query(
        "SELECT o.*, c.name AS customer_name, c.customer_type, c.address AS customer_address, c.phone_wa AS customer_wa, c.maps_url,
                t.plate_number, u.full_name AS driver_name
         FROM orders o
         JOIN customers c ON o.customer_id = c.id
         LEFT JOIN trucks t ON o.truck_id = t.id
         LEFT JOIN users u ON o.driver_id = u.id
         ORDER BY FIELD(o.delivery_status, 'pending', 'on_the_way', 'assigned', 'delivered', 'cancelled'), o.id DESC
         LIMIT 60"
    )->fetchAll();
}
?>

<?php if ($isCustomer && $myCustomer): ?>
    <?php
    $myTarif = ($myCustomer['custom_price_per_tank'] !== null && (float)$myCustomer['custom_price_per_tank'] > 0)
        ? (float)$myCustomer['custom_price_per_tank']
        : $defaultPrice;
    $isB2BWithTempo = ($myCustomer['customer_type'] === 'B2B' && (int)$myCustomer['payment_terms_days'] > 0);
    ?>
    <div class="card">
        <div class="card-title">💧 Pesan Pengiriman Air Bersih Mandiri (<?= Security::e($myCustomer['name']) ?>)</div>
        <div style="background:#f0f9ff;border:1px solid #bae6fd;padding:12px;border-radius:8px;margin-bottom:16px;font-size:0.88rem;">
            <strong>Segmen Akun Anda:</strong> <span class="badge badge-blue"><?= Security::e($myCustomer['customer_type']) ?></span>
            &nbsp;|&nbsp; <strong>Tarif Anda:</strong> <?= Helper::rupiah($myTarif) ?> / Tangki (8.000 Liter)
            <?php if ($isB2BWithTempo): ?>
                &nbsp;|&nbsp; <strong>Fasilitas Tempo:</strong> <?= (int)$myCustomer['payment_terms_days'] ?> Hari (Limit: <?= Helper::rupiah($myCustomer['credit_limit']) ?>)
            <?php endif; ?>
            <br><small style="color:#475569;">Alamat Tujuan Kirim: <?= Security::e($myCustomer['address']) ?></small>
        </div>

        <form method="POST" action="index.php?page=orders&action=create">
            <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Tanggal Pengiriman Diinginkan *</label>
                    <input type="date" name="scheduled_date" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Jumlah Tangki (1 Tangki = 8.000 Liter) *</label>
                    <input type="number" name="tank_count" id="custTankCount" value="1" min="1" max="15" class="form-control" oninput="calcSelfOrderTotal()" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Metode Pembayaran *</label>
                    <select name="payment_method" class="form-control">
                        <option value="transfer">Transfer Bank (Rekening Official)</option>
                        <option value="cash">Tunai saat Air Dibongkar (COD titip Sopir)</option>
                        <?php if ($isB2BWithTempo): ?>
                            <option value="tempo">Pembayaran Bertempo <?= (int)$myCustomer['payment_terms_days'] ?> Hari (Kontrak B2B)</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Estimasi Total Tagihan</label>
                    <input type="text" id="custTotalPreview" class="form-control" value="<?= Helper::rupiah($myTarif) ?>" readonly style="background:#f8fafc;font-weight:700;color:#0284c7;">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan Tambahan untuk Sopir / Jam Bongkar (Opsional)</label>
                <input type="text" name="notes" class="form-control" placeholder="Contoh: Mohon kirim sebelum jam 10 pagi, hubungi pos satpam">
            </div>

            <button type="submit" class="btn btn-primary">🚚 Kirim Pesanan Air Sekarang</button>
        </form>
    </div>

    <script>
    function calcSelfOrderTotal() {
        var qty = parseInt(document.getElementById('custTankCount').value) || 1;
        var price = <?= (int)$myTarif ?>;
        var total = qty * price;
        document.getElementById('custTotalPreview').value = 'Rp ' + total.toLocaleString('id-ID');
    }
    </script>

<?php elseif (!$isDriver): ?>
    <div class="card">
        <div class="card-title">Buat Order Pengiriman Baru & Penerbitan Surat Jalan Digital</div>
        <form method="POST" action="index.php?page=orders&action=create">
            <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

            <div class="grid-2">
                <div>
                    <div class="form-group">
                        <label class="form-label">Pilih Pelanggan (B2B / B2C) *</label>
                        <select name="customer_id" class="form-control" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($customers as $c): ?>
                                <?php $tarif = ($c['custom_price_per_tank'] !== null) ? (float)$c['custom_price_per_tank'] : $defaultPrice; ?>
                                <option value="<?= (int)$c['id'] ?>">
                                    [<?= Security::e($c['customer_type']) ?>] <?= Security::e($c['name']) ?> — <?= Helper::rupiah($tarif) ?>/tangki
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tanggal Jadwal Kirim *</label>
                        <input type="date" name="scheduled_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Jumlah Ritase / Tangki (1 Tangki = 8.000 Liter) *</label>
                        <input type="number" name="tank_count" value="1" min="1" max="20" class="form-control" required>
                    </div>
                </div>

                <div>
                    <div class="form-group">
                        <label class="form-label">Metode Pembayaran *</label>
                        <select name="payment_method" class="form-control">
                            <option value="cash">Tunai saat Bongkar (COD titip Sopir)</option>
                            <option value="transfer">Transfer Bank (Rekening Official)</option>
                            <option value="tempo">Pembayaran Bertempo (Khusus B2B sesuai kontrak TOP)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pilih Armada Truk (Opsional — Bisa dijadwalkan nanti)</label>
                        <select name="truck_id" class="form-control">
                            <option value="0">-- Belum Ditentukan (Pending) --</option>
                            <?php foreach ($trucks as $t): ?>
                                <option value="<?= (int)$t['id'] ?>">
                                    <?= Security::e($t['plate_number']) ?> — <?= Security::e($t['truck_name']) ?> (<?= Security::e($t['status']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pilih Sopir (Kosongkan agar otomatis ikut sopir tetap truk)</label>
                        <select name="driver_id" class="form-control">
                            <option value="0">-- Otomatis Sopir Tetap Truk --</option>
                            <?php foreach ($drivers as $d): ?>
                                <option value="<?= (int)$d['id'] ?>"><?= Security::e($d['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan Pengiriman / Jam Bongkar (Opsional)</label>
                <input type="text" name="notes" class="form-control" placeholder="Contoh: Kirim pagi jam 08.00, hubungi satpam gerbang timur">
            </div>

            <button type="submit" class="btn btn-primary">🚚 Simpan Order & Terbitkan Surat Jalan</button>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-title">
        <?php
        if ($isDriver) {
            echo 'Daftar Tugas Pengiriman Lapangan Saya';
        } elseif ($isCustomer) {
            echo 'Riwayat Pesanan & Pelacakan Status Pengiriman Anda';
        } else {
            echo 'Daftar Order, Pelacakan GPS & Bukti Serah Terima';
        }
        ?>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Order & Surat Jalan</th>
                    <th>Pelanggan & Lokasi</th>
                    <th>Volume & Pembayaran</th>
                    <th>Pelacakan Waktu, GPS & Bukti</th>
                    <th>Aksi & Dokumen</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada data pesanan pengiriman.</td></tr>
                <?php endif; ?>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>
                            <strong><?= Security::e($o['order_number']) ?></strong>
                            <?php if (($o['order_source'] ?? '') === 'customer_portal'): ?>
                                <br><span class="badge badge-blue" style="font-size:0.68rem;">📲 Order Mandiri</span>
                            <?php endif; ?>
                            <br><small style="color:#0284c7;font-weight:600;"><?= Security::e($o['delivery_note_number']) ?></small>
                            <br><small style="color:#64748b;">Jadwal: <?= Helper::tanggalIndo($o['scheduled_date']) ?></small>
                        </td>
                        <td>
                            <strong><?= Security::e($o['customer_name']) ?></strong>
                            <span class="badge <?= $o['customer_type'] === 'B2B' ? 'badge-blue' : 'badge-green' ?>"><?= Security::e($o['customer_type']) ?></span><br>
                            <small style="color:#64748b;"><?= Security::e($o['customer_address']) ?></small>
                            <?php if (!$isCustomer && !empty($o['maps_url'])): ?>
                                <br><a href="<?= Security::e($o['maps_url']) ?>" target="_blank" style="font-size:0.78rem;color:#0284c7;font-weight:600;">📍 Rute Lokasi Pelanggan</a>
                            <?php endif; ?>
                            <?php if (!empty($o['notes'])): ?>
                                <br><small style="color:#b45309;">Catatan: <?= Security::e($o['notes']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= (int)$o['tank_count'] ?> Tangki (<?= number_format((int)$o['volume_liters'], 0, ',', '.') ?> L)</strong><br>
                            <span><?= Helper::rupiah($o['total_amount']) ?></span><br>
                            <small style="color:#64748b;">
                                Metode: <strong><?= strtoupper(Security::e($o['payment_method'])) ?></strong>
                                (<?= $o['payment_status'] === 'paid' ? 'LUNAS' : 'BELUM LUNAS' ?>)
                            </small>
                            <?php if ($o['payment_method'] === 'cash' && $o['delivery_status'] === 'delivered'): ?>
                                <br>
                                <?php
                                $cs = $o['driver_cash_status'] ?? 'none';
                                if ($cs === 'held_by_driver') {
                                    echo '<span class="badge badge-red" style="font-size:0.68rem;">💵 Tunai Dipegang Sopir</span>';
                                } elseif ($cs === 'submitted') {
                                    echo '<span class="badge badge-blue" style="font-size:0.68rem;">⏳ Menunggu Verifikasi Setoran</span>';
                                } elseif ($cs === 'verified') {
                                    echo '<span class="badge badge-green" style="font-size:0.68rem;">✅ Setoran Tunai Diterima Owner</span>';
                                }
                                ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($o['plate_number'])): ?>
                                <strong><?= Security::e($o['plate_number']) ?></strong> (Sopir: <?= Security::e($o['driver_name'] ?? '-') ?>)<br>
                            <?php else: ?>
                                <small style="color:#d97706;font-weight:600;">Menunggu Penjadwalan Truk</small><br>
                            <?php endif; ?>

                            <?php
                            $st = $o['delivery_status'];
                            $stLabel = match ($st) {
                                'pending'    => ['Menunggu Truk', 'badge-red'],
                                'assigned'   => ['Truk Dijadwalkan', 'badge-blue'],
                                'on_the_way' => ['Sedang Dalam Perjalanan', 'badge-blue'],
                                'delivered'  => ['Terkirim / Selesai', 'badge-green'],
                                default      => ['Dibatalkan', 'badge-red'],
                            };
                            ?>
                            <span class="badge <?= $stLabel[1] ?>" style="margin-top:4px;"><?= $stLabel[0] ?></span>

                            <?php if (!empty($o['started_at'])): ?>
                                <div style="font-size:0.75rem;color:#475569;margin-top:4px;">
                                    🚀 Berangkat: <?= Security::e($o['started_at']) ?>
                                    <?php if (!empty($o['start_gps'])): ?>
                                        (<a href="https://maps.google.com/?q=<?= Security::e($o['start_gps']) ?>" target="_blank" style="color:#0284c7;">GPS</a>)
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($o['delivered_at'])): ?>
                                <div style="font-size:0.75rem;color:#16a34a;">
                                    🏁 Bongkar: <?= Security::e($o['delivered_at']) ?>
                                    <?php if (!empty($o['delivered_gps'])): ?>
                                        (<a href="https://maps.google.com/?q=<?= Security::e($o['delivered_gps']) ?>" target="_blank" style="color:#0284c7;">GPS Lokasi</a>)
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($o['recipient_name'])): ?>
                                <div style="font-size:0.75rem;color:#0f172a;font-weight:600;">
                                    ✍️ Penerima: <?= Security::e($o['recipient_name']) ?>
                                </div>
                            <?php endif; ?>

                            <div style="margin-top:4px;display:flex;gap:8px;flex-wrap:wrap;">
                                <?php if (!empty($o['recipient_signature'])): ?>
                                    <a href="<?= Security::e($o['recipient_signature']) ?>" target="_blank" style="font-size:0.75rem;color:#0284c7;font-weight:600;">🖊️ TTD Digital</a>
                                <?php endif; ?>
                                <?php if (!empty($o['delivery_proof_photo'])): ?>
                                    <a href="<?= Security::e($o['delivery_proof_photo']) ?>" target="_blank" style="font-size:0.75rem;color:#16a34a;font-weight:600;">🖼️ Foto Bongkar</a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <a href="index.php?page=delivery_note&id=<?= (int)$o['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-bottom:6px;">
                                📄 Surat Jalan
                            </a>

                            <?php if ($isCustomer): ?>
                                <br><a href="index.php?page=invoice&id=<?= (int)$o['id'] ?>" target="_blank" class="btn btn-primary btn-sm">
                                    🧾 Invoice
                                </a>
                            <?php else: ?>
                                <?php if ($st === 'pending' && !$isDriver): ?>
                                    <form method="POST" action="index.php?page=orders&action=assign" style="margin-top:6px;padding:8px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px;">
                                        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                                        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                        <select name="truck_id" class="form-control" style="font-size:0.78rem;padding:4px;margin-bottom:4px;" required>
                                            <option value="">-- Pilih Truk --</option>
                                            <?php foreach ($trucks as $t): ?>
                                                <option value="<?= (int)$t['id'] ?>"><?= Security::e($t['plate_number']) ?> (<?= Security::e($t['status']) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">🚛 Tugaskan Truk</button>
                                    </form>

                                <?php elseif ($st === 'assigned'): ?>
                                    <form method="POST" action="index.php?page=orders&action=start" onsubmit="return attachGpsAndSubmit(this, 'start_gps')" style="margin-top:4px;">
                                        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                                        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                        <input type="hidden" name="start_gps" value="">
                                        <button type="submit" class="btn btn-primary btn-sm">🚛 Mulai Kirim (+GPS)</button>
                                    </form>

                                <?php elseif ($st === 'on_the_way'): ?>
                                    <?php $cid = (int)$o['id']; ?>
                                    <form method="POST" action="index.php?page=orders&action=complete" enctype="multipart/form-data"
                                          onsubmit="return prepareCompleteDelivery(this, <?= $cid ?>)"
                                          style="margin-top:6px;padding:10px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;min-width:230px;">
                                        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">
                                        <input type="hidden" name="order_id" value="<?= $cid ?>">
                                        <input type="hidden" name="delivered_gps" value="">
                                        <input type="hidden" name="recipient_signature" id="sigInput_<?= $cid ?>" value="">

                                        <label style="display:block;font-size:0.74rem;font-weight:700;margin-bottom:3px;">Nama Penerima di Lokasi *</label>
                                        <input type="text" name="recipient_name" placeholder="Nama lengkap penerima" required
                                               style="width:100%;padding:5px 7px;font-size:0.78rem;border:1px solid #cbd5e1;border-radius:5px;margin-bottom:6px;">

                                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px;">
                                            <label style="font-size:0.74rem;font-weight:700;">Tanda Tangan Penerima *</label>
                                            <button type="button" onclick="clearSigPad(<?= $cid ?>)" style="font-size:0.7rem;color:#dc2626;background:none;border:none;cursor:pointer;text-decoration:underline;">Hapus TTD</button>
                                        </div>
                                        <canvas id="sigPad_<?= $cid ?>" width="220" height="95"
                                                style="background:#fff;border:1px dashed #64748b;border-radius:5px;touch-action:none;display:block;margin-bottom:6px;cursor:crosshair;"></canvas>

                                        <label style="display:block;font-size:0.74rem;font-weight:600;margin-bottom:3px;">Foto Bukti Bongkar (Opsional):</label>
                                        <input type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp" style="font-size:0.72rem;margin-bottom:8px;width:210px;">

                                        <button type="submit" class="btn btn-primary btn-sm" style="width:100%;background:#16a34a;">✅ Selesai Bongkar & Simpan TTD</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
var sigPads = {};

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('canvas[id^="sigPad_"]').forEach(function (canvas) {
        var id = canvas.id.replace('sigPad_', '');
        var ctx = canvas.getContext('2d');
        ctx.lineWidth = 2.2;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#0f172a';

        sigPads[id] = { canvas: canvas, ctx: ctx, drawing: false, hasStroke: false };

        function getPos(e) {
            var rect = canvas.getBoundingClientRect();
            var clientX = e.touches ? e.touches[0].clientX : e.clientX;
            var clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return { x: clientX - rect.left, y: clientY - rect.top };
        }

        function startDraw(e) {
            e.preventDefault();
            sigPads[id].drawing = true;
            var pos = getPos(e);
            ctx.beginPath();
            ctx.moveTo(pos.x, pos.y);
        }

        function moveDraw(e) {
            if (!sigPads[id].drawing) return;
            e.preventDefault();
            var pos = getPos(e);
            ctx.lineTo(pos.x, pos.y);
            ctx.stroke();
            sigPads[id].hasStroke = true;
        }

        function endDraw() {
            sigPads[id].drawing = false;
        }

        canvas.addEventListener('mousedown', startDraw);
        canvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', endDraw);

        canvas.addEventListener('touchstart', startDraw, { passive: false });
        canvas.addEventListener('touchmove', moveDraw, { passive: false });
        canvas.addEventListener('touchend', endDraw);
    });
});

function clearSigPad(id) {
    if (!sigPads[id]) return;
    var p = sigPads[id];
    p.ctx.clearRect(0, 0, p.canvas.width, p.canvas.height);
    p.hasStroke = false;
    document.getElementById('sigInput_' + id).value = '';
}

function attachGpsAndSubmit(form, fieldName) {
    if (form.dataset.gpsReady === '1') return true;
    if (!navigator.geolocation) return true;

    navigator.geolocation.getCurrentPosition(
        function (pos) {
            form.querySelector('input[name="' + fieldName + '"]').value =
                pos.coords.latitude.toFixed(6) + ',' + pos.coords.longitude.toFixed(6);
            form.dataset.gpsReady = '1';
            form.submit();
        },
        function () {
            form.dataset.gpsReady = '1';
            form.submit();
        },
        { enableHighAccuracy: true, timeout: 3500 }
    );
    return false;
}

function prepareCompleteDelivery(form, id) {
    var pad = sigPads[id];
    if (!pad || !pad.hasStroke) {
        alert('Mohon minta penerima membubuhkan tanda tangan pada kotak tanda tangan terlebih dahulu.');
        return false;
    }
    document.getElementById('sigInput_' + id).value = pad.canvas.toDataURL('image/png');
    return attachGpsAndSubmit(form, 'delivered_gps');
}
</script>