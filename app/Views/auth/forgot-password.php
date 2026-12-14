<?php
$title = 'Pemulihan password';
$isAuthPage = true;
?>
<section class="auth-form-panel auth-recovery-form-panel" aria-labelledby="recovery-title">
    <div class="auth-utility-bar">
        <a class="auth-home-link" href="/login">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-arrow-left"></use></svg>
            <span>Kembali ke Halaman Masuk</span>
        </a>
        <button class="theme-toggle auth-theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema warna" aria-pressed="false">
            <svg class="icon theme-icon--moon" aria-hidden="true" focusable="false"><use href="#icon-moon"></use></svg>
            <svg class="icon theme-icon--sun" aria-hidden="true" focusable="false"><use href="#icon-sun"></use></svg>
        </button>
    </div>

    <div class="auth-form-region">
        <div class="auth-form-container auth-glass-box auth-recovery-card">
            <div class="auth-recovery-heading">
                <span class="auth-recovery-mark" aria-hidden="true"><svg class="icon"><use href="#icon-lock"></use></svg></span>
                <h2 id="recovery-title">Minta tautan pemulihan</h2>
                <p class="auth-form-intro">Masukkan username atau email terdaftar untuk menerima tautan reset password.</p>
            </div>

            <form method="post" action="/forgot-password" class="form-stack login-form" data-loading-form>
                <?= csrf_field() ?>
                <div class="login-field">
                    <label class="form-label" for="identity">Username atau email</label>
                    <div class="input-with-icon">
                        <svg class="icon input-leading-icon" aria-hidden="true"><use href="#icon-user"></use></svg>
                        <input class="form-control" id="identity" name="identity" type="text" maxlength="150" autocomplete="username" placeholder="Ketik username atau email..." required>
                    </div>
                </div>

                <button class="btn btn-primary auth-submit" type="submit">
                    <span>Kirim Instruksi Pemulihan</span>
                    <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg>
                </button>
            </form>

            <div class="auth-support-panel auth-recovery-support">
                <p>Ingat password Anda? <a href="/login">Masuk sekarang</a></p>
            </div>
        </div>
    </div>
</section>

<aside class="auth-brand-panel auth-recovery-brand" aria-labelledby="recovery-trust-title">
    <div class="auth-brand-top">
        <a class="auth-brand" href="/" aria-label="MedTrack, halaman utama">
            <span class="auth-brand-mark" aria-hidden="true"><svg class="icon"><use href="#icon-medtrack-mark"></use></svg></span>
            <span class="auth-brand-lockup"><span>MedTrack</span><small>Enterprise</small></span>
        </a>
    </div>

    <div class="auth-brand-content">
        <p class="auth-portal-badge"><span class="status-dot" aria-hidden="true"></span>Pemulihan akun</p>
        <h1 id="recovery-trust-title">Buat tautan pemulihan baru.</h1>
        <p class="auth-aside-intro">Masukkan username atau email akun. Jika akun aktif ditemukan, instruksi pemulihan akan dikirim ke alamat email yang terdaftar.</p>

        <div class="auth-trust-list" aria-label="Informasi keamanan pemulihan akun">
            <article class="auth-trust-item auth-feature-card">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-lock"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Tautan Satu Kali · 30 Menit</h2>
                    <p>Tautan pemulihan berlaku selama 30 menit dan otomatis hangus setelah digunakan.</p>
                </div>
            </article>
            <article class="auth-trust-item auth-feature-card">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-shield"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Privasi Akun Terlindungi</h2>
                    <p>Respons permintaan dibuat sama agar status keberadaan akun tidak terungkap.</p>
                </div>
            </article>
            <article class="auth-trust-item auth-feature-card">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-info"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Bantuan Administrator</h2>
                    <p>Hubungi Admin MedTrack jika email akun sudah tidak dapat diakses.</p>
                </div>
            </article>
        </div>
    </div>

    <p class="auth-disclaimer">MedTrack merupakan sistem pencatatan dan monitoring terapi. Aplikasi ini tidak menggantikan konsultasi, diagnosis, atau arahan tenaga kesehatan.</p>
</aside>
