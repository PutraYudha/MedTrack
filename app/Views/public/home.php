<?php
$title = 'Pantau terapi dengan lebih teratur';
$pageVariant = 'public-home';
?>
<div class="landing-home">
    <section class="hero-band" id="beranda" aria-labelledby="landing-title">
        <div class="hero-band-inner">
            <div class="hero-copy">
                <span class="hero-eyebrow"><i aria-hidden="true"></i>Pendamping terapi terintegrasi</span>
                <h1 id="landing-title">Pantau jadwal obat dengan lebih teratur.</h1>
                <p class="hero-lede">MedTrack membantu pasien melihat jadwal konsumsi, mengirim konfirmasi harian, dan meninjau riwayat terapi yang dikelola langsung oleh dokter.</p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="/login">Masuk ke MedTrack <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
                    <a class="btn btn-outline-secondary" href="#cara-kerja">Pelajari Alur Kerja</a>
                </div>
                <ul class="hero-trust-strip" aria-label="Ringkasan akses MedTrack">
                    <li><strong>3 Peran Terpisah</strong><span>Admin, Dokter &amp; Pasien</span></li>
                    <li><strong>Konfirmasi Real-Time</strong><span>Status konsumsi tercatat rapi</span></li>
                    <li><strong>Audit Log Klinis</strong><span>Riwayat aktivitas terlindungi</span></li>
                </ul>
            </div>

            <div class="hero-visual">
                <section class="hero-card glass-panel-elevated" aria-label="Contoh ringkasan jadwal terapi">
                    <header class="hero-card-header">
                        <span class="hero-card-icon" aria-hidden="true"><svg class="icon"><use href="#icon-calendar"></use></svg></span>
                        <div><h2>Ringkasan Jadwal Hari Ini</h2><span>Contoh tampilan</span></div>
                        <span class="demo-chip">Simulasi</span>
                    </header>
                    <div class="hero-adherence-row">
                        <div class="hero-adherence-ring" role="img" aria-label="Contoh tingkat kepatuhan 74 persen">
                            <svg viewBox="0 0 100 100" aria-hidden="true"><circle class="hero-ring-track" cx="50" cy="50" r="43"></circle><circle class="hero-ring-progress" cx="50" cy="50" r="43" stroke-dasharray="200 270"></circle></svg>
                            <span><strong>74%</strong><small>Kepatuhan</small></span>
                        </div>
                        <p>Ringkasan contoh untuk membantu membaca status jadwal.</p>
                    </div>
                    <ol class="hero-schedule-list" aria-label="Contoh jadwal obat">
                        <li><time datetime="08:00">08.00</time><span>Jadwal Pagi</span><span class="status-badge status-taken">Tercatat</span></li>
                        <li><time datetime="20:00">20.00</time><span>Jadwal Malam</span><span class="status-badge status-pending">Terjadwal</span></li>
                    </ol>
                    <p class="hero-card-note"><svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg>Informasi terapi mengikuti arahan dokter.</p>
                </section>
                <span class="hero-visual-orbit hero-visual-orbit-one" aria-hidden="true"></span>
                <span class="hero-visual-orbit hero-visual-orbit-two" aria-hidden="true"></span>
            </div>
        </div>
    </section>

    <section class="section-band feature-band" id="fitur" aria-labelledby="feature-title">
        <div class="section-band-inner">
            <header class="section-heading">
                <span class="section-eyebrow">Fitur utama</span>
                <h2 id="feature-title">Informasi terapi dalam satu tempat</h2>
                <p>Setiap pengguna melihat bagian yang sesuai dengan perannya.</p>
            </header>
            <div class="feature-grid">
                <article class="feature-card glass-card">
                    <span class="feature-icon" aria-hidden="true"><svg class="icon"><use href="#icon-calendar"></use></svg></span>
                    <h3>Jadwal Obat Terstruktur</h3>
                    <p>Lihat waktu konsumsi, dosis, dan instruksi yang dimasukkan dokter.</p>
                </article>
                <article class="feature-card glass-card">
                    <span class="feature-icon" aria-hidden="true"><svg class="icon"><use href="#icon-check"></use></svg></span>
                    <h3>Konfirmasi Pasien Cepat</h3>
                    <p>Catat status jadwal yang sudah jatuh tempo tanpa mengubah dosis.</p>
                </article>
                <article class="feature-card glass-card">
                    <span class="feature-icon" aria-hidden="true"><svg class="icon"><use href="#icon-chart"></use></svg></span>
                    <h3>Monitoring Kepatuhan Dokter</h3>
                    <p>Pantau jadwal dan persentase kepatuhan pasien yang ditugaskan.</p>
                </article>
                <article class="feature-card glass-card">
                    <span class="feature-icon" aria-hidden="true"><svg class="icon"><use href="#icon-shield"></use></svg></span>
                    <h3>Kontrol Akses Berbasis Peran</h3>
                    <p>Admin, dokter, dan pasien memiliki batasan akses yang jelas.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section-band section-band-alt workflow-band" id="cara-kerja" aria-labelledby="workflow-title">
        <div class="section-band-inner">
            <header class="section-heading">
                <span class="section-eyebrow">Cara kerja</span>
                <h2 id="workflow-title">Alur yang mudah diikuti</h2>
                <p>Informasi yang dicatat mengikuti arahan tenaga kesehatan.</p>
            </header>
            <ol class="workflow-grid">
                <li class="workflow-step glass-card">
                    <span class="workflow-number">01</span>
                    <h3>Dokter Mengatur Terapi</h3>
                    <p>Dokter mencatat obat, dosis, instruksi, dan jadwal pasien.</p>
                </li>
                <li class="workflow-step glass-card">
                    <span class="workflow-number">02</span>
                    <h3>Pasien Melihat Jadwal</h3>
                    <p>Pasien memeriksa waktu konsumsi dan instruksi harian.</p>
                </li>
                <li class="workflow-step glass-card">
                    <span class="workflow-number">03</span>
                    <h3>Konfirmasi Tercatat</h3>
                    <p>Catatan konsumsi membantu dokter mengevaluasi kepatuhan.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="section-band role-band" id="peran" aria-labelledby="role-title">
        <div class="section-band-inner">
            <header class="section-heading">
                <span class="section-eyebrow">Akses sesuai peran</span>
                <h2 id="role-title">Tiga peran, alur yang terarah</h2>
            </header>
            <div class="role-grid">
                <article class="role-card glass-card">
                    <span class="role-icon" aria-hidden="true"><svg class="icon"><use href="#icon-shield"></use></svg></span>
                    <h3>Admin</h3>
                    <p>Mengelola akun, hak akses, penugasan pasien, dan audit log.</p>
                    <ul><li>Akun pengguna</li><li>Penugasan akses</li><li>Aktivitas sistem</li></ul>
                </article>
                <article class="role-card glass-card">
                    <span class="role-icon" aria-hidden="true"><svg class="icon"><use href="#icon-doctor"></use></svg></span>
                    <h3>Dokter</h3>
                    <p>Menyusun terapi, menentukan jadwal obat, dan memantau kepatuhan pasien.</p>
                    <ul><li>Terapi dan jadwal</li><li>Pasien yang ditugaskan</li><li>Catatan konfirmasi</li></ul>
                </article>
                <article class="role-card glass-card">
                    <span class="role-icon" aria-hidden="true"><svg class="icon"><use href="#icon-user"></use></svg></span>
                    <h3>Pasien</h3>
                    <p>Melihat jadwal harian, mengonfirmasi konsumsi obat, dan mencatat riwayat.</p>
                    <ul><li>Jadwal terapi</li><li>Konfirmasi konsumsi</li><li>Riwayat pribadi</li></ul>
                </article>
            </div>
        </div>
    </section>

    <section class="cta-band" aria-labelledby="cta-title">
        <div class="cta-band-inner glass-cta-panel">
            <div><span class="section-eyebrow">Mulai dari jadwalmu</span><h2 id="cta-title">Siap memantau jadwal terapi dengan lebih terstruktur?</h2><p>Masuk ke portal MedTrack untuk melihat informasi sesuai peran akunmu.</p></div>
            <a class="btn btn-primary" href="/login">Masuk ke Portal MedTrack <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
            <p class="cta-disclaimer">MedTrack merupakan sistem pencatatan dan monitoring. Aplikasi ini tidak menggantikan konsultasi, diagnosis, atau arahan tenaga kesehatan.</p>
        </div>
    </section>
</div>
