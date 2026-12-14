<?php
$appConfig = require MEDTRACK_ROOT . '/config/app.php';
$role = \MedTrack\Core\Session::get('user_role');
$userName = \MedTrack\Core\Session::get('user_name');
$successMessage = flash('success');
$errorMessage = flash('error');
$infoMessage = flash('info');
$isLoginPage = ($title ?? '') === 'Masuk';
$isAuthPage = ($isAuthPage ?? false) === true;
$isRecoveryPage = in_array($title ?? '', ['Pemulihan password', 'Atur ulang password'], true);
$isLandingPage = ($pageVariant ?? '') === 'public-home';
$isAuthenticated = is_string($role) && $role !== '';
$isAdminWorkspace = $role === 'admin';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$roleLabels = ['admin' => 'Administrasi', 'doctor' => 'Ruang dokter', 'patient' => 'Ruang pasien'];
$navigationByRole = [
    'admin' => [
        ['label' => 'Dashboard', 'href' => '/admin', 'icon' => 'chart'],
        ['label' => 'Pengguna', 'href' => '/admin/users', 'icon' => 'users'],
        ['label' => 'Data master obat', 'href' => '/admin/medications', 'icon' => 'pill'],
        ['label' => 'Penugasan', 'href' => '/admin/assignments', 'icon' => 'assignment'],
        ['label' => 'Role dan akses', 'href' => '/admin/roles', 'icon' => 'shield'],
        ['label' => 'Audit log', 'href' => '/admin/audit-logs', 'icon' => 'history'],
        ['label' => 'Profil', 'href' => '/profile', 'icon' => 'user'],
    ],
    'doctor' => [
        ['label' => 'Dashboard', 'href' => '/doctor', 'icon' => 'chart'],
        ['label' => 'Pasien', 'href' => '/doctor/patients', 'icon' => 'users'],
        ['label' => 'Profil', 'href' => '/profile', 'icon' => 'user'],
    ],
    'patient' => [
        ['label' => 'Dashboard', 'href' => '/patient', 'icon' => 'chart'],
        ['label' => 'Jadwal obat', 'href' => '/patient/schedules', 'icon' => 'calendar'],
        ['label' => 'Riwayat terapi', 'href' => '/patient/history', 'icon' => 'history'],
        ['label' => 'Profil', 'href' => '/profile', 'icon' => 'user'],
    ],
];
$navigationItems = is_string($role) ? ($navigationByRole[$role] ?? []) : [];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#0d746c">
    <title><?= e($title ?? 'MedTrack') ?> · <?= e($appConfig['name']) ?></title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body class="<?= is_string($role) ? 'has-sidebar' : 'public-shell' ?><?= $isAdminWorkspace ? ' admin-shell' : '' ?><?= $isLoginPage ? ' login-page' : '' ?><?= $isAuthPage ? ' auth-page' : '' ?><?= $isRecoveryPage ? ' auth-recovery-page' : '' ?><?= $isLandingPage ? ' landing-shell' : '' ?>">
<div class="glass-ambient-canvas" aria-hidden="true">
    <span class="glass-ambient-orb glass-ambient-orb-one"></span>
    <span class="glass-ambient-orb glass-ambient-orb-two"></span>
    <span class="glass-ambient-orb glass-ambient-orb-three"></span>
    <span class="glass-ambient-orb glass-ambient-orb-four"></span>
