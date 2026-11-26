<?php $title = 'Dashboard Admin'; ?>
<header class="page-heading">
    <div><span class="eyebrow">Administrasi</span><h1>Dashboard Admin</h1><p>Kelola akun, penugasan akses pasien, dan aktivitas sistem.</p></div>
    <a class="btn btn-primary" href="/admin/users/create">Tambah akun</a>
</header>
<section class="stat-grid" aria-label="Ringkasan pengguna">
    <?php
    $labels = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'];
    foreach ($counts as $count):
        $label = $labels[$count['role_name']] ?? 'Pengguna';
        $inactiveCount = (int) $count['total'] - (int) $count['active_total'];
    ?>
        <article class="stat-card"><span class="stat-label">Akun <?= e($label) ?></span><strong class="stat-value"><?= e($count['total']) ?></strong><span class="stat-note"><?= e($count['active_total']) ?> aktif · <?= e($inactiveCount) ?> nonaktif</span></article>
    <?php endforeach; ?>
    <article class="stat-card"><span class="stat-label">Kontrol akses</span><strong class="stat-value">RBAC</strong><span class="stat-note">Diperiksa di server</span></article>
</section>
<section class="content-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="section-title mb-0">Aktivitas terbaru</h2><a href="/admin/audit-logs">Lihat semua</a></div>
    <?php if ($recentLogs === []): ?>
        <div class="empty-state"><h2>Belum ada aktivitas</h2><p>Aktivitas penting akan muncul di sini.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Objek</th></tr></thead><tbody>
            <?php foreach ($recentLogs as $log): ?>
                <tr><td><?= e(display_date($log['created_at'])) ?> <?= e(display_time(substr((string) $log['created_at'], 11, 8))) ?></td><td><?= e($log['actor_name']) ?></td><td><?= e($log['action']) ?><div class="small text-secondary"><?= e($log['description']) ?></div></td><td><?= e($log['entity_type'] ?: '—') ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<section class="note-panel">Admin mengelola akun dan akses. Data terapi klinis serta konfirmasi konsumsi tetap berada pada dokter dan pasien.</section>
