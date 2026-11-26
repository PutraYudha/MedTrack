<?php $title = 'Masuk'; ?>
<section class="auth-shell">
    <div class="auth-aside">
        <span class="eyebrow"><span class="status-dot"></span> Selamat datang kembali</span>
        <h1>Masuk untuk melihat jadwal terapimu.</h1>
        <p>Gunakan akun yang diberikan oleh Admin. Menu dan data yang tersedia mengikuti peran akun kamu.</p>
        <div class="auth-aside-note"><strong>Keamanan akun</strong><span>Jangan bagikan password atau kode sesi kepada orang lain.</span></div>
    </div>
    <div class="auth-card">
        <h2>Masuk ke MedTrack</h2>
        <p class="text-secondary">Masukkan username atau email dan password.</p>
        <?php if (($loggedOut ?? false) === true): ?>
            <div class="alert alert-success" role="status">Kamu sudah keluar dari MedTrack.</div>
        <?php endif; ?>
        <form method="post" action="/login" class="form-stack" data-loading-form>
            <?= csrf_field() ?>
            <div>
                <label class="form-label" for="identity">Username atau email</label>
                <input class="form-control form-control-lg" id="identity" name="identity" type="text" maxlength="150" autocomplete="username" required autofocus>
            </div>
            <div>
                <label class="form-label" for="password">Password</label>
                <div class="input-group input-group-lg">
                    <input class="form-control" id="password" name="password" type="password" maxlength="255" autocomplete="current-password" required>
                    <button class="btn btn-outline-secondary" type="button" data-password-toggle="password" aria-label="Tampilkan password">Lihat</button>
                </div>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">Masuk</button>
        </form>
        <p class="small text-secondary mt-4 mb-0">Belum memiliki akun? Hubungi Admin MedTrack.</p>
    </div>
</section>
