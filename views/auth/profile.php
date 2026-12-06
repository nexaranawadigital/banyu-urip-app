<div class="card" style="max-width:480px;">
    <div class="card-title">Ganti Password Akun (<?= Security::e(Auth::user()['username'] ?? '') ?>)</div>
    <form method="POST" action="index.php?page=profile">
        <input type="hidden" name="_csrf_token" value="<?= Security::e(Security::generateCsrfToken()) ?>">

        <div class="form-group">
            <label class="form-label">Password Lama</label>
            <input type="password" name="old_password" class="form-control" required>
        </div>
        <div class="form-group">
            <label class="form-label">Password Baru (Minimal 8 karakter)</label>
            <input type="password" name="new_password" class="form-control" minlength="8" required>
        </div>
        <div class="form-group">
            <label class="form-label">Ulangi Password Baru</label>
            <input type="password" name="confirm_password" class="form-control" minlength="8" required>
        </div>

        <button type="submit" class="btn btn-primary">🔐 Perbarui Password</button>
    </form>
</div>