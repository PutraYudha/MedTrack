<?php $title = 'Penugasan Pasien'; ?>
<header class="page-heading">
    <div><span class="eyebrow">Administrasi · Akses</span><h1>Penugasan dokter dan pasien</h1><p>Hubungkan dokter dengan pasien yang boleh mereka kelola.</p></div>
</header>
<div class="split-grid">
    <section class="content-card">
        <h2 class="section-title">Buat penugasan</h2>
        <?php if ($doctors === [] || $patients === []): ?>
            <div class="empty-state"><h2>Akun belum lengkap</h2><p>Buat akun dokter dan pasien yang aktif sebelum menambahkan penugasan.</p><a href="/admin/users/create" class="btn btn-outline-primary">Tambah akun</a></div>
        <?php else: ?>
            <form method="post" action="/admin/assignments" class="form-stack">
                <?= csrf_field() ?>
                <div><label class="form-label" for="doctor_id">Dokter</label><select class="form-select" name="doctor_id" id="doctor_id" required><option value="">Pilih dokter</option><?php foreach ($doctors as $doctor): ?><option value="<?= e($doctor['id']) ?>"><?= e($doctor['full_name']) ?> · <?= e($doctor['doctor_code']) ?></option><?php endforeach; ?></select></div>
                <div><label class="form-label" for="patient_id">Pasien</label><select class="form-select" name="patient_id" id="patient_id" required><option value="">Pilih pasien</option><?php foreach ($patients as $patient): ?><option value="<?= e($patient['id']) ?>"><?= e($patient['full_name']) ?> · <?= e($patient['patient_code']) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn-primary" type="submit">Simpan penugasan</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="content-card">
        <h2 class="section-title">Akses pasien yang tersedia</h2>
        <?php if ($assignments === []): ?><div class="empty-state"><h2>Belum ada penugasan</h2><p>Dokter belum memiliki pasien yang ditugaskan.</p></div><?php else: ?>
            <div class="table-wrap"><table class="table"><thead><tr><th>Dokter</th><th>Pasien</th><th>Ditugaskan</th><th>Oleh</th><th>Akses</th></tr></thead><tbody><?php foreach ($assignments as $assignment): ?><tr><td><strong><?= e($assignment['doctor_name']) ?></strong><div class="small text-secondary"><?= e($assignment['doctor_code']) ?></div></td><td><?= e($assignment['patient_name']) ?><div class="small text-secondary"><?= e($assignment['patient_code']) ?></div></td><td><?= e(display_date($assignment['assigned_at'])) ?></td><td><?= e($assignment['assigned_by_name'] ?: 'Tidak tercatat') ?></td><td><form method="post" action="/admin/assignments/<?= e($assignment['id']) ?>/revoke" class="inline-form" data-confirm="Cabut akses dokter ke pasien ini?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Cabut akses</button></form></td></tr><?php endforeach; ?></tbody></table></div>
        <?php endif; ?>
    </section>
</div>
<div class="note-panel">Admin mengatur relasi akses ini, tetapi tidak melihat atau mengubah isi terapi dan catatan konsumsi pasien.</div>
