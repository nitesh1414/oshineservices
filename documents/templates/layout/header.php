<?php
/**
 * Page shell (top). Variables: $pageTitle, $settings, $org, $bodyClass and $isDashboard (optional)
 */
$org       = $org ?? null;
$accent    = $org['theme']['accent'] ?? '#FDA12B';
$isDashboard = $isDashboard ?? false;
$bodyClass = $isDashboard ? 'is-dashboard' : ($bodyClass ?? '');
$lightAt = '06:30';
$darkAt = '18:30';
$currentTime = date('H:i');
$darkDashboard = $isDashboard && ($currentTime < $lightAt || $currentTime >= $darkAt);
?>
<!DOCTYPE html>
<html lang="en"<?php if ($isDashboard): ?> data-theme="<?= $darkDashboard ? 'dark' : 'light' ?>"<?php endif; ?>>
<head>
    <meta charset="utf-8">
    <title><?= e($pageTitle) ?> · <?= e($settings['app_name']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link href="<?= e(asset_url('img/favicon.png')) ?>" rel="icon">
    <?php if ($isDashboard): ?>
        <link rel="preload" href="<?= e(asset_url('fonts/dm-sans.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <?php else: ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <?php endif; ?>
    <link href="<?= e(asset_url('css/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="assets/css/app.css?v=16" rel="stylesheet">
    <?php if ($isDashboard): ?>
        <link href="assets/css/dashboard.css?v=2" rel="stylesheet">
        <script defer src="assets/js/dashboard.js?v=2"
                data-light-at="<?= e($lightAt) ?>" data-dark-at="<?= e($darkAt) ?>"
                data-time-zone="<?= e(date_default_timezone_get()) ?>"></script>
    <?php endif; ?>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="<?= $isDashboard ? ($darkDashboard ? '#191b22' : '#ffffff') : '#182333' ?>">
</head>
<body class="docs-body <?= e($bodyClass) ?>" style="--org-accent: <?= e($accent) ?>;">

<nav class="docs-nav">
    <div class="container-xxl d-flex align-items-center justify-content-between gap-3">
        <a class="docs-brand d-flex align-items-center gap-2" href="index.php">
            <img src="<?= e(asset_url('img/logo.png')) ?>" alt="Oshin Services" height="34">
            <span class="d-none d-sm-inline">Document Generator</span>
        </a>
        <div class="d-flex align-items-center gap-2 gap-md-3">
            <?php if ($org): ?>
                <span class="org-chip" title="Issuing organization"><span class="dot"></span><?= e($org['name']) ?></span>
            <?php endif; ?>
            <?php if ($isDashboard): ?>
                <a class="docs-link" href="<?= e($settings['site_url']) ?>">
                    Website
                    <svg class="dash-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
                </a>
                <a class="docs-link sign-out" href="logout.php">
                    <svg class="dash-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M9 12h12m-5-5 5 5-5 5"/></svg>
                    Sign out
                </a>
            <?php elseif (is_logged_in()): ?>
                <a class="docs-link d-none d-md-inline" href="index.php">Dashboard</a>
                <a class="docs-link d-none d-md-inline" href="<?= e($settings['site_url']) ?>">Website</a>
                <a class="btn btn-sm btn-outline-light" href="logout.php">Sign out</a>
            <?php else: ?>
                <a class="docs-link" href="<?= e($settings['site_url']) ?>">&larr; Back to website</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container-xxl docs-main">
