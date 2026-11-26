<?php $title = 'Audit Log'; ?>
<header class="page-heading"><div><span class="eyebrow">Administrasi · Keamanan</span><h1>Audit log</h1><p>Aktivitas penting dicatat tanpa password atau token autentikasi.</p></div></header>
<section class="content-card">
    <?php if ($logs === []): ?><div class="empty-state"><h2>Belum ada aktivitas</h2><p>Catatan aktivitas akan muncul setelah pengguna menggunakan sistem.</p></div><?php else: ?>
        <div class="filter-toolbar" data-audit-filter="audit-table">
            <div><label class="form-label" for="audit-search">Cari pelaku atau aktivitas</label><input class="form-control" id="audit-search" type="search" data-audit-search placeholder="Nama, aktivitas, atau objek"></div>
            <div><label class="form-label" for="audit-from">Dari tanggal</label><input class="form-control" id="audit-from" type="date" data-audit-from></div>
            <div><label class="form-label" for="audit-to">Sampai tanggal</label><input class="form-control" id="audit-to" type="date" data-audit-to></div>
            <p class="filter-count" data-filter-count aria-live="polite"></p>
        </div>
        <div class="table-wrap"><table class="table" id="audit-table"><thead><tr><th>Waktu</th><th>Pelaku</th><th>Aktivitas</th><th>Objek</th><th>Alamat IP</th></tr></thead><tbody>
            <?php foreach ($logs as $log): ?><tr data-audit-row data-date="<?= e(substr((string) $log['created_at'], 0, 10)) ?>"><td><?= e(display_date($log['created_at'])) ?><div class="small text-secondary"><?= e(display_time(substr((string) $log['created_at'], 11, 8))) ?></div></td><td><?= e($log['actor_name']) ?></td><td><strong><?= e($log['action']) ?></strong><div class="small text-secondary"><?= e($log['description']) ?></div></td><td><?= e($log['entity_type'] ?: '—') ?><?= $log['entity_id'] ? ' #' . e($log['entity_id']) : '' ?></td><td><?= e($log['ip_address'] ?: '—') ?></td></tr><?php endforeach; ?>
            <tr data-filter-empty hidden><td colspan="5" class="text-center text-secondary py-4">Tidak ada aktivitas yang cocok dengan filter.</td></tr>
        </tbody></table></div>
        <nav class="pagination-bar" aria-label="Halaman audit log">
            <button class="btn btn-sm btn-outline-secondary" type="button" data-audit-prev disabled>Sebelumnya</button>
            <span data-audit-page aria-live="polite"></span>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-audit-next disabled>Berikutnya</button>
        </nav>
        <p class="form-text mt-3 mb-0">Menampilkan maksimal 150 aktivitas terbaru.</p>
    <?php endif; ?>
</section>