</div>
<svg class="svg-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <symbol id="icon-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16" /></symbol>
    <symbol id="icon-close" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18" /></symbol>
    <symbol id="icon-moon" viewBox="0 0 24 24"><path d="M20.2 15.4A8.5 8.5 0 0 1 8.6 3.8 8.5 8.5 0 1 0 20.2 15.4Z" /></symbol>
    <symbol id="icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4" /><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" /></symbol>
    <symbol id="icon-pill" viewBox="0 0 24 24"><path d="m4.9 19.1 14.2-14.2a5 5 0 0 0-7.1-7.1L-2.2 12a5 5 0 0 0 7.1 7.1Z" transform="translate(3 3)" /><path d="m8 8 8 8" /></symbol>
    <symbol id="icon-infinity-pulse" viewBox="0 0 24 24"><path d="M12 12c-1.8-2.1-3.5-4-5.5-4a3.5 3.5 0 1 0 0 7c2 0 3.7-1.9 5.5-3 1.8 1.1 3.5 3 5.5 3a3.5 3.5 0 1 0 0-7c-2 0-3.7 1.9-5.5 4Z" /><path d="M8.7 12h2l1.1-2.2 1.5 4.3 1.1-2.1h1" /></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18" /></symbol>
    <symbol id="icon-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6" /></symbol>
    <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></symbol>
    <symbol id="icon-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path d="M12 11v5m0-8h.01" /></symbol>
    <symbol id="icon-eye" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" /></symbol>
    <symbol id="icon-eye-off" viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11.4 11.4 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.2 4.1M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7a10.8 10.8 0 0 0 4.1-.8" /></symbol>
    <symbol id="icon-arrow-left" viewBox="0 0 24 24"><path d="M19 12H5m7 7-7-7 7-7" /></symbol>
    <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" /><path d="m9 12 2 2 4-4" /></symbol>
    <symbol id="icon-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm6-7.8a4 4 0 0 1 0 7.6m6 10v-2a4 4 0 0 0-3-3.9" /></symbol>
    <symbol id="icon-doctor" viewBox="0 0 24 24"><path d="M8 3a4 4 0 0 0 8 0m-4 4v3a5 5 0 0 0 10 0v-1" /><circle cx="21" cy="7" r="2" /><path d="M6 3H4a2 2 0 0 0-2 2v2a8 8 0 0 0 16 0V5a2 2 0 0 0-2-2h-2m-8 13a6 6 0 0 0-6 6h12a6 6 0 0 0-6-6Z" /></symbol>
    <symbol id="icon-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" /></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M3 3v18h18M8 15l4-4 3 3 5-7" /></symbol>
    <symbol id="icon-list" viewBox="0 0 24 24"><path d="M9 6h12M9 12h12M9 18h12M4 6h.01M4 12h.01M4 18h.01" /></symbol>
    <symbol id="icon-history" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8" /><path d="M3 3v5h5m4-1v5l3 2" /></symbol>
    <symbol id="icon-lock" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="12" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2" /></symbol>
    <symbol id="icon-arrow-right" viewBox="0 0 24 24"><path d="M5 12h14m-7-7 7 7-7 7" /></symbol>
    <symbol id="icon-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14" /></symbol>
    <symbol id="icon-assignment" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="17" rx="2" /><path d="M9 4V2h6v2M8 10h8m-8 4h8m-8 4h5" /></symbol>
    <symbol id="icon-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="8" height="8" rx="1.5" /><rect x="13" y="3" width="8" height="5" rx="1.5" /><rect x="13" y="10" width="8" height="11" rx="1.5" /><rect x="3" y="13" width="8" height="8" rx="1.5" /></symbol>
    <symbol id="icon-bell" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 13h4" /></symbol>
    <symbol id="icon-spinner" viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 9 9" /></symbol>
    <symbol id="icon-medtrack-mark" viewBox="0 0 32 32"><rect x="5.2" y="9.1" width="21.6" height="13.8" rx="6.9" transform="rotate(-42 16 16)" /><path d="M8.4 19.8h5l2.1-4.2 3.1 7 2.1-4.1h3.1" /></symbol>
    <symbol id="icon-alert" viewBox="0 0 24 24"><path d="m10.3 3.8-8 14A2.5 2.5 0 0 0 4.5 21h15a2.5 2.5 0 0 0 2.2-3.2l-8-14a2 2 0 0 0-3.4 0Z" /><path d="M12 9v4m0 3h.01" /></symbol>
    <symbol id="icon-logout" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5m5 5H3" /><path d="M12 3h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-6" /></symbol>
    <symbol id="icon-edit" viewBox="0 0 24 24"><path d="M12 20h9" /><path d="m16.5 3.5 4 4L8 20l-5 1 1-5Z" /></symbol>
    <symbol id="icon-ban" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path d="m5.6 5.6 12.8 12.8" /></symbol>
    <symbol id="icon-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8" /><path d="m16 16 5 5" /></symbol>
    <symbol id="icon-download" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><path d="m7 10 5 5 5-5M12 15V3" /></symbol>
    <symbol id="icon-print" viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" /><path d="M6 14h12v7H6zM18 12h.01" /></symbol>
