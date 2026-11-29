<?php
$title = 'Dashboard Pasien';
$now = new DateTimeImmutable('now');
$today = $now->format('Y-m-d');
$todaySchedules = array_values(array_filter($schedules, static fn (array $schedule): bool => $schedule['schedule_date'] === $today));
$adherenceTarget = $adherence['percentage'] === null ? '' : number_format((float) $adherence['percentage'], 1, '.', '');
?>
<div class="dashboard-view dashboard-patient">
<header class="page-heading">
    <div><h1>Halo, <?= e($patient['full_name']) ?></h1><p>Jadwal hari ini dan catatan terapimu ada di sini.</p></div>
    <a class="btn btn-outline-primary" href="/patient/schedules">Semua jadwal <svg class="icon icon-sm ms-1" aria-hidden="true" focusable="false"><use href="#icon-arrow-right"></use></svg></a>
</header>

<div class="patient-dashboard">
    <section class="content-card glass-clinical patient-schedule-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div><h2 class="section-title mb-0">Jadwal konsumsi obat</h2></div>
            <a href="/patient/schedules">Buka kalender jadwal</a>
        </div>
        <?php if ($todaySchedules === []): ?>
            <div class="empty-state"><span class="empty-mark" aria-hidden="true"></span><h2>Belum ada jadwal hari ini</h2><p>Jika kamu mengharapkan jadwal, hubungi dokter yang menangani terapimu.</p></div>
        <?php else: ?>
            <?php $priorityDoseSelected = false; ?>
            <?php foreach ($todaySchedules as $schedule): ?>
                <?php
                $scheduledAt = new DateTimeImmutable($schedule['schedule_date'] . ' ' . $schedule['schedule_time']);
                $canConfirm = $schedule['log_status'] === null && $scheduledAt <= $now && $schedule['therapy_status'] === 'active';
                $isPriorityDose = $canConfirm && !$priorityDoseSelected;
                $priorityDoseSelected = $priorityDoseSelected || $isPriorityDose;
                ?>
                <article class="schedule-card glass-clinical<?= $canConfirm ? ' schedule-card-actionable' : '' ?><?= $isPriorityDose ? ' schedule-card-priority' : '' ?>">
                    <span class="schedule-time"><?= e(display_time($schedule['schedule_time'])) ?></span>
                    <div class="schedule-info"><strong><?= e($schedule['medication_name']) ?> · <?= e($schedule['dosage']) ?></strong><span><?= e($schedule['instructions'] ?: 'Lihat instruksi dari dokter.') ?> · <?= e($schedule['therapy_name']) ?></span></div>
                    <?php if ($schedule['log_status'] !== null): ?>
                        <span class="status-badge <?= $schedule['log_status'] === 'taken' ? 'status-taken' : 'status-skipped' ?>"><?= $schedule['log_status'] === 'taken' ? 'Dikonfirmasi' : 'Dilewati' ?></span>
                    <?php elseif ($canConfirm): ?>
                        <form method="post" action="/patient/schedules/<?= e($schedule['schedule_id']) ?>/confirm" class="schedule-actions schedule-confirmation" data-confirm="Konfirmasi yang tersimpan tidak dapat diubah. Kirim pilihan untuk jadwal ini?"><?= csrf_field() ?>
                            <span class="status-badge status-pending align-self-start"><?= $isPriorityDose ? 'Konfirmasi berikutnya' : 'Belum dikonfirmasi' ?></span>
                            <label class="visually-hidden" for="note-<?= e($schedule['schedule_id']) ?>">Catatan konfirmasi (opsional)</label>
                            <input class="form-control form-control-sm" id="note-<?= e($schedule['schedule_id']) ?>" name="notes" maxlength="500" placeholder="Catatan (opsional)">
                            <div class="d-flex flex-wrap gap-1">
                                <button class="btn btn-primary" type="submit" name="status" value="taken"><svg class="icon icon-sm me-1" aria-hidden="true" focusable="false"><use href="#icon-check"></use></svg>Sudah diminum</button>
                                <button class="btn btn-outline-secondary" type="submit" name="status" value="skipped"><svg class="icon icon-sm me-1" aria-hidden="true" focusable="false"><use href="#icon-info"></use></svg>Dilewati</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <span class="status-badge status-pending">Menunggu waktu</span>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="stat-grid patient-stat-grid" aria-label="Ringkasan jadwal dan terapi">
        <article class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon"><use href="#icon-calendar"></use></svg></span><span class="stat-label">Jadwal hari ini</span><strong class="stat-value" data-count-target="<?= e($todayScheduleStats['scheduled_count']) ?>"><?= e($todayScheduleStats['scheduled_count']) ?></strong><span class="stat-note"><?= e($todayScheduleStats['confirmed_count']) ?> dari <?= e($todayScheduleStats['scheduled_count']) ?> jadwal sudah dikonfirmasi</span></article>
        <article class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon"><use href="#icon-clock"></use></svg></span><span class="stat-label">Jatuh tempo, belum dikonfirmasi</span><strong class="stat-value" data-count-target="<?= e($todayScheduleStats['pending_due_count']) ?>"><?= e($todayScheduleStats['pending_due_count']) ?></strong><span class="stat-note">Jadwal hari ini yang sudah waktunya</span></article>
        <article class="stat-card"><span class="stat-icon" aria-hidden="true"><svg class="icon"><use href="#icon-pill"></use></svg></span><span class="stat-label">Terapi aktif</span><strong class="stat-value" data-count-target="<?= e($activeTherapyCount) ?>"><?= e($activeTherapyCount) ?></strong><span class="stat-note">Terapi yang tercatat untuk akunmu</span></article>
    </section>

    <div class="patient-summary-grid">
        <section class="content-card glass-clinical">
            <h2 class="section-title">Ringkasan kepatuhan</h2>
            <p class="text-secondary">Periode <?= e(display_date($adherence['from_date'])) ?> – <?= e(display_date($adherence['to_date'])) ?></p>
            <?php if ($adherence['percentage'] === null): ?>
                <div class="empty-state"><h2>Belum ada data</h2><p>Persentase muncul setelah ada jadwal yang jatuh tempo.</p></div>
            <?php else: ?>
                <div class="adherence-ring" data-adherence-ring="<?= e($adherence['percentage']) ?>" role="img" aria-label="Persentase kepatuhan: <?= e(number_format($adherence['percentage'], 1)) ?>%">
                    <svg viewBox="0 0 100 100" aria-hidden="true" focusable="false"><circle class="adherence-ring-track" cx="50" cy="50" r="43"></circle><circle class="adherence-ring-progress" cx="50" cy="50" r="43"></circle></svg>
                    <span class="adherence-ring-value"><?= e(number_format($adherence['percentage'], 1)) ?>%</span>
                </div>
                <p class="small text-secondary mt-2 mb-0"><?= e($adherence['taken_count']) ?> diminum · <?= e($adherence['skipped_count']) ?> dilewati · <?= e($adherence['pending_count']) ?> belum dikonfirmasi dari <?= e($adherence['due_count']) ?> jadwal jatuh tempo.</p>
            <?php endif; ?>
        </section>
        <section class="content-card glass-clinical">
            <h2 class="section-title">Catatan terbaru</h2>
            <?php if ($recentLogs === []): ?>
                <p class="text-secondary mb-0">Belum ada konfirmasi konsumsi.</p>
            <?php else: ?>
                <?php foreach (array_slice($recentLogs, 0, 5) as $log): ?>
                    <div class="log-row"><div><strong><?= e($log['medication_name']) ?></strong><div><small>Jadwal <?= e(display_date($log['schedule_date'])) ?> · <?= e(display_time($log['schedule_time'])) ?></small></div><div class="small text-secondary">Dikonfirmasi <?= e(display_datetime($log['confirmed_at'])) ?></div></div><span class="status-badge <?= $log['status'] === 'taken' ? 'status-taken' : 'status-skipped' ?>"><?= $log['status'] === 'taken' ? 'Diminum' : 'Dilewati' ?></span></div>
                <?php endforeach; ?>
                <a class="small d-inline-flex align-items-center gap-1 mt-2" href="/patient/history">Buka riwayat terapi <svg class="icon icon-sm" aria-hidden="true" focusable="false"><use href="#icon-arrow-right"></use></svg></a>
            <?php endif; ?>
        </section>
    </div>
</div>
<div class="note-panel mt-3">Persentase dihitung dari konfirmasi yang kamu kirim dibanding jadwal yang sudah jatuh tempo. Konfirmasi bukan bukti independen bahwa obat benar-benar telah diminum.</div>
</div>
