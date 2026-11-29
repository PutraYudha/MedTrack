<?php
$title = 'Role dan Akses';
$labels = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'];
$icons = ['admin' => 'shield', 'doctor' => 'doctor', 'patient' => 'user'];
$permissions = [
    'admin' => ['Mengelola akun dan status pengguna', 'Mengatur penugasan dokter dan pasien', 'Membaca audit log'],
    'doctor' => ['Melihat pasien yang ditugaskan', 'Mengelola terapi, obat, dan jadwal pasien tersebut', 'Memantau catatan konfirmasi'],
    'patient' => ['Melihat jadwal dan riwayat milik sendiri', 'Mengirim konfirmasi untuk jadwal yang sudah jatuh tempo'],
];
?>
<header class="page-heading admin-page-heading">
    <div><h1>Role dan Akses</h1><p>Role MedTrack membatasi akses terhadap fitur dan data sesuai tanggung jawab akun.</p></div>
    <a class="btn btn-primary" href="/admin/users"><svg class="icon" aria-hidden="true"><use href="#icon-users"></use></svg>Kelola Akun</a>
</header>

<section class="admin-role-grid" aria-label="Role dan kewenangan MedTrack">
    <?php foreach ($roles as $role): ?>
        <?php
        $roleName = $role['role_name'];
        $roleLabel = $labels[$roleName] ?? $roleName;
        ?>
        <article class="content-card admin-role-card glass-workspace-card admin-role-<?= e($roleName) ?>">
            <div class="admin-role-card-top"><span class="admin-role-icon"><svg class="icon" aria-hidden="true"><use href="#icon-<?= e($icons[$roleName] ?? 'user') ?>"></use></svg></span><span class="status-badge status-active">Role aktif</span></div>
            <h2><?= e($roleLabel) ?></h2>
            <p><?= e($role['description'] ?: 'Tidak ada keterangan.') ?></p>
            <h3>Kapabilitas</h3>
            <ul class="admin-capability-list"><?php foreach ($permissions[$roleName] ?? [] as $permission): ?><li><svg class="icon" aria-hidden="true"><use href="#icon-check"></use></svg><span><?= e($permission) ?></span></li><?php endforeach; ?></ul>
            <a class="admin-role-link" href="/admin/users?role=<?= e($roleName) ?>">Lihat pengguna <?= e(strtolower($roleLabel)) ?><svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
        </article>
    <?php endforeach; ?>
</section>

<p class="note-panel admin-boundary-note"><svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg>Perubahan role dilakukan saat Admin mengelola akun. Pemeriksaan izin tetap dijalankan backend pada setiap request.</p>
