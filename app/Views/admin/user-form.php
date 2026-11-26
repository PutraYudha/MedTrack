<?php
$title = $formTitle;
$editing = is_array($user);
$roleValue = $user['role_name'] ?? 'patient';
?>
<header class="page-heading">
    <div><span class="eyebrow">Administrasi · Pengguna</span><h1><?= e($formTitle) ?></h1><p>Informasi akun digunakan untuk akses ke MedTrack.</p></div>
    <a class="btn btn-outline-secondary" href="/admin/users">Kembali ke pengguna</a>
</header>
<section class="content-card">
    <form method="post" action="<?= $editing ? '/admin/users/' . e($user['id']) : '/admin/users' ?>" class="form-stack">
        <?= csrf_field() ?>
        <div class="field-grid">
            <div><label class="form-label" for="full_name">Nama lengkap</label><input class="form-control" id="full_name" name="full_name" maxlength="150" value="<?= e($user['full_name'] ?? '') ?>" required></div>
            <div><label class="form-label" for="role_name">Role</label><select class="form-select" id="role_name" name="role_name" data-role-select required>
                <option value="admin" <?= $roleValue === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="doctor" <?= $roleValue === 'doctor' ? 'selected' : '' ?>>Dokter</option>
                <option value="patient" <?= $roleValue === 'patient' ? 'selected' : '' ?>>Pasien</option>
            </select></div>
            <div><label class="form-label" for="username">Username</label><input class="form-control" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" autocomplete="username" value="<?= e($user['username'] ?? '') ?>" required></div>
            <div><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="150" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" required></div>
            <?php if (!$editing): ?>
                <div class="field-full"><label class="form-label" for="password">Password awal</label><input class="form-control" id="password" name="password" type="password" minlength="12" maxlength="255" autocomplete="new-password" required><div class="form-text">Minimal 12 karakter. Password disimpan dalam bentuk hash.</div></div>
            <?php else: ?>
                <div class="field-full"><label class="form-label" for="new_password">Password baru (opsional)</label><input class="form-control" id="new_password" name="new_password" type="password" minlength="12" maxlength="255" autocomplete="new-password"><div class="form-text">Kosongkan jika tidak ingin mengganti password.</div></div>
            <?php endif; ?>
        </div>

        <div class="form-section" data-role-fields="patient">
            <h2 class="section-title">Profil pasien</h2>
            <div class="field-grid">
                <div><label class="form-label" for="patient_code">Kode pasien</label><input class="form-control" id="patient_code" name="patient_code" maxlength="50" pattern="[A-Za-z0-9-]{3,50}" value="<?= e($user['patient_code'] ?? '') ?>"></div>
                <div><label class="form-label" for="birth_date">Tanggal lahir</label><input class="form-control" id="birth_date" name="birth_date" type="date" value="<?= e($user['birth_date'] ?? '') ?>"></div>
                <div><label class="form-label" for="gender">Jenis kelamin</label><select class="form-select" id="gender" name="gender"><option value="">Pilih</option><option <?= ($user['gender'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option><option <?= ($user['gender'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option><option <?= ($user['gender'] ?? '') === 'Lainnya' ? 'selected' : '' ?>>Lainnya</option></select></div>
            </div>
        </div>

        <div class="form-section" data-role-fields="doctor">
            <h2 class="section-title">Profil dokter</h2>
            <div><label class="form-label" for="doctor_code">Kode dokter</label><input class="form-control" id="doctor_code" name="doctor_code" maxlength="50" pattern="[A-Za-z0-9-]{3,50}" value="<?= e($user['doctor_code'] ?? '') ?>"></div>
        </div>

        <?php if ($editing): ?><div class="note-panel">Mengubah role tidak menghapus profil lama. Akses ke fitur mengikuti role yang aktif pada akun.</div><?php endif; ?>
        <div class="d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Simpan akun</button><a class="btn btn-outline-secondary" href="/admin/users">Batal</a></div>
    </form>
</section>
