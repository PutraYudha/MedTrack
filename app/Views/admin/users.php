<?php
$title = 'Manajemen Pengguna';
$roles = ['admin' => 'Admin', 'doctor' => 'Dokter', 'patient' => 'Pasien'];
$roleIcons = ['admin' => 'shield', 'doctor' => 'doctor', 'patient' => 'user'];
$roleCounts = array_fill_keys(array_keys($roles), 0);
foreach ($users as $user) {
    if (isset($roleCounts[$user['role_name']])) {
        $roleCounts[$user['role_name']]++;
    }
}
$requestedRole = is_string($_GET['role'] ?? null) ? $_GET['role'] : '';
$selectedRole = isset($roles[$requestedRole]) ? $requestedRole : '';
?>
<header class="page-heading admin-page-heading">
    <div><h1>Manajemen Pengguna</h1><p>Kelola akun dan status akses tanpa mengubah data klinis.</p></div>
    <a class="btn btn-primary" href="/admin/users/create"><svg class="icon" aria-hidden="true"><use href="#icon-plus"></use></svg>Tambah Akun</a>
</header>

<section class="content-card admin-users-card glass-workspace-card" aria-label="Daftar pengguna MedTrack">
    <?php if ($users === []): ?>
        <div class="empty-state admin-empty-state"><span class="empty-mark" aria-hidden="true"></span><h2>Belum ada akun pengguna</h2><p>Buat akun dokter atau pasien untuk memulai demonstrasi.</p><a class="btn btn-primary" href="/admin/users/create">Tambah akun pertama</a></div>
    <?php else: ?>
        <div class="admin-table-toolbar" data-table-filter="users-table">
            <label class="admin-search-field" for="user-search"><svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg><span class="visually-hidden">Cari pengguna</span><input id="user-search" type="search" data-filter-search placeholder="Cari nama, username, atau email" autocomplete="off"></label>
            <select data-filter-role aria-label="Filter role pengguna" hidden>
                <option value="" <?= $selectedRole === '' ? 'selected' : '' ?>>Semua role</option>
                <?php foreach ($roles as $roleKey => $roleLabel): ?><option value="<?= e($roleKey) ?>" <?= $selectedRole === $roleKey ? 'selected' : '' ?>><?= e($roleLabel) ?></option><?php endforeach; ?>
            </select>
            <div class="admin-role-tabs" role="group" aria-label="Filter pengguna berdasarkan role">
                <button type="button" data-role-tab="all" aria-pressed="<?= $selectedRole === '' ? 'true' : 'false' ?>">Semua <span><?= e(count($users)) ?></span></button>
                <?php foreach ($roles as $roleKey => $roleLabel): ?>
                    <button type="button" data-role-tab="<?= e($roleKey) ?>" aria-pressed="<?= $selectedRole === $roleKey ? 'true' : 'false' ?>"><svg class="icon" aria-hidden="true"><use href="#icon-<?= e($roleIcons[$roleKey]) ?>"></use></svg><?= e($roleLabel) ?> <span><?= e($roleCounts[$roleKey]) ?></span></button>
                <?php endforeach; ?>
            </div>
            <label class="admin-status-select" for="user-status-filter"><span class="visually-hidden">Filter status pengguna</span><select class="form-select" id="user-status-filter" data-filter-status><option value="">Semua status</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option></select></label>
            <p class="filter-count" data-filter-count aria-live="polite"></p>
        </div>

        <div class="table-wrap admin-users-table-wrap">
            <table class="table admin-data-table" id="users-table">
                <thead><tr><th>Pengguna</th><th>Role</th><th>Kode</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $roleKey = $user['role_name'];
                        $roleLabel = $roles[$roleKey] ?? $roleKey;
                        $active = $user['status'] === 'active';
                        $code = $user['patient_code'] ?: ($user['doctor_code'] ?: '—');
                        $statusLabel = $active ? 'Nonaktifkan' : 'Aktifkan';
                        $confirmMessage = $active
                            ? 'Nonaktifkan akun ' . $user['full_name'] . '? Pengguna ini tidak dapat masuk sampai akun diaktifkan kembali.'
                            : 'Aktifkan kembali akun ' . $user['full_name'] . '?';
                        ?>
                        <tr data-filter-row data-role="<?= e($roleKey) ?>" data-status="<?= e($user['status']) ?>">
                            <td><div class="person-cell admin-user-person"><span class="person-avatar" data-avatar-name="<?= e($user['full_name']) ?>" aria-hidden="true">MT</span><span><strong><?= e($user['full_name']) ?></strong><small>@<?= e($user['username']) ?> · <?= e($user['email']) ?></small></span></div></td>
                            <td><span class="role-badge role-<?= e($roleKey) ?>"><svg class="icon" aria-hidden="true"><use href="#icon-<?= e($roleIcons[$roleKey] ?? 'user') ?>"></use></svg><?= e($roleLabel) ?></span></td>
                            <td><code class="code-badge"><?= e($code) ?></code></td>
                            <td><span class="status-badge <?= $active ? 'status-active' : 'status-inactive' ?>"><?= $active ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td><time class="admin-date" datetime="<?= e(substr((string) $user['created_at'], 0, 10)) ?>"><?= e(display_date($user['created_at'])) ?></time></td>
                            <td><div class="admin-row-actions">
                                <a class="btn btn-sm btn-outline-primary" href="/admin/users/<?= e($user['id']) ?>/edit"><svg class="icon" aria-hidden="true"><use href="#icon-edit"></use></svg>Ubah</a>
                                <form method="post" action="/admin/users/<?= e($user['id']) ?>/status" class="inline-form" data-confirm="<?= e($confirmMessage) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="<?= $active ? 'inactive' : 'active' ?>">
                                    <button class="btn btn-sm <?= $active ? 'btn-outline-danger' : 'btn-outline-secondary' ?>" type="submit" <?= (int) $user['id'] === current_user_id() && $active ? 'disabled' : '' ?>><svg class="icon" aria-hidden="true"><use href="#icon-<?= $active ? 'ban' : 'check' ?>"></use></svg><?= e($statusLabel) ?></button>
                                </form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr data-filter-empty hidden><td colspan="6" class="text-center text-secondary py-4">Tidak ada pengguna yang cocok dengan filter.</td></tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
