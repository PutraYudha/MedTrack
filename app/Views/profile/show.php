<?php
$title = 'Profil';
$roleLabels = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'];
$dashboardLinks = ['admin' => '/admin', 'doctor' => '/doctor', 'patient' => '/patient'];
$roleLabel = $roleLabels[$user['role_name']] ?? $user['role_name'];
$isActive = $user['status'] === 'active';
?>
<header class="page-heading admin-page-heading">
    <div><h1>Profil</h1><p>Informasi akun dan akses yang sedang digunakan.</p></div>
    <a class="btn btn-outline-secondary" href="<?= e($dashboardLinks[$user['role_name']] ?? '/') ?>"><svg class="icon" aria-hidden="true"><use href="#icon-arrow-left"></use></svg>Kembali ke Dashboard</a>
</header>

<div class="profile-workspace-grid">
    <section class="content-card profile-identity-card glass-workspace-card" aria-labelledby="profile-identity-title">
        <div class="profile-identity-heading">
            <span class="profile-avatar profile-avatar-large" data-avatar-name="<?= e($user['full_name']) ?>" aria-hidden="true">MT</span>
            <div><span class="admin-section-kicker">Akun MedTrack</span><h2 id="profile-identity-title"><?= e($user['full_name']) ?></h2><span class="status-badge <?= $isActive ? 'status-active' : 'status-inactive' ?>"><?= $isActive ? 'Aktif' : 'Nonaktif' ?></span></div>
        </div>
        <dl class="profile-grid profile-details admin-profile-details">
            <div class="profile-item"><dt>Username</dt><dd><?= e($user['username']) ?></dd></div>
            <div class="profile-item"><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
            <div class="profile-item"><dt>Role</dt><dd><span class="role-badge role-<?= e($user['role_name']) ?>"><svg class="icon" aria-hidden="true"><use href="#icon-<?= e($user['role_name'] === 'doctor' ? 'doctor' : ($user['role_name'] === 'admin' ? 'shield' : 'user')) ?>"></use></svg><?= e($roleLabel) ?></span></dd></div>
            <?php if ($user['doctor_code']): ?><div class="profile-item"><dt>Kode dokter</dt><dd><code class="code-badge"><?= e($user['doctor_code']) ?></code></dd></div><?php endif; ?>
            <?php if ($user['patient_code']): ?><div class="profile-item"><dt>Kode pasien</dt><dd><code class="code-badge"><?= e($user['patient_code']) ?></code></dd></div><?php endif; ?>
            <?php if ($user['role_name'] === 'patient'): ?>
                <div class="profile-item"><dt>Tanggal lahir</dt><dd><?= e(display_date($user['birth_date'])) ?></dd></div>
                <div class="profile-item"><dt>Jenis kelamin</dt><dd><?= e($user['gender'] ?: '—') ?></dd></div>
            <?php endif; ?>
        </dl>
        <p class="form-text mb-0">Hubungi Admin jika informasi akun perlu diperbarui.</p>
    </section>

    <aside class="content-card profile-security-card glass-workspace-card" aria-labelledby="profile-security-title">
        <div class="admin-section-heading"><div><span class="admin-section-kicker">Perlindungan akun</span><h2 class="section-title" id="profile-security-title">Keamanan &amp; Akses Sesi</h2></div><span class="admin-feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-shield"></use></svg></span></div>
        <div class="profile-security-status"><span class="security-status-icon"><svg class="icon" aria-hidden="true"><use href="#icon-check"></use></svg></span><span><strong><?= $isActive ? 'Akun aktif' : 'Akun nonaktif' ?></strong><small><?= $isActive ? 'Sesi ini telah terautentikasi.' : 'Akses akun saat ini dinonaktifkan.' ?></small></span></div>
        <dl class="profile-security-list">
            <div><dt>Kontrol akses</dt><dd>Role <?= e($roleLabel) ?> diperiksa pada setiap permintaan.</dd></div>
            <div><dt>Pengelolaan sesi</dt><dd>Gunakan tombol Keluar di sidebar saat selesai menggunakan MedTrack.</dd></div>
        </dl>
        <a class="btn btn-primary profile-dashboard-link" href="<?= e($dashboardLinks[$user['role_name']] ?? '/') ?>"><svg class="icon" aria-hidden="true"><use href="#icon-dashboard"></use></svg>Kembali ke Dashboard</a>
    </aside>
</div>
