<?php
$title = 'Profil';
$roleLabels = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'];
?>
<header class="page-heading"><div><span class="eyebrow">Akun MedTrack</span><h1>Profil</h1><p>Informasi akun yang sedang digunakan.</p></div></header>
<section class="content-card profile-card">
    <div class="profile-card-heading"><span class="profile-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span><div><h2><?= e($user['full_name']) ?></h2><span class="status-badge <?= $user['status'] === 'active' ? 'status-active' : 'status-inactive' ?>"><?= $user['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></div></div>
    <dl class="profile-grid profile-details">
        <div class="profile-item"><dt>Username</dt><dd><?= e($user['username']) ?></dd></div>
        <div class="profile-item"><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
        <div class="profile-item"><dt>Role</dt><dd><?= e($roleLabels[$user['role_name']] ?? $user['role_name']) ?></dd></div>
        <?php if ($user['doctor_code']): ?><div class="profile-item"><dt>Kode dokter</dt><dd><?= e($user['doctor_code']) ?></dd></div><?php endif; ?>
        <?php if ($user['patient_code']): ?><div class="profile-item"><dt>Kode pasien</dt><dd><?= e($user['patient_code']) ?></dd></div><?php endif; ?>
        <?php if ($user['role_name'] === 'patient'): ?>
            <div class="profile-item"><dt>Tanggal lahir</dt><dd><?= e(display_date($user['birth_date'])) ?></dd></div>
            <div class="profile-item"><dt>Jenis kelamin</dt><dd><?= e($user['gender'] ?: '—') ?></dd></div>
        <?php endif; ?>
    </dl>
    <p class="form-text mb-0">Hubungi Admin jika informasi akun perlu diperbarui.</p>
</section>
