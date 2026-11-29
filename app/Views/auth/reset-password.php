<?php $title = 'Atur ulang password'; ?>
<section class="auth-shell login-shell glass-shell">
    <aside class="auth-aside">
        <span class="eyebrow"><span class="status-dot" aria-hidden="true"></span>Pengaturan ulang</span>
        <h1>Pilih password baru untuk akunmu.</h1>
        <p>Gunakan password minimal 12 karakter. Setelah diperbarui, sesi login lain akan diminta masuk kembali.</p>
    </aside>
    <section class="auth-card glass-clinical" aria-labelledby="reset-password-title">
        <div class="auth-card-heading"><span class="hero-symbol" aria-hidden="true"><svg class="icon icon-lg"><use href="#icon-lock"></use></svg></span><div><span class="eyebrow mb-1">Akses MedTrack</span><h2 id="reset-password-title">Password baru</h2></div></div>
        <?php if (($token ?? '') === ''): ?>
            <div class="empty-state"><h2>Tautan tidak valid</h2><p>Minta tautan pemulihan baru untuk melanjutkan.</p><a class="btn btn-primary" href="/forgot-password">Minta tautan</a></div>
        <?php else: ?>
            <form method="post" action="/reset-password" class="form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div><label class="form-label" for="password">Password baru</label><input class="form-control" id="password" name="password" type="password" minlength="12" maxlength="255" autocomplete="new-password" required><div class="form-text">Minimal 12 karakter.</div></div>
                <div><label class="form-label" for="password_confirmation">Ulangi password baru</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="255" autocomplete="new-password" required></div>
                <button class="btn btn-primary" type="submit">Simpan password baru</button>
            </form>
        <?php endif; ?>
        <p class="login-help mb-0"><a href="/login">Kembali ke halaman masuk</a></p>
    </section>
</section>
