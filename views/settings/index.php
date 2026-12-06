<?php
/** @var PDO $pdo */
$grouped = Settings::getAllGrouped($pdo);
$groupTitles = [
    'identity'    => '1. Identitas Brand & Logo Aplikasi',
    'contact'     => '2. Kontak Official & Lokasi Sumber Air',
    'finance'     => '3. Rekening Bank & Catatan Invoice',
    'operational' => '4. Tarif Standar Operasional (8.000 Liter)',
];
?>

<form method="POST" action="index.php?page=settings" enctype="multipart/form-data">
    <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

    <div class="grid-2">
        <?php foreach ($groupTitles as $groupKey => $title): ?>
            <div class="card">
                <div class="card-title"><?= Security::e($title) ?></div>

                <?php foreach ($grouped[$groupKey] as $item): ?>
                    <div class="form-group">
                        <label class="form-label"><?= Security::e($item['setting_label']) ?></label>

                        <?php if ($item['input_type'] === 'textarea'): ?>
                            <textarea name="<?= Security::e($item['setting_key']) ?>" rows="3" class="form-control"><?= Security::e($item['setting_value']) ?></textarea>

                        <?php elseif ($item['input_type'] === 'image'): ?>
                            <?php if (!empty($item['setting_value']) && file_exists(PUBLIC_PATH . '/' . $item['setting_value'])): ?>
                                <div style="margin-bottom:8px;">
                                    <img src="<?= Security::e($item['setting_value']) ?>" alt="Logo Saat Ini" style="max-height:64px;border:1px solid #cbd5e1;border-radius:8px;padding:4px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="<?= Security::e($item['setting_key']) ?>" accept="image/png,image/jpeg,image/webp" class="form-control">
                            <small style="color:#64748b;font-size:0.78rem;">Format JPG, PNG, atau WEBP (Maksimal 2 MB).</small>

                        <?php else: ?>
                            <input
                                type="<?= Security::e($item['input_type']) ?>"
                                name="<?= Security::e($item['setting_key']) ?>"
                                value="<?= Security::e($item['setting_value']) ?>"
                                class="form-control"
                            >
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:0.86rem;color:#64748b;">Semua perubahan akan langsung diterapkan ke seluruh halaman dan dokumen cetak.</span>
        <button type="submit" class="btn btn-primary">💾 Simpan Semua Pengaturan</button>
    </div>
</form>