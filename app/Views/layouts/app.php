<?php
$appConfig = require MEDTRACK_ROOT . '/config/app.php';
$role = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? null;
$successMessage = flash('success');
$errorMessage = flash('error');
$infoMessage = flash('info');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($title ?? 'MedTrack') ?> · <?= e($appConfig['name']) ?></title>
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="<?= is_string($role) ? 'has-sidebar' : 'public-shell' ?>">
<a class="skip-link" href="#main-content">Langsung ke konten</a>
<header class="site-header">
    <div class="container site-header-inner">
        <a class="brand" href="/" aria-label="MedTrack, halaman utama">
            <span class="brand-mark" aria-hidden="true">M</span>
            <span>MedTrack</span>
        </a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-controls="primary-navigation" aria-expanded="false" aria-label="Buka navigasi">
            <span class="nav-toggle-icon" aria-hidden="true">☰</span><span>Menu</span>
        </button>
        <nav class="site-nav" id="primary-navigation" aria-label="Navigasi utama">
            <?php if ($role === 'admin'): ?>
                <a href="/admin">Dashboard</a>
                <a href="/admin/users">Pengguna</a>
                <a href="/admin/medications">Data master obat</a>
                <a href="/admin/assignments">Penugasan</a>
                <a href="/admin/roles">Role dan akses</a>
                <a href="/admin/audit-logs">Audit log</a>
                <a href="/profile">Profil</a>
            <?php elseif ($role === 'doctor'): ?>
                <a href="/doctor">Dashboard</a>
                <a href="/doctor/patients">Pasien</a>
                <a href="/profile">Profil</a>
            <?php elseif ($role === 'patient'): ?>
                <a href="/patient">Dashboard</a>
                <a href="/patient/schedules">Jadwal obat</a>
                <a href="/patient/history#consumption-history">Riwayat konsumsi</a>
                <a href="/patient/history">Riwayat terapi</a>
                <a href="/profile">Profil</a>
            <?php else: ?>
                <a href="/">Beranda</a>
                <a href="/#tentang">Tentang</a>
                <a href="/#fitur">Fitur</a>
            <?php endif; ?>
        </nav>
        <div class="header-actions">
            <?php if (is_string($userName) && $userName !== ''): ?>
                <span class="user-greeting">Halo, <?= e($userName) ?></span>
                <form method="post" action="/logout" class="inline-form">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-secondary btn-sm" type="submit">Keluar</button>
                </form>
            <?php else: ?>
                <a class="btn btn-primary btn-sm px-3" href="/login">Masuk</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main id="main-content" class="page-main">
    <div class="container">
        <?php if ($successMessage !== null): ?>
            <div class="alert alert-success mt-3" role="status"><?= e($successMessage) ?></div>
        <?php endif; ?>
        <?php if ($errorMessage !== null): ?>
            <div class="alert alert-danger mt-3" role="alert"><?= e($errorMessage) ?></div>
        <?php endif; ?>
        <?php if ($infoMessage !== null): ?>
            <div class="alert alert-info mt-3" role="status"><?= e($infoMessage) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </div>
</main>

<footer class="site-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>MedTrack · Pemantauan jadwal dan riwayat terapi</span>
        <span>MedTrack merupakan sistem pencatatan dan monitoring. Aplikasi ini tidak menggantikan konsultasi, diagnosis, atau arahan tenaga kesehatan.</span>
    </div>
</footer>
</body>
</html>
