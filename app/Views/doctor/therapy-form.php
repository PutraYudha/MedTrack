<?php $title = 'Buat Terapi'; ?>
<header class="page-heading"><div><span class="eyebrow">Ruang dokter · Terapi</span><h1>Buat terapi</h1><p>Pasien: <?= e($patient['full_name']) ?> · <?= e($patient['patient_code']) ?></p></div><a class="btn btn-outline-secondary" href="/doctor/patients/<?= e($patient['id']) ?>">Kembali</a></header>
<section class="content-card glass-clinical">
    <form method="post" action="/doctor/therapies" class="form-stack">
        <?= csrf_field() ?><input type="hidden" name="patient_id" value="<?= e($patient['id']) ?>">
        <div><label class="form-label" for="therapy_name">Nama terapi</label><input class="form-control" id="therapy_name" name="therapy_name" maxlength="150" required></div>
        <div><label class="form-label" for="description">Keterangan</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="2000"></textarea><div class="form-text">Catat informasi yang ditentukan tenaga klinis. MedTrack tidak membuat diagnosis atau rekomendasi otomatis.</div></div>
        <div class="field-grid"><div><label class="form-label" for="start_date">Tanggal mulai</label><input class="form-control" type="date" id="start_date" name="start_date" required></div><div><label class="form-label" for="end_date">Tanggal selesai (opsional)</label><input class="form-control" type="date" id="end_date" name="end_date"></div></div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Simpan terapi</button><a class="btn btn-outline-secondary" href="/doctor/patients/<?= e($patient['id']) ?>">Batal</a></div>
    </form>
</section>
