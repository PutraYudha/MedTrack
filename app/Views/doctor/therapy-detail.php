<?php
$title = 'Kelola Terapi';
$scheduleConfig = require MEDTRACK_ROOT . '/config/app.php';
$scheduleTimeLimit = (int) $scheduleConfig['max_daily_schedule_times'];
$canManageMedication = $therapy['status'] === 'active' && ($therapy['end_date'] === null || $therapy['end_date'] >= date('Y-m-d'));
?>
<header class="page-heading"><div><span class="eyebrow">Ruang dokter · Terapi</span><h1><?= e($therapy['therapy_name']) ?></h1><p>Pasien: <a href="/doctor/patients/<?= e($therapy['patient_id']) ?>"><?= e($therapy['patient_name']) ?></a> · <?= e($therapy['patient_code']) ?></p></div><a class="btn btn-outline-secondary" href="/doctor/patients/<?= e($therapy['patient_id']) ?>">Kembali ke pasien</a></header>
<section class="content-card glass-clinical">
    <h2 class="section-title">Informasi terapi</h2>
    <form method="post" action="/doctor/therapies/<?= e($therapy['id']) ?>" class="form-stack">
        <?= csrf_field() ?>
        <div class="field-grid"><div><label class="form-label" for="therapy_name">Nama terapi</label><input class="form-control" id="therapy_name" name="therapy_name" maxlength="150" value="<?= e($therapy['therapy_name']) ?>" required></div><div><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="active" <?= $therapy['status'] === 'active' ? 'selected' : '' ?>>Aktif</option><option value="completed" <?= $therapy['status'] === 'completed' ? 'selected' : '' ?>>Selesai</option><option value="cancelled" <?= $therapy['status'] === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option></select></div><div><label class="form-label" for="start_date">Tanggal mulai</label><input class="form-control" type="date" id="start_date" name="start_date" value="<?= e($therapy['start_date']) ?>" required></div><div><label class="form-label" for="end_date">Tanggal selesai</label><input class="form-control" type="date" id="end_date" name="end_date" value="<?= e($therapy['end_date']) ?>"></div><div class="field-full"><label class="form-label" for="description">Keterangan</label><textarea class="form-control" id="description" name="description" rows="2" maxlength="2000"><?= e($therapy['description']) ?></textarea></div></div>
        <button class="btn btn-outline-primary align-self-start" type="submit">Simpan perubahan terapi</button>
    </form>
</section>

