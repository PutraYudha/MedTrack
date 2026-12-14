<?php
$title = 'Atur ulang password';
$isAuthPage = true;
?>
<section class="auth-form-panel auth-recovery-form-panel" aria-labelledby="reset-password-title">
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
                <h2 id="reset-password-title">Buat password baru</h2>
                <p class="auth-form-intro">Pilih password yang kuat dan masukkan kembali untuk memastikan keduanya sama.</p>
            </div>

            <?php if (($token ?? '') === ''): ?>
                <div class="auth-recovery-invalid" role="alert">
                    <svg class="icon" aria-hidden="true"><use href="#icon-alert"></use></svg>
                    <div>
                        <h3>Tautan tidak valid</h3>
                        <p>Minta tautan pemulihan baru untuk melanjutkan.</p>
                    </div>
                </div>
                <a class="btn btn-primary auth-submit" href="/forgot-password">
                    <span>Minta Tautan Baru</span>
                    <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg>
                </a>
            <?php else: ?>
                <form method="post" action="/reset-password" class="form-stack login-form" data-loading-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div class="login-field">
                        <label class="form-label" for="password">Password baru</label>
                        <div class="input-with-icon password-field">
                            <svg class="icon input-leading-icon" aria-hidden="true"><use href="#icon-lock"></use></svg>
                            <input class="form-control" id="password" name="password" type="password" minlength="12" maxlength="255" autocomplete="new-password" aria-describedby="password-help" placeholder="Minimal 12 karakter" required>
                            <button class="password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-label="Tampilkan password" aria-pressed="false">
                                <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-eye"></use></svg>
                            </button>
                        </div>
                        <span class="form-text" id="password-help">Gunakan minimal 12 karakter.</span>
                    </div>

                    <div class="login-field">
                        <label class="form-label" for="password_confirmation">Ulangi password baru</label>
                        <div class="input-with-icon password-field">
                            <svg class="icon input-leading-icon" aria-hidden="true"><use href="#icon-lock"></use></svg>
                            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="255" autocomplete="new-password" aria-describedby="password-confirmation-help" placeholder="Masukkan kembali password" required>
                            <button class="password-toggle" type="button" data-password-toggle="password_confirmation" aria-controls="password_confirmation" aria-label="Tampilkan password" aria-pressed="false">
                                <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-eye"></use></svg>
                            </button>
                        </div>
                        <span class="visually-hidden" id="password-confirmation-help">Masukkan password yang sama dengan isian password baru.</span>
                    </div>

                    <button class="btn btn-primary auth-submit" type="submit">
                        <span>Simpan Password Baru</span>
                        <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg>
                    </button>
                </form>
            <?php endif; ?>

            <div class="auth-support-panel auth-recovery-support">
                <p>Ingat password Anda? <a href="/login">Masuk sekarang</a></p>
            </div>
        </div>
    </div>
</section>

<aside class="auth-brand-panel auth-recovery-brand" aria-labelledby="reset-trust-title">
    <div class="auth-brand-top">
        <a class="auth-brand" href="/" aria-label="MedTrack, halaman utama">
            <span class="auth-brand-mark" aria-hidden="true"><svg class="icon"><use href="#icon-medtrack-mark"></use></svg></span>
            <span class="auth-brand-lockup"><span>MedTrack</span><small>Enterprise</small></span>
        </a>
    </div>

    <div class="auth-brand-content">
        <p class="auth-portal-badge"><span class="status-dot" aria-hidden="true"></span>Pengaturan ulang</p>
        <h1 id="reset-trust-title">Atur password baru dengan aman.</h1>
        <p class="auth-aside-intro">Buat password baru untuk melanjutkan akses ke jadwal, riwayat, dan konfirmasi terapi MedTrack.</p>

        <div class="auth-trust-list" aria-label="Panduan keamanan password">
            <article class="auth-trust-item auth-feature-card">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-lock"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Gunakan Password Kuat</h2>
                    <p>Buat password minimal 12 karakter yang tidak digunakan pada akun lain.</p>
                </div>
            </article>
            <article class="auth-trust-item auth-feature-card">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-shield"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Jaga Kerahasiaan</h2>
                    <p>Jangan bagikan password atau tautan pemulihan kepada orang lain.</p>
                </div>
            </article>
            <article class="auth-trust-item auth-feature-card">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-info"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Sesi Lain Akan Berakhir</h2>
                    <p>Setelah password diperbarui, sesi login lain akan diminta masuk kembali.</p>
                </div>
            </article>
        </div>
    </div>

    <p class="auth-disclaimer">MedTrack merupakan sistem pencatatan dan monitoring terapi. Aplikasi ini tidak menggantikan konsultasi, diagnosis, atau arahan tenaga kesehatan.</p>
</aside>
