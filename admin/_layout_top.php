<?php
declare(strict_types=1);

$adminPageTitle = $adminPageTitle ?? 'Admin Console';
$adminActiveNav = $adminActiveNav ?? 'applications';
$adminUser = AdminAuth::user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminPageTitle) ?> &mdash; <?= e(INSTITUTE_NAME) ?></title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/google-fonts.css">
    <link rel="stylesheet" href="../assets/css/custom.css?v=<?= @filemtime(__DIR__ . '/../assets/css/custom.css') ?: 1 ?>">
    <style>body { font-family: <?= portal_branding()['font_css'] ?> !important; }</style>
</head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar no-print">
        <div class="admin-sidebar-brand">
            <img src="../assets/img/indian-railways-logo.png" alt="ICF" class="icf-logo" style="width: 44px; height: 44px;">
            <div class="small">
                <div class="fw-bold text-white">ICF Cultural 2027</div>
                <div class="text-white-50" style="font-size: 0.72rem;">Admin Console</div>
            </div>
        </div>

        <div class="admin-nav-group">Management</div>
        <a href="index.php" class="admin-nav-link <?= $adminActiveNav === 'applications' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Applications
        </a>
        <?php if (AdminAuth::isSuperAdmin()): ?>
        <a href="disciplines.php" class="admin-nav-link <?= $adminActiveNav === 'disciplines' ? 'active' : '' ?>">
            <i class="bi bi-music-note-beamed"></i> Disciplines
        </a>
        <a href="settings.php" class="admin-nav-link <?= $adminActiveNav === 'settings' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> App Window
        </a>
        <a href="series.php" class="admin-nav-link <?= $adminActiveNav === 'series' ? 'active' : '' ?>">
            <i class="bi bi-hash"></i> App No Series
        </a>
        <a href="branding.php" class="admin-nav-link <?= $adminActiveNav === 'branding' ? 'active' : '' ?>">
            <i class="bi bi-fonts"></i> Branding &amp; Font
        </a>
        <a href="faqs.php" class="admin-nav-link <?= $adminActiveNav === 'faqs' ? 'active' : '' ?>">
            <i class="bi bi-question-circle"></i> FAQs
        </a>
        <?php endif; ?>

        <div class="admin-nav-group">Portal</div>
        <a href="../index.php" target="_blank" class="admin-nav-link">
            <i class="bi bi-box-arrow-up-right"></i> Public Portal
        </a>
        <a href="logout.php" class="admin-nav-link text-warning mt-auto mb-3">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </aside>

    <div class="admin-content-wrap">
        <header class="admin-topbar no-print">
            <div class="fw-bold text-navy"><?= e($adminPageTitle) ?></div>
            <div class="small text-muted d-flex align-items-center gap-2">
                <span>Signed in as <strong><?= e($adminUser['full_name'] ?? $adminUser['username'] ?? 'Admin') ?></strong></span>
                <span class="badge <?= AdminAuth::isSuperAdmin() ? 'bg-danger' : 'bg-secondary' ?>">
                    <?= AdminAuth::isSuperAdmin() ? 'Super Admin' : 'Admin' ?>
                </span>
            </div>
        </header>
        <main class="admin-main">
