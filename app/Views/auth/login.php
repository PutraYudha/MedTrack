<?php
$title = 'Masuk';
$isAuthPage = true;
?>
<aside class="auth-brand-panel" aria-labelledby="login-trust-title">
    <div class="auth-brand-top">
        <a class="auth-brand" href="/" aria-label="MedTrack, halaman utama">
            <span class="auth-brand-mark" aria-hidden="true"><svg class="icon"><use href="#icon-medtrack-mark"></use></svg></span>
            <span>MedTrack</span>
        </a>
    </div>

    <div class="auth-brand-content">
        <p class="auth-portal-badge"><span class="status-dot" aria-hidden="true"></span>Portal terapi terintegrasi</p>
        <h1 id="login-trust-title">Masuk untuk mengelola jadwal terapi.</h1>
        <p class="auth-aside-intro">Kelola jadwal, riwayat, dan konfirmasi terapi dalam satu platform aman.</p>

        <div class="auth-trust-list" aria-label="Keamanan dan akses MedTrack">
            <article class="auth-trust-item">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-users"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Kontrol Akses Berbasis Peran</h2>
                    <p>Akses terpisah dan terukur untuk Admin, Dokter, dan Pasien.</p>
                </div>
            </article>
            <article class="auth-trust-item">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-lock"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Sesi Terlindungi</h2>
                    <p>Lindungi kredensial dan jangan bagikan kode sesi kepada pihak lain.</p>
                </div>
            </article>
            <article class="auth-trust-item">
                <span class="auth-trust-icon" aria-hidden="true"><svg class="icon"><use href="#icon-history"></use></svg></span>
                <div class="auth-trust-copy">
                    <h2>Pencatatan Audit Log Klinis</h2>
                    <p>Aktivitas autentikasi dan perubahan terapi tercatat secara sistematis.</p>
                </div>
            </article>
        </div>
    </div>

    <p class="auth-disclaimer">MedTrack merupakan sistem pencatatan dan monitoring terapi, bukan pengganti konsultasi medis dokter.</p>
</aside>

<section class="auth-form-panel" aria-labelledby="login-title">
    <div class="auth-utility-bar">
        <a class="auth-home-link" href="/">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-arrow-left"></use></svg>
            <span>Kembali ke Beranda</span>
        </a>
        <button class="theme-toggle auth-theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema warna" aria-pressed="false">
            <svg class="icon theme-icon--moon" aria-hidden="true" focusable="false"><use href="#icon-moon"></use></svg>
            <svg class="icon theme-icon--sun" aria-hidden="true" focusable="false"><use href="#icon-sun"></use></svg>
        </button>
    </div>

    <div class="auth-form-region">
        <div class="auth-form-container auth-glass-box">
            <div class="auth-form-heading">
                <span class="auth-form-mark" aria-hidden="true"><svg class="icon"><use href="#icon-shield"></use></svg></span>
                <p class="auth-form-eyebrow">Akses MedTrack</p>
                <h2 id="login-title">Masuk ke akun</h2>
                <p class="auth-form-intro">Masukkan username atau email dan password untuk melanjutkan.</p>
            </div>

            <div class="auth-role-section" aria-label="Peran yang menggunakan MedTrack">
                <div class="auth-role-chips">
                    <span class="auth-role-chip"><svg class="icon" aria-hidden="true"><use href="#icon-shield"></use></svg>Admin</span>
                    <span class="auth-role-chip"><svg class="icon" aria-hidden="true"><use href="#icon-doctor"></use></svg>Dokter</span>
                    <span class="auth-role-chip"><svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg>Pasien</span>
                </div>
                <p>Sistem akan mengarahkan Anda sesuai peran akun.</p>
            </div>

            <?php if (($loggedOut ?? false) === true): ?>
                <div class="alert alert-success login-alert" role="status">
                    <svg class="icon" aria-hidden="true"><use href="#icon-check"></use></svg>
                    <span>Anda telah keluar dari MedTrack.</span>
                </div>
            <?php endif; ?>

            <form method="post" action="/login" class="form-stack login-form" data-loading-form>
                <?= csrf_field() ?>
                <div class="login-field">
                    <label class="form-label" for="identity">Username atau email</label>
                    <div class="input-with-icon">
                        <svg class="icon input-leading-icon" aria-hidden="true"><use href="#icon-user"></use></svg>
                        <input class="form-control" id="identity" name="identity" type="text" maxlength="150" autocomplete="username" required>
                    </div>
                </div>

                <div class="login-field">
                    <div class="password-label-row">
                        <label class="form-label" for="password">Password</label>
                        <button class="auth-help-trigger" type="button" data-toggle-help="forgot-password-panel" aria-controls="forgot-password-panel" aria-expanded="false">Lupa password?</button>
                    </div>
                    <div class="input-with-icon password-field">
                        <svg class="icon input-leading-icon" aria-hidden="true"><use href="#icon-lock"></use></svg>
                        <input class="form-control" id="password" name="password" type="password" maxlength="255" autocomplete="current-password" required aria-describedby="password-help">
                        <button class="password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-label="Tampilkan password" aria-pressed="false">
                            <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-eye"></use></svg>
                        </button>
                    </div>
                    <span class="visually-hidden" id="password-help">Gunakan tombol ikon mata untuk menampilkan atau menyembunyikan password.</span>
                </div>

                <div class="auth-help-panel" id="forgot-password-panel" data-help-panel hidden>
                    <button class="auth-help-close" type="button" data-close-help aria-label="Tutup panduan lupa password"><svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg></button>
                    <h3>Reset password</h3>
                    <p>Gunakan halaman pemulihan untuk meminta tautan reset. Jika email akun tidak dapat diakses, hubungi Admin fasilitas kesehatan.</p>
                    <a class="auth-help-link" href="/forgot-password">Buka pemulihan password <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
                </div>

                <button class="btn btn-primary auth-submit" type="submit">
                    <span>Masuk ke Portal</span>
                    <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg>
                </button>
            </form>

            <div class="auth-support-panel">
                <div class="auth-support-heading">
                    <svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg>
                    <p>Belum memiliki akun? <strong>Hubungi Admin MedTrack.</strong></p>
                </div>
                <button class="auth-help-trigger auth-access-trigger" type="button" data-toggle-help="access-guide-panel" aria-controls="access-guide-panel" aria-expanded="false">Lihat panduan akses</button>
                <div class="auth-help-panel" id="access-guide-panel" data-help-panel hidden>
                    <button class="auth-help-close" type="button" data-close-help aria-label="Tutup panduan akses"><svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg></button>
                    <h3>Memulai akses MedTrack</h3>
                    <p>Minta Admin fasilitas kesehatan membuat akun atau memeriksa status akun Anda. Dokter dapat membantu menerangkan alur terapi; kredensial dikelola oleh Admin.</p>
                </div>
            </div>
        </div>
    </div>
</section>
