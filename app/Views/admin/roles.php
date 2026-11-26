<?php
$title = 'Role dan Akses';
$labels = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'];
$permissions = [
    'admin' => ['Mengelola akun dan status pengguna', 'Mengatur penugasan dokter dan pasien', 'Membaca audit log'],
    'doctor' => ['Melihat pasien yang ditugaskan', 'Mengelola terapi, obat, dan jadwal pasien tersebut', 'Memantau catatan konfirmasi'],
    'patient' => ['Melihat jadwal dan riwayat milik sendiri', 'Mengirim konfirmasi untuk jadwal yang sudah jatuh tempo'],
];
?>
<header class="page-heading">
    <div><span class="eyebrow">Administrasi · Akses</span><h1>Role dan akses</h1><p>Role MedTrack merupakan set tetap yang digunakan backend untuk membatasi akses.</p></div>
    <a class="btn btn-primary" href="/admin/users">Kelola akun</a>
</header>
<section class="role-grid role-grid-cards" aria-label="Daftar role dan kewenangan">
    <?php foreach ($roles as $role): ?>
        <article class="role-card">
            <span class="status-badge status-active">Role aktif</span>
            <h2 class="mt-3"><?= e($labels[$role['role_name']] ?? $role['role_name']) ?></h2>
            <p class="text-secondary mb-0"><?= e($role['description'] ?: 'Tidak ada keterangan.') ?></p>
            <ul><?php foreach ($permissions[$role['role_name']] ?? [] as $permission): ?><li><?= e($permission) ?></li><?php endforeach; ?></ul>
        </article>
    <?php endforeach; ?>
</section>
<p class="note-panel mt-3">Perubahan role dilakukan saat Admin mengelola akun. Pemeriksaan izin tetap dijalankan oleh backend pada setiap request.</p>
