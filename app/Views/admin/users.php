<?php $title = 'Manajemen Pengguna'; ?>
<header class="page-heading">
    <div><span class="eyebrow">Administrasi</span><h1>Manajemen pengguna</h1><p>Kelola akun dan status akses tanpa mengubah data klinis.</p></div>
    <a class="btn btn-primary" href="/admin/users/create">Tambah akun</a>
</header>
<section class="content-card">
    <?php if ($users === []): ?>
        <div class="empty-state"><span class="empty-mark">+</span><h2>Belum ada akun pengguna</h2><p>Buat akun dokter atau pasien untuk memulai demonstrasi.</p><a class="btn btn-primary" href="/admin/users/create">Tambah akun pertama</a></div>
    <?php else: ?>
        <div class="filter-toolbar" data-table-filter="users-table">
            <div><label class="form-label" for="user-search">Cari pengguna</label><input class="form-control" id="user-search" type="search" data-filter-search placeholder="Nama, username, atau email"></div>
            <div><label class="form-label" for="user-role-filter">Role</label><select class="form-select" id="user-role-filter" data-filter-role><option value="">Semua role</option><option value="admin">Admin</option><option value="doctor">Dokter</option><option value="patient">Pasien</option></select></div>
            <div><label class="form-label" for="user-status-filter">Status</label><select class="form-select" id="user-status-filter" data-filter-status><option value="">Semua status</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></div>
            <p class="filter-count" data-filter-count aria-live="polite"></p>
        </div>
        <div class="table-wrap"><table class="table" id="users-table"><thead><tr><th>Pengguna</th><th>Role</th><th>Kode</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody>
            <?php foreach ($users as $user): ?>
                <?php $roleLabel = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'][$user['role_name']] ?? $user['role_name']; ?>
                <tr data-filter-row data-role="<?= e($user['role_name']) ?>" data-status="<?= e($user['status']) ?>">
                    <td><strong><?= e($user['full_name']) ?></strong><div class="small text-secondary">@<?= e($user['username']) ?> · <?= e($user['email']) ?></div></td>
                    <td><?= e($roleLabel) ?></td>
                    <td><?= e($user['patient_code'] ?: ($user['doctor_code'] ?: '—')) ?></td>
                    <td><span class="status-badge <?= $user['status'] === 'active' ? 'status-active' : 'status-inactive' ?>"><?= $user['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td><?= e(display_date($user['created_at'])) ?></td>
                    <td><div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="/admin/users/<?= e($user['id']) ?>/edit">Ubah</a>
                        <form method="post" action="/admin/users/<?= e($user['id']) ?>/status" class="inline-form" data-confirm="Yakin ingin mengubah status akun ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="status" value="<?= $user['status'] === 'active' ? 'inactive' : 'active' ?>">
                            <button class="btn btn-sm btn-outline-secondary" type="submit" <?= (int) $user['id'] === current_user_id() && $user['status'] === 'active' ? 'disabled' : '' ?>><?= $user['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <tr data-filter-empty hidden><td colspan="6" class="text-center text-secondary py-4">Tidak ada pengguna yang cocok dengan filter.</td></tr>
        </tbody></table></div>
    <?php endif; ?>
</section>