</svg>
<a class="skip-link" href="#main-content">Langsung ke konten</a>
<?php if ($isAuthPage): ?>
    <?php // The authentication view owns its full-viewport shell. ?>
<?php elseif ($isLandingPage && !$isAuthenticated): ?>
<header class="site-header landing-header glass-navbar" data-public-header>
    <div class="navbar-inner">
        <div class="navbar-brand-group">
            <a class="navbar-brand" href="/" aria-label="MedTrack, halaman utama">
                <span class="brand-emblem" aria-hidden="true"><svg class="icon"><use href="#icon-infinity-pulse"></use></svg></span>
                <span class="navbar-brand-name">MedTrack</span>
                <span class="brand-tier-pill">Enterprise</span>
            </a>
        </div>
        <div class="navbar-pill-dock">
            <nav class="navbar-dock-links" data-public-nav aria-label="Navigasi utama">
                <a class="is-active" href="#beranda" aria-current="location">Beranda</a>
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="#peran">Peran</a>
            </nav>
        </div>
        <div class="navbar-actions">
            <button class="theme-toggle theme-toggle-glass" type="button" data-theme-toggle aria-label="Ubah tema tampilan" aria-pressed="false">
                <svg class="icon theme-icon--moon" aria-hidden="true" focusable="false"><use href="#icon-moon"></use></svg>
                <svg class="icon theme-icon--sun" aria-hidden="true" focusable="false"><use href="#icon-sun"></use></svg>
            </button>
            <a class="btn btn-portal-cta" href="/login">Masuk ke Portal <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
            <button class="nav-toggle mobile-menu-toggle" type="button" data-nav-toggle data-mobile-menu-toggle aria-controls="mobile-nav-drawer" aria-expanded="false" aria-label="Buka navigasi">
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-menu"></use></svg>
            </button>
        </div>
    </div>
    <nav class="mobile-nav-drawer" id="mobile-nav-drawer" data-public-mobile-nav aria-label="Navigasi utama mobile">
        <a class="is-active" href="#beranda" aria-current="location">Beranda</a>
        <a href="#fitur">Fitur</a>
        <a href="#cara-kerja">Cara Kerja</a>
        <a href="#peran">Peran</a>
        <a class="mobile-drawer-cta" href="/login">Masuk ke Portal <svg class="icon" aria-hidden="true"><use href="#icon-arrow-right"></use></svg></a>
    </nav>
