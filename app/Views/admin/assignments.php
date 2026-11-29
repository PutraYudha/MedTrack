<?php $title = 'Penugasan Pasien'; ?>
<header class="page-heading admin-page-heading">
    <div><h1>Penugasan Dokter &amp; Pasien</h1><p>Atur pasien yang dapat dikelola oleh setiap dokter.</p></div>
</header>

<div class="admin-assignment-grid">
    <section class="content-card admin-assignment-form-card glass-workspace-card" aria-labelledby="assignment-form-title">
        <div class="admin-section-heading"><div><span class="admin-section-kicker">Akses perawatan</span><h2 class="section-title" id="assignment-form-title">Buat Penugasan</h2></div><span class="admin-feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-assignment"></use></svg></span></div>
        <?php if ($doctors === [] || $patients === []): ?>
            <div class="empty-state"><span class="empty-mark" aria-hidden="true"></span><h3>Akun belum lengkap</h3><p>Buat akun dokter dan pasien yang aktif sebelum menambahkan penugasan.</p><a href="/admin/users/create" class="btn btn-outline-primary">Tambah akun</a></div>
        <?php else: ?>
            <form method="post" action="/admin/assignments" class="form-stack admin-assignment-form">
                <?= csrf_field() ?>
                <div><label class="form-label" for="doctor_id">Dokter</label><select class="form-select" name="doctor_id" id="doctor_id" required><option value="">Pilih dokter</option><?php foreach ($doctors as $doctor): ?><option value="<?= e($doctor['id']) ?>"><?= e($doctor['full_name']) ?> · <?= e($doctor['doctor_code']) ?></option><?php endforeach; ?></select></div>
                <div><label class="form-label" for="patient_id">Pasien</label><select class="form-select" name="patient_id" id="patient_id" required><option value="">Pilih pasien</option><?php foreach ($patients as $patient): ?><option value="<?= e($patient['id']) ?>"><?= e($patient['full_name']) ?> · <?= e($patient['patient_code']) ?></option><?php endforeach; ?></select></div>
                <div class="assignment-form-note"><svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg><span>Dokter hanya dapat mengelola pasien yang ditugaskan kepadanya.</span></div>
                <button class="btn btn-primary" type="submit"><svg class="icon" aria-hidden="true"><use href="#icon-plus"></use></svg>Simpan Penugasan</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="content-card admin-assignment-table-card glass-workspace-card" aria-labelledby="assignment-table-title">
        <div class="admin-section-heading"><div><span class="admin-section-kicker">Relasi aktif</span><h2 class="section-title" id="assignment-table-title">Akses Pasien yang Tersedia</h2><p>Daftar hubungan akses dokter dan pasien.</p></div><span class="admin-count-chip"><?= e(count($assignments)) ?> penugasan</span></div>
        <?php if ($assignments === []): ?>
            <div class="empty-state"><span class="empty-mark" aria-hidden="true"></span><h3>Belum ada penugasan</h3><p>Dokter belum memiliki pasien yang ditugaskan.</p></div>
        <?php else: ?>
            <div class="table-wrap admin-assignment-table-wrap">
                <table class="table admin-data-table admin-assignment-table"><thead><tr><th>Dokter</th><th>Pasien</th><th>Ditugaskan</th><th>Oleh</th><th>Akses</th></tr></thead><tbody>
                    <?php foreach ($assignments as $assignment): ?>
                        <tr>
                            <td><div class="admin-assignment-person"><strong><?= e($assignment['doctor_name']) ?></strong><code class="code-badge"><?= e($assignment['doctor_code']) ?></code></div></td>
                            <td><div class="admin-assignment-person"><strong><?= e($assignment['patient_name']) ?></strong><code class="code-badge"><?= e($assignment['patient_code']) ?></code></div></td>
                            <td><time class="admin-date" datetime="<?= e(substr((string) $assignment['assigned_at'], 0, 10)) ?>"><?= e(display_date($assignment['assigned_at'])) ?></time></td>
                            <td><?= e($assignment['assigned_by_name'] ?: 'Tidak tercatat') ?></td>
                            <td><form method="post" action="/admin/assignments/<?= e($assignment['id']) ?>/revoke" class="inline-form" data-confirm="Cabut akses dokter <?= e($assignment['doctor_name']) ?> ke pasien <?= e($assignment['patient_name']) ?>?"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit"><svg class="icon" aria-hidden="true"><use href="#icon-ban"></use></svg>Cabut akses</button></form></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endif; ?>
    </section>
</div>

<p class="note-panel admin-boundary-note"><svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg>Admin mengatur relasi akses. Isi terapi dan catatan konsumsi pasien tetap dikelola dokter dan pasien.</p>
