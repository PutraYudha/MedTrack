<?php $title = 'Data Master Obat'; ?>
<header class="page-heading">
    <div><span class="eyebrow">Administrasi</span><h1>Data master obat</h1><p>Kelola katalog yang digunakan Dokter saat menyusun terapi.</p></div>
</header>

<section class="content-card">
    <h2 class="section-title">Tambah obat ke katalog</h2>
    <form method="post" action="/admin/medications" class="form-stack">
        <?= csrf_field() ?>
        <div class="field-grid">
            <div><label class="form-label" for="new-medication-name">Nama obat</label><input class="form-control" id="new-medication-name" name="medication_name" maxlength="150" required></div>
            <div><label class="form-label" for="new-medication-description">Deskripsi (opsional)</label><textarea class="form-control" id="new-medication-description" name="description" maxlength="1000" rows="2"></textarea></div>
        </div>
        <button class="btn btn-primary align-self-start" type="submit">Tambah ke katalog</button>
    </form>
</section>

<section class="content-card">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div><h2 class="section-title mb-1">Katalog obat</h2><p class="text-secondary mb-0"><?= count($medications) ?> obat</p></div>
    </div>
    <?php if ($medications === []): ?>
        <div class="empty-state"><span class="empty-mark">+</span><h2>Katalog masih kosong</h2><p>Tambahkan obat agar Dokter dapat memilihnya saat menyusun terapi.</p></div>
    <?php else: ?>
        <div>
            <?php foreach ($medications as $medication): ?>
                <article class="medication-block">
                    <form method="post" action="/admin/medications/<?= e($medication['id']) ?>" class="form-stack">
                        <?= csrf_field() ?>
                        <div class="field-grid">
                            <div><label class="form-label" for="medication-name-<?= e($medication['id']) ?>">Nama obat</label><input class="form-control" id="medication-name-<?= e($medication['id']) ?>" name="medication_name" maxlength="150" value="<?= e($medication['medication_name']) ?>" required></div>
                            <div><label class="form-label" for="medication-description-<?= e($medication['id']) ?>">Deskripsi (opsional)</label><textarea class="form-control" id="medication-description-<?= e($medication['id']) ?>" name="description" maxlength="1000" rows="2"><?= e($medication['description']) ?></textarea></div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="small text-secondary">Ditambahkan <?= e(display_date(substr((string) $medication['created_at'], 0, 10))) ?></span>
                            <button class="btn btn-sm btn-outline-primary" type="submit">Simpan perubahan</button>
                        </div>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="note-panel">Skema Stage 3 tidak memiliki status aktif/nonaktif untuk obat. Katalog tidak menyediakan penghapusan agar data terapi dan riwayat tetap terhubung; perbarui informasi yang perlu dikoreksi.</div>