</header>
<?php elseif ($isAuthenticated): ?>
<div class="app-shell">
    <aside class="app-sidebar" aria-label="Navigasi ruang kerja">
        <div class="sidebar-brand-row">
            <a class="brand" href="<?= e($navigationItems[0]['href'] ?? '/') ?>" aria-label="MedTrack, dashboard">
                <span class="brand-mark" aria-hidden="true"><svg class="icon"><use href="#icon-medtrack-mark"></use></svg></span>
                <span class="sidebar-brand-lockup"><span class="sidebar-brand-name">MedTrack</span><small class="sidebar-brand-tier">Enterprise</small></span>
            </a>
            <button class="sidebar-collapse-toggle" type="button" data-sidebar-toggle aria-controls="primary-navigation" aria-label="Ciutkan navigasi" aria-expanded="true">
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-arrow-left"></use></svg>
            </button>
        </div>
        <span class="sidebar-section-label"><?= e($roleLabels[$role] ?? 'Workspace') ?></span>
        <nav class="site-nav app-sidebar-nav" id="primary-navigation" aria-label="Navigasi utama">
            <?php foreach ($navigationItems as $item): ?>
                <?php $isCurrent = $currentPath === $item['href'] || (!in_array($item['href'], ['/admin', '/doctor', '/patient'], true) && str_starts_with($currentPath, rtrim($item['href'], '/') . '/')); ?>
                <a href="<?= e($item['href']) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?> title="<?= e($item['label']) ?>">
                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-<?= e($item['icon']) ?>"></use></svg>
                    <span class="nav-link-label"><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-account">
            <span class="account-avatar" aria-hidden="true"><svg class="icon"><use href="#icon-<?= $role === 'doctor' ? 'doctor' : ($role === 'admin' ? 'shield' : 'user') ?>"></use></svg></span>
            <div class="account-details"><strong><?= e($userName ?? 'Pengguna') ?></strong><span><i class="account-status-dot"></i>Aktif · <?= e(ucfirst($role)) ?></span></div>
            <form method="post" action="/logout" class="inline-form sidebar-logout-form">
                <?= csrf_field() ?>
                <button class="icon-button" type="submit" aria-label="Keluar dari MedTrack" title="Keluar"><svg class="icon" aria-hidden="true"><use href="#icon-logout"></use></svg></button>
            </form>
        </div>
    </aside>
    <button class="sidebar-backdrop" type="button" data-sidebar-backdrop aria-label="Tutup navigasi" tabindex="-1"></button>
    <div class="app-workspace">
        <header class="app-topbar">
            <button class="nav-toggle workspace-menu-toggle" type="button" data-nav-toggle aria-controls="primary-navigation" aria-expanded="false" aria-label="Buka navigasi">
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-menu"></use></svg>
            </button>
            <div class="topbar-context">
                <nav class="breadcrumb-nav" aria-label="Breadcrumb">
                    <span><?= e($roleLabels[$role] ?? 'Workspace') ?></span><?php if (!$isAdminWorkspace): ?><svg class="icon icon-sm" aria-hidden="true"><use href="#icon-arrow-right"></use></svg><strong aria-current="page"><?= e($title ?? 'Dashboard') ?></strong><?php endif; ?>
                </nav>
                <?php if (!$isAdminWorkspace): ?><span class="topbar-caption">Pemantauan terapi yang terstruktur dan aman</span><?php endif; ?>
            </div>
            <div class="topbar-actions">
                <?php if (!$isAdminWorkspace): ?><span class="user-status-chip" role="status" aria-label="Akun <?= e($userName ?? 'Pengguna') ?>, role <?= e(ucfirst($role)) ?>, status aktif"><i class="account-status-dot"></i><span><?= e($userName ?? 'Pengguna') ?></span><small><?= e(ucfirst($role)) ?></small></span><?php endif; ?>
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema warna" aria-pressed="false">
                    <svg class="icon theme-icon--moon" aria-hidden="true" focusable="false"><use href="#icon-moon"></use></svg>
                    <svg class="icon theme-icon--sun" aria-hidden="true" focusable="false"><use href="#icon-sun"></use></svg>
                </button>
            </div>
        </header>
        <main id="main-content" class="page-main app-page-main<?= $isAdminWorkspace ? ' admin-app-page-main' : '' ?>">
            <div class="container">
                <?= $content ?>
            </div>
        </main>
        <?php if (!$isAdminWorkspace): ?>
            <footer class="site-footer app-footer glass-footer">
                <div class="container d-flex flex-wrap justify-content-between gap-3">
                    <span>MedTrack · Pemantauan jadwal dan riwayat terapi</span>
                    <span>MedTrack merupakan sistem pencatatan dan monitoring. Aplikasi ini tidak menggantikan konsultasi, diagnosis, atau arahan tenaga kesehatan.</span>
                </div>
            </footer>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<header class="site-header glass-shell">
    <div class="container site-header-inner">
        <a class="brand" href="/" aria-label="MedTrack, halaman utama">
            <span class="brand-mark" aria-hidden="true"><svg class="icon"><use href="#icon-pill"></use></svg></span>
            <span>MedTrack</span>
        </a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-controls="primary-navigation" aria-expanded="false" aria-label="Buka navigasi">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#icon-menu"></use></svg><span>Menu</span>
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
                <a href="/#cara-kerja">Cara Kerja</a>
                <a href="/#peran">Peran</a>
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
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Ganti tema warna" aria-pressed="false">
                <svg class="icon theme-icon--moon" aria-hidden="true" focusable="false"><use href="#icon-moon"></use></svg>
                <svg class="icon theme-icon--sun" aria-hidden="true" focusable="false"><use href="#icon-sun"></use></svg>
            </button>
        </div>
    </div>
