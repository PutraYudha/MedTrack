<?php
$title = 'Audit Log';
$activityLabels = [
    'login_success' => ['Login berhasil', 'success'],
    'login_failed' => ['Login gagal', 'danger'],
    'logout' => ['Logout', 'neutral'],
    'user_created' => ['Akun dibuat', 'info'],
    'user_updated' => ['Akun diperbarui', 'info'],
    'user_role_changed' => ['Role diperbarui', 'warning'],
    'user_status_changed' => ['Status akun diperbarui', 'warning'],
    'patient_assigned' => ['Akses pasien diberikan', 'success'],
    'patient_unassigned' => ['Akses pasien dicabut', 'warning'],
    'medication_catalog_created' => ['Obat ditambahkan', 'info'],
    'medication_catalog_updated' => ['Katalog diperbarui', 'info'],
];
$activityIcons = ['success' => 'check', 'danger' => 'alert', 'warning' => 'alert', 'info' => 'info', 'neutral' => 'history'];
$entityLabels = ['user' => 'akun', 'medication' => 'obat', 'doctor_patient' => 'penugasan', 'authentication' => 'autentikasi'];
?>
<header class="page-heading admin-page-heading">
    <div><h1>Audit Log</h1><p>Aktivitas penting dicatat tanpa password atau token autentikasi.</p></div>
    <div class="admin-page-actions no-print"><a class="btn btn-outline-primary" href="/admin/audit-logs.csv" data-audit-export><svg class="icon" aria-hidden="true"><use href="#icon-download"></use></svg>Unduh CSV</a><button class="btn btn-outline-secondary" type="button" data-print-page><svg class="icon" aria-hidden="true"><use href="#icon-print"></use></svg>Cetak / Simpan PDF</button></div>
</header>

<section class="content-card admin-audit-card glass-workspace-card" aria-label="Aktivitas audit">
    <?php if ($logs === []): ?>
        <div class="empty-state"><span class="empty-mark" aria-hidden="true"></span><h2>Belum ada aktivitas</h2><p>Catatan aktivitas akan muncul setelah pengguna menggunakan sistem.</p></div>
    <?php else: ?>
        <div class="admin-table-toolbar admin-audit-toolbar" data-audit-filter="audit-table">
            <label class="admin-search-field" for="audit-search"><svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg><span class="visually-hidden">Cari pelaku atau aktivitas</span><input id="audit-search" type="search" data-audit-search placeholder="Cari nama, aktivitas, atau objek" autocomplete="off"></label>
            <label class="admin-date-filter" for="audit-from"><span>Dari</span><input class="form-control" id="audit-from" type="date" data-audit-from></label>
            <label class="admin-date-filter" for="audit-to"><span>Sampai</span><input class="form-control" id="audit-to" type="date" data-audit-to></label>
            <p class="filter-count" data-filter-count aria-live="polite"></p>
        </div>
        <div class="table-wrap admin-audit-table-wrap">
            <table class="table admin-data-table admin-audit-table" id="audit-table">
                <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aktivitas</th><th>Objek</th><th>Alamat IP</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $action = (string) $log['action'];
                        $presentation = $activityLabels[$action] ?? [ucwords(str_replace('_', ' ', $action)), 'info'];
                        $timestamp = (string) $log['created_at'];
                        $entityType = (string) ($log['entity_type'] ?: '—');
                        $entity = $entityLabels[$entityType] ?? strtolower($entityType);
                        ?>
                        <tr data-audit-row data-date="<?= e(substr($timestamp, 0, 10)) ?>">
                            <td class="admin-audit-time"><time datetime="<?= e(str_replace(' ', 'T', $timestamp)) ?>"><strong><?= e(display_date(substr($timestamp, 0, 10))) ?></strong><code><?= e(display_time(substr($timestamp, 11, 8))) ?></code></time></td>
                            <td><div class="person-cell admin-audit-person"><span class="person-avatar" data-avatar-name="<?= e($log['actor_name']) ?>" aria-hidden="true">MT</span><span><?= e($log['actor_name']) ?></span></div></td>
                            <td><span class="activity-badge activity-<?= e($presentation[1]) ?>"><svg class="icon" aria-hidden="true"><use href="#icon-<?= e($activityIcons[$presentation[1]] ?? 'info') ?>"></use></svg><?= e($presentation[0]) ?></span><small class="admin-audit-description"><?= e($log['description']) ?></small></td>
                            <td><span class="object-badge"><code><?= e($entity) ?><?= $log['entity_id'] ? ' #' . e($log['entity_id']) : '' ?></code></span></td>
                            <td><code class="ip-badge"><?= e($log['ip_address'] ?: '—') ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr data-filter-empty hidden><td colspan="5" class="text-center text-secondary py-4">Tidak ada aktivitas yang cocok dengan filter.</td></tr>
                </tbody>
            </table>
        </div>
        <nav class="pagination-bar admin-pagination" aria-label="Halaman audit log">
            <button class="btn btn-sm btn-outline-secondary" type="button" data-audit-prev disabled>Sebelumnya</button>
            <span data-audit-page aria-live="polite"></span>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-audit-next disabled>Berikutnya</button>
        </nav>
        <p class="form-text mt-3 mb-0">Menampilkan maksimal 150 aktivitas terbaru.</p>
    <?php endif; ?>
</section>
