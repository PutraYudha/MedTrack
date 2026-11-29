<?php
$title = 'Jadwal Obat';
$now = new DateTimeImmutable('now');
?>
<header class="page-heading"><div><span class="eyebrow">Ruang pasien</span><h1>Jadwal konsumsi obat</h1><p>Jadwal ini mengikuti informasi yang dimasukkan dokter.</p></div></header>
<section class="content-card glass-clinical">
    <?php if ($schedules === []): ?><div class="empty-state"><span class="empty-mark" aria-hidden="true"></span><h2>Belum ada jadwal obat</h2><p>Hubungi dokter yang menangani terapimu jika kamu mengharapkan jadwal.</p></div><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal dan waktu</th><th>Obat dan dosis</th><th>Terapi</th><th>Status</th><th>Konfirmasi</th></tr></thead><tbody>
            <?php foreach ($schedules as $schedule): ?>
                <?php $scheduledAt = new DateTimeImmutable($schedule['schedule_date'] . ' ' . $schedule['schedule_time']); $canConfirm = $schedule['log_status'] === null && $scheduledAt <= $now && $schedule['therapy_status'] === 'active'; ?>
                <tr><td><?= e(display_date($schedule['schedule_date'])) ?><div class="small text-secondary"><?= e(display_time($schedule['schedule_time'])) ?></div></td><td><strong><?= e($schedule['medication_name']) ?></strong><div class="small text-secondary"><?= e($schedule['dosage']) ?></div><div class="small text-secondary"><?= e($schedule['instructions']) ?></div></td><td><?= e($schedule['therapy_name']) ?></td><td>
                    <?php if ($schedule['log_status'] !== null): ?><span class="status-badge <?= $schedule['log_status'] === 'taken' ? 'status-taken' : 'status-skipped' ?>"><?= $schedule['log_status'] === 'taken' ? 'Dikonfirmasi' : 'Dilewati' ?></span><div class="small text-secondary mt-1">Dicatat <?= e(display_datetime($schedule['confirmed_at'])) ?></div><?php if ($schedule['notes']): ?><div class="small text-secondary mt-1"><?= e($schedule['notes']) ?></div><?php endif; ?>
                    <?php elseif ($canConfirm): ?><span class="status-badge status-pending">Menunggu konfirmasi</span>
                    <?php else: ?><span class="status-badge status-pending">Belum jatuh tempo</span><?php endif; ?>
                    </td><td><?php if ($canConfirm): ?><form method="post" action="/patient/schedules/<?= e($schedule['schedule_id']) ?>/confirm" class="schedule-confirmation" data-confirm="Konfirmasi yang tersimpan tidak dapat diubah. Kirim pilihan untuk jadwal ini?"><?= csrf_field() ?><label class="visually-hidden" for="note-<?= e($schedule['schedule_id']) ?>">Catatan konfirmasi (opsional)</label><input class="form-control form-control-sm" id="note-<?= e($schedule['schedule_id']) ?>" name="notes" maxlength="500" placeholder="Catatan (opsional)"><div class="d-flex flex-wrap gap-1"><button class="btn btn-sm btn-primary" type="submit" name="status" value="taken">Sudah diminum</button><button class="btn btn-sm btn-outline-secondary" type="submit" name="status" value="skipped">Dilewati</button></div></form><?php else: ?>—<?php endif; ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
        <p class="form-text mt-3 mb-0">Jadwal menampilkan 30 hari terakhir hingga 30 hari mendatang. Konfirmasi yang sudah dikirim tidak dapat diubah.</p>
    <?php endif; ?>
</section>
