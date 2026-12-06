<?php
/** @var PDO $pdo */
$logs = $pdo->query(
    "SELECT s.*, u.full_name, u.username 
     FROM security_logs s 
     LEFT JOIN users u ON s.user_id = u.id 
     ORDER BY s.id DESC 
     LIMIT 100"
)->fetchAll();

$blockedIps = $pdo->query(
    "SELECT ip_address, COUNT(*) AS fail_count, MAX(attempted_at) AS last_attempt 
     FROM login_attempts 
     WHERE attempted_at >= (NOW() - INTERVAL 15 MINUTE) 
     GROUP BY ip_address 
     HAVING fail_count >= 5"
)->fetchAll();
?>

<div class="card">
    <div class="card-title">Status Pertahanan Anti Brute-Force (15 Menit Terakhir)</div>
    <?php if (empty($blockedIps)): ?>
        <p style="font-size:0.9rem;color:#16a34a;font-weight:600;">
            ✅ Sistem Aman: Tidak ada alamat IP yang sedang terkunci akibat percobaan tebak password.
        </p>
    <?php else: ?>
        <div class="alert alert-error">
            Terdapat <?= count($blockedIps) ?> alamat IP yang sedang diblokir otomatis karena gagal login ≥ 5 kali:
        </div>
        <table>
            <thead>
                <tr>
                    <th>Alamat IP Penyerang</th>
                    <th>Jumlah Gagal</th>
                    <th>Percobaan Terakhir</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($blockedIps as $b): ?>
                    <tr>
                        <td><strong><?= Security::e($b['ip_address']) ?></strong></td>
                        <td><span class="badge badge-red"><?= (int)$b['fail_count'] ?>x Gagal</span></td>
                        <td><?= Security::e($b['last_attempt']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-title">100 Aktivitas & Jejak Audit Keamanan Terbaru</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu (WIB)</th>
                    <th>Pengguna</th>
                    <th>Jenis Aksi</th>
                    <th>Keterangan Aktivitas</th>
                    <th>Alamat IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada catatan aktivitas.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <?php
                    $isDanger = str_contains($log['action'], 'BLOCKED') || str_contains($log['action'], 'FAILED');
                    ?>
                    <tr>
                        <td style="white-space:nowrap;font-size:0.82rem;"><?= Security::e($log['created_at']) ?></td>
                        <td>
                            <?php if (!empty($log['username'])): ?>
                                <strong><?= Security::e($log['full_name']) ?></strong><br>
                                <small style="color:#64748b;">@<?= Security::e($log['username']) ?></small>
                            <?php else: ?>
                                <span style="color:#64748b;">Tamu / Tidak Login</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $isDanger ? 'badge-red' : 'badge-blue' ?>">
                                <?= Security::e($log['action']) ?>
                            </span>
                        </td>
                        <td><?= Security::e($log['description']) ?></td>
                        <td style="font-size:0.82rem;"><?= Security::e($log['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>