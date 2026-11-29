<?php
$title = $formTitle;
$editing = is_array($user);
$roleValue = $user['role_name'] ?? 'patient';
?>
<header class="page-heading admin-page-heading">
    <div><h1><?= e($formTitle) ?></h1><p>Informasi akun digunakan untuk mengatur akses pengguna ke MedTrack.</p></div>
    <a class="btn btn-outline-secondary" href="/admin/users"><svg class="icon" aria-hidden="true"><use href="#icon-arrow-left"></use></svg>Kembali ke Pengguna</a>
</header>

<section class="content-card admin-user-form-card glass-workspace-card" aria-labelledby="user-form-section-title">
    <div class="admin-section-heading"><div><span class="admin-section-kicker">Akun MedTrack</span><h2 class="section-title" id="user-form-section-title"><?= $editing ? 'Informasi Pengguna' : 'Data Pengguna Baru' ?></h2><p>Lengkapi identitas dan role. Data profil akan menyesuaikan role yang dipilih.</p></div><span class="admin-feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg></span></div>
    <form method="post" action="<?= $editing ? '/admin/users/' . e($user['id']) : '/admin/users' ?>" class="form-stack admin-user-form">
        <?= csrf_field() ?>
        <div class="admin-form-section">
            <h3>Identitas dan akses</h3>
            <div class="field-grid admin-user-fields">
                <div><label class="form-label" for="full_name">Nama lengkap</label><input class="form-control" id="full_name" name="full_name" maxlength="150" value="<?= e($user['full_name'] ?? '') ?>" autocomplete="name" required></div>
                <div><label class="form-label" for="role_name">Role</label><select class="form-select" id="role_name" name="role_name" data-role-select required><option value="admin" <?= $roleValue === 'admin' ? 'selected' : '' ?>>Admin</option><option value="doctor" <?= $roleValue === 'doctor' ? 'selected' : '' ?>>Dokter</option><option value="patient" <?= $roleValue === 'patient' ? 'selected' : '' ?>>Pasien</option></select></div>
                <div><label class="form-label" for="username">Username</label><input class="form-control" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" autocomplete="username" value="<?= e($user['username'] ?? '') ?>" required></div>
                <div><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="150" autocomplete="email" value="<?= e($user['email'] ?? '') ?>" required></div>
                <?php if (!$editing): ?>
                    <div class="field-full"><label class="form-label" for="password">Password awal</label><div class="admin-password-field"><input class="form-control" id="password" name="password" type="password" minlength="12" maxlength="255" autocomplete="new-password" required aria-describedby="initial-password-help"><button class="password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-label="Tampilkan password" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#icon-eye"></use></svg></button></div><div class="form-text" id="initial-password-help">Minimal 12 karakter. Password disimpan dalam bentuk hash.</div></div>
                <?php else: ?>
                    <div class="field-full"><label class="form-label" for="new_password">Password baru (opsional)</label><div class="admin-password-field"><input class="form-control" id="new_password" name="new_password" type="password" minlength="12" maxlength="255" autocomplete="new-password" aria-describedby="new-password-help"><button class="password-toggle" type="button" data-password-toggle="new_password" aria-controls="new_password" aria-label="Tampilkan password" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="#icon-eye"></use></svg></button></div><div class="form-text" id="new-password-help">Kosongkan jika tidak ingin mengganti password.</div></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-section admin-role-fields" data-role-fields="patient">
            <div class="admin-form-section-heading"><span class="admin-feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg></span><div><h3>Profil Pasien</h3><p>Data ini digunakan untuk identifikasi dan penjadwalan terapi.</p></div></div>
            <div class="field-grid admin-user-fields"><div><label class="form-label" for="patient_code">Kode pasien</label><input class="form-control" id="patient_code" name="patient_code" maxlength="50" pattern="[A-Za-z0-9-]{3,50}" value="<?= e($user['patient_code'] ?? '') ?>"></div><div><label class="form-label" for="birth_date">Tanggal lahir</label><input class="form-control" id="birth_date" name="birth_date" type="date" value="<?= e($user['birth_date'] ?? '') ?>"></div><div><label class="form-label" for="gender">Jenis kelamin</label><select class="form-select" id="gender" name="gender"><option value="">Pilih</option><option <?= ($user['gender'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option><option <?= ($user['gender'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option><option <?= ($user['gender'] ?? '') === 'Lainnya' ? 'selected' : '' ?>>Lainnya</option></select></div></div>
        </div>

        <div class="form-section admin-role-fields" data-role-fields="doctor">
            <div class="admin-form-section-heading"><span class="admin-feature-icon"><svg class="icon" aria-hidden="true"><use href="#icon-doctor"></use></svg></span><div><h3>Profil Dokter</h3><p>Kode dokter digunakan saat mengatur penugasan pasien.</p></div></div>
            <div class="field-grid admin-user-fields"><div><label class="form-label" for="doctor_code">Kode dokter</label><input class="form-control" id="doctor_code" name="doctor_code" maxlength="50" pattern="[A-Za-z0-9-]{3,50}" value="<?= e($user['doctor_code'] ?? '') ?>"></div></div>
        </div>

        <?php if ($editing): ?><div class="note-panel admin-boundary-note"><svg class="icon" aria-hidden="true"><use href="#icon-info"></use></svg>Mengubah role tidak menghapus profil lama. Akses ke fitur mengikuti role aktif pada akun.</div><?php endif; ?>
        <div class="admin-form-actions"><button class="btn btn-primary" type="submit"><svg class="icon" aria-hidden="true"><use href="#icon-check"></use></svg>Simpan Akun</button><a class="btn btn-outline-secondary" href="/admin/users">Batal</a></div>
    </form>
</section>
