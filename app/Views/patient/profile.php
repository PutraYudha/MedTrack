<?php $title = 'Profil Pasien'; ?>
<header class="page-heading"><div><span class="eyebrow">Ruang pasien</span><h1>Profil</h1><p>Informasi akun dan profil yang dikelola melalui Admin.</p></div></header>
<section class="content-card">
    <?php if ($user === null): ?><div class="empty-state"><h2>Profil tidak ditemukan</h2><p>Hubungi Admin untuk memeriksa akunmu.</p></div><?php else: ?>
        <div class="profile-grid">
            <div class="profile-item"><span>Nama lengkap</span><strong><?= e($user['full_name']) ?></strong></div>
            <div class="profile-item"><span>Kode pasien</span><strong><?= e($user['patient_code']) ?></strong></div>
            <div class="profile-item"><span>Username</span><strong><?= e($user['username']) ?></strong></div>
            <div class="profile-item"><span>Email</span><strong><?= e($user['email']) ?></strong></div>
            <div class="profile-item"><span>Tanggal lahir</span><strong><?= e(display_date($user['birth_date'])) ?></strong></div>
            <div class="profile-item"><span>Jenis kelamin</span><strong><?= e($user['gender'] ?: '—') ?></strong></div>
        </div>
    <?php endif; ?>
</section>
