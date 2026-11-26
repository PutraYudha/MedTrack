<?php
$title = 'Dashboard Pasien';
$now = new DateTimeImmutable('now');
$today = $now->format('Y-m-d');
$todaySchedules = array_values(array_filter($schedules, static fn (array $schedule): bool => $schedule['schedule_date'] === $today));
?>
<header class="page-heading"><div><span class="eyebrow">Ruang pasien</span><h1>Halo, <?= e($patient['full_name']) ?></h1><p>Berikut ringkasan jadwal dan catatan terapi milikmu.</p></div><a class="btn btn-outline-primary" href="/patient/schedules">Semua jadwal</a></header>
<section class="stat-grid patient-stat-grid">
    <article class="stat-card"><span class="stat-label">Kepatuhan <?= e($adherence['period_days']) ?> hari</span><strong class="stat-value"><?= $adherence['percentage'] === null ? '—' : e(number_format($adherence['percentage'], 1)) . '%' ?></strong><span class="stat-note"><?= $adherence['percentage'] === null ? 'Belum ada data' : e($adherence['taken_count']) . ' dari ' . e($adherence['due_count']) . ' jadwal jatuh tempo' ?></span></article>
    <article class="stat-card"><span class="stat-label">Jadwal hari ini</span><strong class="stat-value"><?= e($todayScheduleStats['scheduled_count']) ?></strong><span class="stat-note">Sesuai jadwal yang ditetapkan dokter</span></article>
    <article class="stat-card"><span class="stat-label">Dikonfirmasi hari ini</span><strong class="stat-value"><?= e($todayScheduleStats['confirmed_count']) ?></strong><span class="stat-note">Laporan yang sudah tercatat</span></article>
    <article class="stat-card"><span class="stat-label">Jatuh tempo, belum dikonfirmasi</span><strong class="stat-value"><?= e($todayScheduleStats['pending_due_count']) ?></strong><span class="stat-note">Jadwal hari ini yang sudah waktunya</span></article>
    <article class="stat-card"><span class="stat-label">Terapi aktif</span><strong class="stat-value"><?= e($activeTherapyCount) ?></strong><span class="stat-note">Terapi yang tercatat untuk akunmu</span></article>
</section>

<div class="split-grid">
    <section class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="section-title mb-0">Jadwal hari ini</h2><a href="/patient/schedules">Lihat jadwal</a></div>
        <?php if ($todaySchedules === []): ?><div class="empty-state"><h2>Belum ada jadwal hari ini</h2><p>Jika kamu mengharapkan jadwal, hubungi dokter yang menangani terapimu.</p></div><?php else: ?>
            <?php foreach ($todaySchedules as $schedule): ?>
                <?php
                $scheduledAt = new DateTimeImmutable($schedule['schedule_date'] . ' ' . $schedule['schedule_time']);
                $canConfirm = $schedule['log_status'] === null && $scheduledAt <= $now && $schedule['therapy_status'] === 'active';
                ?>
                <article class="schedule-card"><span class="schedule-time"><?= e(display_time($schedule['schedule_time'])) ?></span><div class="schedule-info"><strong><?= e($schedule['medication_name']) ?> · <?= e($schedule['dosage']) ?></strong><span><?= e($schedule['instructions'] ?: 'Lihat instruksi dari dokter.') ?> · <?= e($schedule['therapy_name']) ?></span></div>
                    <?php if ($schedule['log_status'] !== null): ?><span class="status-badge <?= $schedule['log_status'] === 'taken' ? 'status-taken' : 'status-skipped' ?>"><?= $schedule['log_status'] === 'taken' ? 'Dikonfirmasi' : 'Dilewati' ?></span>
                    <?php elseif ($canConfirm): ?><form method="post" action="/patient/schedules/<?= e($schedule['schedule_id']) ?>/confirm" class="schedule-actions schedule-confirmation" data-confirm="Konfirmasi yang tersimpan tidak dapat diubah. Kirim pilihan untuk jadwal ini?"><?= csrf_field() ?><label class="visually-hidden" for="note-<?= e($schedule['schedule_id']) ?>">Catatan konfirmasi (opsional)</label><input class="form-control form-control-sm" id="note-<?= e($schedule['schedule_id']) ?>" name="notes" maxlength="500" placeholder="Catatan (opsional)"><div class="d-flex flex-wrap gap-1"><button class="btn btn-sm btn-primary" type="submit" name="status" value="taken">Sudah diminum</button><button class="btn btn-sm btn-outline-secondary" type="submit" name="status" value="skipped">Dilewati</button></div></form>
                    <?php else: ?><span class="status-badge status-pending">Menunggu waktu</span><?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
    <aside>
        <section class="content-card"><h2 class="section-title">Ringkasan kepatuhan</h2><p class="text-secondary small">Periode <?= e(display_date($adherence['from_date'])) ?> – <?= e(display_date($adherence['to_date'])) ?></p>
            <?php if ($adherence['percentage'] === null): ?><div class="empty-state"><h2>Belum ada data</h2><p>Persentase muncul setelah ada jadwal yang jatuh tempo.</p></div><?php else: ?><div class="adherence-number"><?= e(number_format($adherence['percentage'], 1)) ?>%</div><progress class="medtrack-progress" aria-label="Persentase kepatuhan" value="<?= e($adherence['percentage']) ?>" max="100"><?= e($adherence['percentage']) ?>%</progress><p class="small text-secondary mt-2 mb-0"><?= e($adherence['taken_count']) ?> diminum · <?= e($adherence['skipped_count']) ?> dilewati · <?= e($adherence['pending_count']) ?> belum dikonfirmasi dari <?= e($adherence['due_count']) ?> jadwal jatuh tempo.</p><?php endif; ?>
        </section>
        <section class="content-card"><h2 class="section-title">Catatan terbaru</h2>
            <?php if ($recentLogs === []): ?><p class="text-secondary mb-0">Belum ada konfirmasi konsumsi.</p><?php else: ?><?php foreach (array_slice($recentLogs, 0, 5) as $log): ?><div class="log-row"><div><strong><?= e($log['medication_name']) ?></strong><div><small>Jadwal <?= e(display_date($log['schedule_date'])) ?> · <?= e(display_time($log['schedule_time'])) ?></small></div><div class="small text-secondary">Dikonfirmasi <?= e(display_datetime($log['confirmed_at'])) ?></div></div><span class="status-badge <?= $log['status'] === 'taken' ? 'status-taken' : 'status-skipped' ?>"><?= $log['status'] === 'taken' ? 'Diminum' : 'Dilewati' ?></span></div><?php endforeach; ?><a class="small d-inline-block mt-2" href="/patient/history">Buka riwayat terapi</a><?php endif; ?>
        </section>
    </aside>
</div>
<div class="note-panel">Persentase dihitung dari konfirmasi yang kamu kirim dibanding jadwal yang sudah jatuh tempo. Konfirmasi bukan bukti independen bahwa obat benar-benar telah diminum.</div>
