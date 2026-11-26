<?php $title = 'Dashboard Dokter'; ?>
<header class="page-heading"><div><span class="eyebrow">Ruang dokter</span><h1>Halo, <?= e($doctor['full_name']) ?></h1><p>Ringkasan pasien dan terapi yang berada dalam penugasan kamu.</p></div><a class="btn btn-primary" href="/doctor/patients">Lihat pasien</a></header>
<section class="stat-grid">
    <article class="stat-card"><span class="stat-label">Pasien ditugaskan</span><strong class="stat-value"><?= e(count($patients)) ?></strong><span class="stat-note">Akses diperiksa di server</span></article>
    <article class="stat-card"><span class="stat-label">Terapi aktif</span><strong class="stat-value"><?= e($activeTherapies) ?></strong><span class="stat-note">Pada pasien yang ditugaskan</span></article>
    <article class="stat-card"><span class="stat-label">Jadwal jatuh tempo</span><strong class="stat-value"><?= e($adherence['due_count']) ?></strong><span class="stat-note"><?= e($adherence['pending_count']) ?> belum dikonfirmasi · <?= e($adherence['skipped_count']) ?> dilewati</span></article>
    <article class="stat-card"><span class="stat-label">Ringkasan konfirmasi pasien</span><strong class="stat-value"><?= $adherence['percentage'] === null ? '—' : e(number_format($adherence['percentage'], 1)) . '%' ?></strong><span class="stat-note"><?= e(display_date($adherence['from_date'])) ?>–<?= e(display_date($adherence['to_date'])) ?> · catatan pasien, bukan verifikasi medis.</span></article>
</section>
<section class="content-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="section-title mb-0">Pasien terbaru</h2><a href="/doctor/patients">Semua pasien</a></div>
    <?php if ($patients === []): ?><div class="empty-state"><h2>Belum ada pasien ditugaskan</h2><p>Admin perlu membuat akun pasien dan mengatur penugasan akses.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Pasien</th><th>Kode</th><th>Status akun</th><th></th></tr></thead><tbody><?php foreach (array_slice($patients, 0, 8) as $patient): ?><tr><td><strong><?= e($patient['full_name']) ?></strong><div class="small text-secondary"><?= e($patient['email']) ?></div></td><td><?= e($patient['patient_code']) ?></td><td><span class="status-badge <?= $patient['account_status'] === 'active' ? 'status-active' : 'status-inactive' ?>"><?= $patient['account_status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></td><td><a class="btn btn-sm btn-outline-primary" href="/doctor/patients/<?= e($patient['id']) ?>">Detail</a></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
