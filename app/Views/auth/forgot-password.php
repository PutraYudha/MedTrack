<?php $title = 'Pemulihan password'; ?>
<section class="auth-shell login-shell glass-shell">
    <aside class="auth-aside">
        <span class="eyebrow"><span class="status-dot" aria-hidden="true"></span>Pemulihan akun</span>
        <h1>Buat tautan pemulihan baru.</h1>
        <p>Masukkan username atau email akun. Jika akun aktif ditemukan, instruksi akan dikirim ke alamat email yang terdaftar.</p>
        <div class="auth-aside-note"><svg class="icon icon-lg" aria-hidden="true"><use href="#icon-lock"></use></svg><div><strong>Tautan satu kali</strong><span>Tautan berlaku 30 menit dan hanya dapat digunakan sekali.</span></div></div>
    </aside>
    <section class="auth-card glass-clinical" aria-labelledby="reset-request-title">
        <div class="auth-card-heading"><span class="hero-symbol" aria-hidden="true"><svg class="icon icon-lg"><use href="#icon-user"></use></svg></span><div><span class="eyebrow mb-1">Akses MedTrack</span><h2 id="reset-request-title">Minta tautan pemulihan</h2></div></div>
        <p>Respons akan sama untuk akun yang tersedia maupun tidak tersedia.</p>
        <form method="post" action="/forgot-password" class="form-stack">
            <?= csrf_field() ?>
            <div><label class="form-label" for="identity">Username atau email</label><input class="form-control" id="identity" name="identity" type="text" maxlength="150" autocomplete="username" required></div>
            <button class="btn btn-primary" type="submit">Kirim instruksi</button>
        </form>
        <p class="login-help mb-0"><a href="/login">Kembali ke halaman masuk</a></p>
    </section>
</section>
