<?php $title = 'Data Master Obat'; ?>
<header class="page-heading admin-page-heading">
    <div><h1>Data Master Obat</h1><p>Kelola katalog yang digunakan dokter saat menyusun terapi.</p></div>
</header>

<section class="content-card medication-create-card glass-workspace-card" aria-labelledby="medication-create-title">
    <div class="medication-create-heading"><span class="admin-feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-pill"></use></svg></span><div><span class="admin-section-kicker">Katalog terapi</span><h2 class="section-title" id="medication-create-title">Tambah Obat ke Katalog</h2><p>Tambahkan nama obat dan informasi ringkas untuk referensi dokter.</p></div></div>
    <form method="post" action="/admin/medications" class="form-stack admin-medication-create-form">
        <?= csrf_field() ?>
        <div class="field-grid">
            <div><label class="form-label" for="new-medication-name">Nama obat</label><input class="form-control" id="new-medication-name" name="medication_name" maxlength="150" required></div>
            <div><label class="form-label" for="new-medication-description">Deskripsi (opsional)</label><textarea class="form-control" id="new-medication-description" name="description" maxlength="1000" rows="2"></textarea></div>
        </div>
        <button class="btn btn-primary align-self-start" type="submit"><svg class="icon" aria-hidden="true"><use href="#icon-plus"></use></svg>Tambah ke Katalog</button>
    </form>
</section>

<section class="content-card admin-catalog-card glass-workspace-card" aria-labelledby="medication-catalog-title">
    <div class="admin-section-heading medication-catalog-heading">
        <div><span class="admin-section-kicker">Data master</span><h2 class="section-title" id="medication-catalog-title">Katalog Obat</h2></div>
        <label class="admin-search-field admin-catalog-search" for="medication-search"><svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg><span class="visually-hidden">Cari obat</span><input id="medication-search" type="search" data-list-filter="medications-table" data-count-target="#medication-count" placeholder="Cari nama atau deskripsi" autocomplete="off"></label>
    </div>
    <p class="filter-count medication-count" id="medication-count" aria-live="polite"><?= count($medications) ?> obat dalam katalog</p>
    <?php if ($medications === []): ?>
        <div class="empty-state"><span class="empty-mark" aria-hidden="true"></span><h3>Katalog masih kosong</h3><p>Tambahkan obat agar dokter dapat memilihnya saat menyusun terapi.</p></div>
    <?php else: ?>
        <div class="table-wrap admin-catalog-table-wrap">
            <table class="table admin-data-table" id="medications-table">
                <thead><tr><th>Nama Obat</th><th>Deskripsi</th><th>Ditambahkan</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($medications as $medication): ?>
                        <tr data-filter-row>
                            <td><div class="medication-name-cell"><span class="admin-feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-pill"></use></svg></span><strong><?= e($medication['medication_name']) ?></strong></div></td>
                            <td><span class="medication-description"><?= e($medication['description'] ?: 'Tidak ada deskripsi.') ?></span></td>
                            <td><time class="admin-date" datetime="<?= e(substr((string) $medication['created_at'], 0, 10)) ?>"><?= e(display_date(substr((string) $medication['created_at'], 0, 10))) ?></time></td>
                            <td><span class="status-badge status-completed">Tersedia</span></td>
                            <td><button class="btn btn-sm btn-outline-primary" type="button" data-medication-edit data-medication-id="<?= e($medication['id']) ?>" data-medication-url="/admin/medications/<?= e($medication['id']) ?>" data-medication-name="<?= e($medication['medication_name']) ?>" data-medication-description="<?= e($medication['description']) ?>" aria-controls="medication-editor" aria-expanded="false"><svg class="icon" aria-hidden="true"><use href="#icon-edit"></use></svg>Ubah</button></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr data-filter-empty hidden><td colspan="5" class="text-center text-secondary py-4">Tidak ada obat yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
        <section class="medication-inline-editor" id="medication-editor" aria-labelledby="medication-editor-title" hidden>
            <div class="admin-section-heading"><div><span class="admin-section-kicker">Pembaruan katalog</span><h3 id="medication-editor-title">Ubah informasi obat</h3></div><button class="icon-button" type="button" data-close-medication-editor aria-label="Tutup formulir edit"><svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg></button></div>
            <form method="post" action="/admin/medications" class="form-stack" data-medication-edit-form>
                <?= csrf_field() ?>
                <div class="field-grid"><div><label class="form-label" for="edit-medication-name">Nama obat</label><input class="form-control" id="edit-medication-name" name="medication_name" maxlength="150" required></div><div><label class="form-label" for="edit-medication-description">Deskripsi (opsional)</label><textarea class="form-control" id="edit-medication-description" name="description" maxlength="1000" rows="2"></textarea></div></div>
                <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Simpan perubahan</button><button class="btn btn-outline-secondary" type="button" data-close-medication-editor>Batal</button></div>
            </form>
        </section>
    <?php endif; ?>
</section>

<p class="note-panel admin-boundary-note"><svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg>Skema Stage 3 tidak memiliki status aktif/nonaktif untuk obat. Katalog tidak menyediakan penghapusan agar data terapi dan riwayat tetap terhubung.</p>
