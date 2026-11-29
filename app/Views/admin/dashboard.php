<?php
$title = 'Dashboard Admin';
$roleLabels = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'];
$countsByRole = [];
foreach ($counts as $count) {
    $countsByRole[$count['role_name']] = $count;
}
$metrics = [
    ['role' => 'admin', 'label' => 'Akun Admin', 'icon' => 'shield', 'href' => '/admin/users?role=admin'],
    ['role' => 'doctor', 'label' => 'Akun Dokter', 'icon' => 'doctor', 'href' => '/admin/users?role=doctor'],
    ['role' => 'patient', 'label' => 'Akun Pasien', 'icon' => 'users', 'href' => '/admin/users?role=patient'],
];
$activityLabels = [
    'login_success' => ['Login berhasil', 'success'],
    'login_failed' => ['Login gagal', 'danger'],
    'logout' => ['Logout', 'neutral'],
    'user_created' => ['Akun dibuat', 'info'],
    'user_updated' => ['Akun diperbarui', 'info'],
    'user_role_changed' => ['Role diperbarui', 'info'],
    'user_status_changed' => ['Status akun diperbarui', 'info'],
    'patient_assigned' => ['Akses pasien diberikan', 'success'],
    'patient_unassigned' => ['Akses pasien dicabut', 'warning'],
    'medication_catalog_created' => ['Obat ditambahkan', 'info'],
    'medication_catalog_updated' => ['Katalog diperbarui', 'info'],
];
$activityIcons = ['success' => 'check', 'danger' => 'alert', 'warning' => 'alert', 'info' => 'info', 'neutral' => 'history'];
?>
<div class="dashboard-view dashboard-admin">
    <header class="page-heading admin-page-heading">
        <div>
            <h1>Dashboard Admin</h1>
            <p>Kelola akun, akses pengguna, dan aktivitas sistem dari satu tempat.</p>
        </div>
        <a class="btn btn-primary" href="/admin/users/create"><svg class="icon" aria-hidden="true"><use href="#icon-plus"></use></svg>Tambah Akun</a>
    </header>

    <section class="stat-grid admin-kpi-grid" aria-label="Ringkasan akun dan akses">
        <?php foreach ($metrics as $metric): ?>
            <?php
            $count = $countsByRole[$metric['role']] ?? ['total' => 0, 'active_total' => 0];
            $total = (int) $count['total'];
            $active = (int) $count['active_total'];
            ?>
            <article class="stat-card admin-kpi-card glass-workspace-card motion-reveal">
                <span class="stat-icon" aria-hidden="true"><svg class="icon"><use href="#icon-<?= e($metric['icon']) ?>"></use></svg></span>
                <span class="stat-label"><?= e($metric['label']) ?></span>
                <strong class="stat-value" data-count-target="<?= e($total) ?>"><?= e($total) ?></strong>
                <span class="status-badge status-active admin-kpi-status"><?= e($active) ?> aktif</span>
                <a class="admin-kpi-link" href="<?= e($metric['href']) ?>">Kelola <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
            </article>
        <?php endforeach; ?>
        <article class="stat-card admin-kpi-card glass-workspace-card motion-reveal">
            <span class="stat-icon" aria-hidden="true"><svg class="icon"><use href="#icon-shield"></use></svg></span>
            <span class="stat-label">Kontrol Akses</span>
            <strong class="stat-value">RBAC</strong>
            <span class="status-badge status-completed admin-kpi-status">Diterapkan</span>
            <a class="admin-kpi-link" href="/admin/roles">Periksa <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
        </article>
    </section>

    <div class="admin-dashboard-grid">
        <section class="content-card admin-activity-card glass-workspace-card" aria-labelledby="admin-activity-title">
            <div class="admin-section-heading">
                <div><span class="admin-section-kicker">Jejak sistem</span><h2 class="section-title" id="admin-activity-title">Aktivitas Terbaru</h2></div>
                <a class="admin-text-link" href="/admin/audit-logs">Lihat semua log <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
            </div>
            <?php if ($recentLogs === []): ?>
                <div class="empty-state"><span class="empty-mark" aria-hidden="true"></span><h3>Belum ada aktivitas</h3><p>Aktivitas penting akan ditampilkan setelah ada penggunaan sistem.</p></div>
            <?php else: ?>
                <div class="admin-filter-tabs" role="group" aria-label="Filter aktivitas dashboard" data-dashboard-activity-filter>
                    <button type="button" data-activity-filter="all" aria-pressed="true">Semua</button>
                    <button type="button" data-activity-filter="auth" aria-pressed="false">Autentikasi</button>
                    <button type="button" data-activity-filter="data" aria-pressed="false">Data &amp; Terapi</button>
                </div>
                <div class="table-wrap admin-activity-table-wrap">
                    <table class="table admin-activity-table">
                        <thead><tr><th>Pengguna</th><th>Aktivitas</th><th>Waktu</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentLogs as $log): ?>
                                <?php
                                $action = (string) $log['action'];
                                $presentation = $activityLabels[$action] ?? [ucwords(str_replace('_', ' ', $action)), 'info'];
                                $category = str_starts_with($action, 'login_') || $action === 'logout' ? 'auth' : 'data';
                                $entityLabels = ['user' => 'Akun', 'medication' => 'Katalog obat', 'doctor_patient' => 'Penugasan', 'authentication' => 'Autentikasi'];
                                ?>
                                <tr data-dashboard-activity-row data-activity-category="<?= e($category) ?>">
                                    <td><div class="person-cell admin-activity-person"><span class="person-avatar" data-avatar-name="<?= e($log['actor_name']) ?>" aria-hidden="true">MT</span><span><strong><?= e($log['actor_name']) ?></strong><small><?= e($entityLabels[$log['entity_type']] ?? 'MedTrack') ?></small></span></div></td>
                                    <td><span class="activity-badge activity-<?= e($presentation[1]) ?>"><svg class="icon" aria-hidden="true"><use href="#icon-<?= e($activityIcons[$presentation[1]] ?? 'info') ?>"></use></svg><?= e($presentation[0]) ?></span><small class="admin-activity-description"><?= e($log['description']) ?></small></td>
                                    <td class="admin-activity-time"><strong><?= e(display_date($log['created_at'])) ?></strong><time><?= e(display_time(substr((string) $log['created_at'], 11, 8))) ?></time></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr data-dashboard-activity-empty hidden><td colspan="3">Tidak ada aktivitas dalam kategori ini.</td></tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <aside class="content-card admin-quick-card glass-workspace-card" aria-labelledby="admin-quick-title">
            <div class="admin-section-heading"><div><span class="admin-section-kicker">Pintasan</span><h2 class="section-title" id="admin-quick-title">Aksi Cepat</h2></div></div>
            <div class="admin-quick-links">
                <a href="/admin/users/create"><span class="quick-link-icon"><svg class="icon" aria-hidden="true"><use href="#icon-plus"></use></svg></span><span><strong>Tambah Pengguna Baru</strong><small>Buat akun dan atur rolenya</small></span><svg class="icon quick-link-arrow" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
                <a href="/admin/assignments"><span class="quick-link-icon"><svg class="icon" aria-hidden="true"><use href="#icon-assignment"></use></svg></span><span><strong>Tugaskan Dokter &amp; Pasien</strong><small>Atur relasi akses pasien</small></span><svg class="icon quick-link-arrow" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
                <a href="/admin/medications"><span class="quick-link-icon"><svg class="icon" aria-hidden="true"><use href="#icon-pill"></use></svg></span><span><strong>Kelola Katalog Obat</strong><small>Perbarui data master obat</small></span><svg class="icon quick-link-arrow" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
            </div>
            <div class="admin-system-status" aria-label="Status kontrol sistem">
                <p class="admin-section-kicker">Status sistem</p>
                <div><span class="system-status-icon"><svg class="icon" aria-hidden="true"><use href="#icon-shield"></use></svg></span><span><strong>Kontrol akses RBAC</strong><small>Role diperiksa di server</small></span><span class="status-badge status-active">Aktif</span></div>
                <div><span class="system-status-icon"><svg class="icon" aria-hidden="true"><use href="#icon-history"></use></svg></span><span><strong>Audit log</strong><small>Aktivitas penting dicatat</small></span><span class="status-badge status-active">Aktif</span></div>
            </div>
        </aside>
    </div>

    <p class="note-panel admin-boundary-note"><svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg>Admin mengelola akun dan akses. Data terapi klinis serta konfirmasi konsumsi tetap berada pada dokter dan pasien.</p>
</div>
