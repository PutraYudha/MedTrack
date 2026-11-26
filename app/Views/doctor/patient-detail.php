<?php $title = 'Detail Pasien'; ?>
<header class="page-heading"><div><span class="eyebrow">Ruang dokter · Pasien</span><h1><?= e($patient['full_name']) ?></h1><p><?= e($patient['patient_code']) ?> · Akses pasien ini ditugaskan kepada akun dokter kamu.</p></div><a class="btn btn-outline-secondary" href="/doctor/patients">Kembali ke pasien</a></header>
<section class="stat-grid">
    <article class="stat-card"><span class="stat-label">Kepatuhan <?= e($adherence['period_days']) ?> hari</span><strong class="stat-value"><?= $adherence['percentage'] === null ? '—' : e(number_format($adherence['percentage'], 1)) . '%' ?></strong><span class="stat-note"><?= $adherence['percentage'] === null ? 'Belum ada data' : e($adherence['taken_count']) . ' dari ' . e($adherence['due_count']) . ' jadwal jatuh tempo' ?></span></article>
    <article class="stat-card"><span class="stat-label">Jadwal dikonfirmasi</span><strong class="stat-value"><?= e($adherence['taken_count']) ?></strong><span class="stat-note">Laporan konfirmasi pasien</span></article>
    <article class="stat-card"><span class="stat-label">Jadwal dilewati</span><strong class="stat-value"><?= e($adherence['skipped_count']) ?></strong><span class="stat-note">Dalam periode ringkasan</span></article>
    <article class="stat-card"><span class="stat-label">Belum dikonfirmasi</span><strong class="stat-value"><?= e($adherence['pending_count']) ?></strong><span class="stat-note">Jadwal jatuh tempo tanpa laporan</span></article>
    <article class="stat-card"><span class="stat-label">Tanggal lahir</span><strong class="stat-value fs-4"><?= e(display_date($patient['birth_date'])) ?></strong><span class="stat-note"><?= e($patient['gender'] ?: '—') ?></span></article>
</section>
<section class="content-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="section-title mb-0">Riwayat terapi</h2><a class="btn btn-sm btn-primary" href="/doctor/therapies/create?patient_id=<?= e($patient['id']) ?>">Buat terapi</a></div>
    <?php if ($therapies === []): ?><div class="empty-state"><h2>Belum ada terapi</h2><p>Buat terapi dan tambahkan informasi obat serta jadwal.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Terapi</th><th>Periode</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($therapies as $therapy): ?><tr><td><strong><?= e($therapy['therapy_name']) ?></strong><div class="small text-secondary"><?= e($therapy['description']) ?></div></td><td><?= e(display_date($therapy['start_date'])) ?> – <?= e(display_date($therapy['end_date'])) ?></td><td><span class="status-badge status-<?= e($therapy['status']) ?>"><?= e(['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'][$therapy['status']] ?? $therapy['status']) ?></span></td><td><a class="btn btn-sm btn-outline-primary" href="/doctor/therapies/<?= e($therapy['id']) ?>">Kelola</a></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
<section class="content-card">
    <h2 class="section-title">Konfirmasi konsumsi terbaru</h2>
    <?php if ($logs === []): ?><p class="text-secondary mb-0">Belum ada catatan konsumsi.</p><?php else: ?>
        <?php foreach ($logs as $log): ?><div class="log-row"><div><strong><?= e($log['medication_name']) ?></strong><div><small>Jadwal <?= e(display_date($log['schedule_date'])) ?> pukul <?= e(display_time($log['schedule_time'])) ?> · <?= e($log['dosage']) ?></small></div><div class="small text-secondary">Dikonfirmasi <?= e(display_datetime($log['confirmed_at'])) ?></div></div><span class="status-badge <?= $log['status'] === 'taken' ? 'status-taken' : 'status-skipped' ?>"><?= $log['status'] === 'taken' ? 'Dikonfirmasi' : 'Dilewati' ?></span></div><?php endforeach; ?>
    <?php endif; ?>
    <p class="form-text mt-3 mb-0">Konfirmasi merupakan laporan pasien, bukan verifikasi independen bahwa obat telah dikonsumsi.</p>
</section>