</header>
<?php endif; ?>

<?php if ($isAuthPage): ?>
<main id="main-content" class="page-main auth-viewport">
    <?= $content ?>
</main>
<?php elseif (!$isAuthenticated || $isLoginPage): ?>
<main id="main-content" class="page-main<?= $isLandingPage ? ' landing-page-main' : '' ?>">
    <?php if ($isLandingPage): ?>
        <?= $content ?>
    <?php else: ?>
        <div class="container"><?= $content ?></div>
    <?php endif; ?>
</main>
<?php if ($isLandingPage): ?>
<footer class="site-footer landing-footer glass-footer">
    <div class="landing-footer-inner footer-inner">
        <div class="landing-footer-brand">
            <a class="brand" href="#beranda" aria-label="MedTrack, kembali ke beranda">
                <span class="brand-mark" aria-hidden="true"><svg class="icon"><use href="#icon-pill"></use></svg></span>
                <span>MedTrack</span>
            </a>
            <p>Pemantauan jadwal dan riwayat terapi terstruktur.</p>
        </div>
        <div class="landing-footer-details">
            <nav class="landing-footer-nav" aria-label="Tautan cepat">
                <a href="#beranda">Beranda</a>
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="#peran">Peran</a>
                <a href="/login">Masuk ke Portal</a>
            </nav>
            <p class="landing-footer-disclaimer">MedTrack membantu pencatatan harian dan tidak menggantikan konsultasi medis dengan dokter.</p>
        </div>
    </div>
</footer>
<?php elseif (!$isAuthPage): ?>
<footer class="site-footer glass-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-3">
        <span>MedTrack · Pemantauan jadwal dan riwayat terapi</span>
        <span>MedTrack merupakan sistem pencatatan dan monitoring. Aplikasi ini tidak menggantikan konsultasi, diagnosis, atau arahan tenaga kesehatan.</span>
    </div>
</footer>
<?php endif; ?>
<?php endif; ?>

<dialog class="confirm-dialog glass-clinical" data-confirm-dialog role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message">
    <div class="confirm-dialog-content">
        <span class="confirm-dialog-icon" aria-hidden="true"><svg class="icon icon-lg"><use href="#icon-info"></use></svg></span>
        <h2 id="confirm-dialog-title">Konfirmasi tindakan</h2>
        <p id="confirm-dialog-message"></p>
        <div class="confirm-dialog-actions">
            <button class="btn btn-outline-secondary" type="button" data-confirm-cancel>Batal</button>
            <button class="btn btn-primary" type="button" data-confirm-accept>Lanjutkan</button>
        </div>
    </div>
</dialog>

<div class="toast-stack" data-toast-stack aria-label="Notifikasi" aria-live="polite" aria-relevant="additions text">
    <?php foreach (['success' => $successMessage, 'error' => $errorMessage, 'info' => $infoMessage] as $flashType => $flashMessage): ?>
        <?php if ($flashMessage !== null): ?>
            <article class="app-toast glass-clinical toast-<?= e($flashType) ?>" data-toast role="<?= $flashType === 'error' ? 'alert' : 'status' ?>">
                <svg class="icon toast-icon" aria-hidden="true"><use href="#icon-<?= $flashType === 'success' ? 'check' : ($flashType === 'error' ? 'alert' : 'info') ?>"></use></svg>
                <p><?= e($flashMessage) ?></p>
                <button class="toast-close" type="button" data-toast-close aria-label="Tutup notifikasi"><svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg></button>
                <span class="toast-progress" aria-hidden="true"></span>
            </article>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
</body>
</html>