<section class="content-card glass-clinical">
    <h2 class="section-title">Obat dan jadwal</h2>
    <?php if ($medications === []): ?><div class="empty-state"><h2>Belum ada obat pada terapi ini</h2><p>Tambahkan obat beserta dosis dan instruksi.</p></div><?php endif; ?>
    <?php foreach ($medications as $medication): ?>
        <?php
        $scheduleMinimum = max(date('Y-m-d'), $therapy['start_date'], $medication['usage_start_date']);
        $scheduleWeekEnd = date('Y-m-d', strtotime($scheduleMinimum . ' +6 days'));
        $scheduleEndCandidates = [$scheduleWeekEnd];
        if ($therapy['end_date'] !== null) {
            $scheduleEndCandidates[] = $therapy['end_date'];
        }
        if ($medication['usage_end_date'] !== null) {
            $scheduleEndCandidates[] = $medication['usage_end_date'];
        }
        $scheduleDefaultEnd = min($scheduleEndCandidates);
        $canManageMedicationPlan = $canManageMedication
            && ($medication['usage_end_date'] === null || $medication['usage_end_date'] >= date('Y-m-d'))
            && $scheduleDefaultEnd >= $scheduleMinimum;
        ?>
        <article class="medication-block glass-clinical">
            <div class="d-flex flex-wrap justify-content-between gap-2"><div><h3 class="h5 mb-1"><?= e($medication['medication_name']) ?></h3><p class="text-secondary mb-1"><?= e($medication['dosage']) ?></p><p class="small text-secondary mb-2"><?= e($medication['instructions'] ?: $medication['medication_description'] ?: 'Tidak ada instruksi tambahan.') ?></p><p class="small text-secondary mb-3">Pola jadwal: <?= e(display_frequency($medication['frequency'])) ?> · Periode penggunaan: <?= e(display_date($medication['usage_start_date'])) ?> – <?= e(display_date($medication['usage_end_date'])) ?></p></div></div>
            <?php if ($canManageMedicationPlan): ?>
                <form method="post" action="/doctor/therapies/<?= e($therapy['id']) ?>/medications/<?= e($medication['therapy_medication_id']) ?>/schedules" class="schedule-builder glass-clinical">
                    <?= csrf_field() ?>
                    <h4 class="h6">Buat jadwal konsumsi</h4>
                    <div class="field-grid"><div><label class="form-label" for="start-<?= e($medication['therapy_medication_id']) ?>">Tanggal mulai</label><input class="form-control" id="start-<?= e($medication['therapy_medication_id']) ?>" type="date" name="start_date" value="<?= e($scheduleMinimum) ?>" min="<?= e($scheduleMinimum) ?>" <?= $medication['usage_end_date'] ? 'max="' . e(min($therapy['end_date'] ?? $medication['usage_end_date'], $medication['usage_end_date'])) . '"' : ($therapy['end_date'] ? 'max="' . e($therapy['end_date']) . '"' : '') ?> required></div><div><label class="form-label" for="end-<?= e($medication['therapy_medication_id']) ?>">Tanggal akhir</label><input class="form-control" id="end-<?= e($medication['therapy_medication_id']) ?>" type="date" name="end_date" value="<?= e($scheduleDefaultEnd) ?>" min="<?= e($scheduleMinimum) ?>" <?= $medication['usage_end_date'] ? 'max="' . e(min($therapy['end_date'] ?? $medication['usage_end_date'], $medication['usage_end_date'])) . '"' : ($therapy['end_date'] ? 'max="' . e($therapy['end_date']) . '"' : '') ?> required></div></div>
                    <div><label class="form-label" for="frequency-<?= e($medication['therapy_medication_id']) ?>">Frekuensi</label><select class="form-select" id="frequency-<?= e($medication['therapy_medication_id']) ?>" name="frequency"><option value="daily">Setiap hari</option><option value="weekly">Hari tertentu setiap minggu</option></select></div>
                    <fieldset><legend class="form-label">Hari untuk jadwal mingguan</legend><div class="weekdays"><?php foreach ([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'] as $dayValue => $dayLabel): ?><span class="weekday-option"><input class="form-check-input mt-0" type="checkbox" name="weekdays[]" value="<?= e($dayValue) ?>" id="day-<?= e($medication['therapy_medication_id']) ?>-<?= e($dayValue) ?>"><label for="day-<?= e($medication['therapy_medication_id']) ?>-<?= e($dayValue) ?>"><?= e($dayLabel) ?></label></span><?php endforeach; ?></div></fieldset>
                    <div><label class="form-label" for="time-<?= e($medication['therapy_medication_id']) ?>">Waktu konsumsi</label><div data-time-list data-max-time-inputs="<?= e($scheduleTimeLimit) ?>"><div class="input-group"><span class="input-group-text">Waktu</span><input class="form-control" id="time-<?= e($medication['therapy_medication_id']) ?>" type="time" name="times[]" required></div></div><button class="btn btn-sm btn-outline-secondary mt-2" type="button" data-add-time>Tambah waktu</button><div class="form-text">Maksimal <?= e($scheduleTimeLimit) ?> waktu untuk satu hari. Jadwal dibuat tanpa menentukan dosis medis.</div></div>
                    <button class="btn btn-sm btn-primary" type="submit">Simpan jadwal</button>
                </form>
            <?php endif; ?>
            <div class="table-wrap mt-3"><table class="table table-sm"><thead><tr><th>Tanggal</th><th>Waktu</th><th>Konfirmasi</th><th>Catatan pasien</th></tr></thead><tbody><?php if ($medication['schedules'] === []): ?><tr><td colspan="4" class="text-secondary">Belum ada jadwal.</td></tr><?php else: ?><?php foreach ($medication['schedules'] as $schedule): ?><tr><td><?= e(display_date($schedule['schedule_date'])) ?></td><td><?= e(display_time($schedule['schedule_time'])) ?></td><td><?php if ($schedule['log_status'] === 'taken'): ?><span class="status-badge status-taken">Dikonfirmasi</span><?php elseif ($schedule['log_status'] === 'skipped'): ?><span class="status-badge status-skipped">Dilewati</span><?php else: ?><span class="status-badge status-pending">Belum dikonfirmasi</span><?php endif; ?></td><td><?= e($schedule['notes'] ?: '—') ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div>
        </article>
        <hr class="my-4">
    <?php endforeach; ?>
    <?php if ($canManageMedication): ?>
        <?php if ($catalogMedications === []): ?>
            <div class="note-panel">Katalog obat belum berisi data. Hubungi Admin untuk menambahkan obat sebelum menyusun terapi.</div>
        <?php else: ?>
            <form method="post" action="/doctor/therapies/<?= e($therapy['id']) ?>/medications" class="form-stack">
                <?= csrf_field() ?>
                <h3 class="h5">Tambahkan obat dari katalog</h3>
                <div class="field-grid">
                    <div class="field-full">
                        <label class="form-label" for="medication_id">Obat</label>
                        <select class="form-select" id="medication_id" name="medication_id" required>
                            <option value="">Pilih obat</option>
                            <?php foreach ($catalogMedications as $catalogMedication): ?>
                                <?php $medicationLabel = $catalogMedication['medication_name'] . ($catalogMedication['description'] ? ' — ' . $catalogMedication['description'] : ''); ?>
                                <option value="<?= e($catalogMedication['id']) ?>"><?= e($medicationLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div><label class="form-label" for="dosage">Dosis sesuai arahan</label><input class="form-control" id="dosage" name="dosage" maxlength="100" required></div>
                    <div><label class="form-label" for="instructions">Instruksi penggunaan</label><input class="form-control" id="instructions" name="instructions" maxlength="2000"></div>
                    <div><label class="form-label" for="medication_frequency">Frekuensi awal</label><select class="form-select" id="medication_frequency" name="frequency" required><option value="daily">Setiap hari</option><option value="weekly">Hari tertentu setiap minggu</option></select></div>
                    <div><label class="form-label" for="medication_start_date">Mulai penggunaan</label><input class="form-control" id="medication_start_date" name="start_date" type="date" value="<?= e(max(date('Y-m-d'), $therapy['start_date'])) ?>" min="<?= e(max(date('Y-m-d'), $therapy['start_date'])) ?>" <?= $therapy['end_date'] ? 'max="' . e($therapy['end_date']) . '"' : '' ?> required></div>
                    <div><label class="form-label" for="medication_end_date">Selesai penggunaan (opsional)</label><input class="form-control" id="medication_end_date" name="end_date" type="date" min="<?= e(max(date('Y-m-d'), $therapy['start_date'])) ?>" <?= $therapy['end_date'] ? 'max="' . e($therapy['end_date']) . '"' : '' ?>></div>
                </div>
                <button class="btn btn-primary align-self-start" type="submit">Tambahkan obat</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
<div class="note-panel">Jadwal hanya menyimpan waktu yang ditentukan dokter. MedTrack tidak memberikan diagnosis atau saran dosis.</div>
