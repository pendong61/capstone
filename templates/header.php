<?php
if (!defined('APP_NAME')) {
    exit('Direct access is not allowed.');
}
auth_require_login();
$currentUser = auth_user();
$pageTitle = $pageTitle ?? 'Dashboard';
$pageCrumb = $pageCrumb ?? 'Overview';
$useCharts = $useCharts ?? false;
$useTree = $useTree ?? false;
$flashMessages = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_SHORT_NAME) ?></title>
    <script>(function () { try { var t = window.localStorage.getItem('bdps-theme'); if (t === 'dark' || t === 'light') { document.documentElement.setAttribute('data-theme', t); } } catch (e) {} })();</script>
    <link href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(asset_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <?php include APP_ROOT . '/templates/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="mobile-nav-toggle" id="sidebarToggle" type="button">Menu</button>
                <div>
                    <div class="crumb"><?= e($pageCrumb) ?></div>
                    <h2><?= e($pageTitle) ?></h2>
                </div>
            </div>
            <form class="topbar-search d-none d-lg-block" method="get" action="<?= e(url('pages/residents/search.php')) ?>">
                <input type="search" class="form-control" name="keyword" placeholder="Search resident, household, or purok" value="<?= e(get_value('keyword')) ?>">
            </form>
            <div class="d-flex align-items-center gap-2">
                <span class="badge-soft-accent d-none d-md-inline"><?= e($currentUser['role']) ?></span>
                <button class="theme-toggle no-print" type="button" data-theme-toggle>Dark mode</button>
                <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/logout.php')) ?>">Sign out</a>
            </div>
        </header>
        <main class="app-content">
            <div class="print-header">
                <h3><?= e(APP_NAME) ?></h3>
                <p><?= e($pageTitle) ?> | Generated on <?= e(date('F j, Y g:i A')) ?></p>
            </div>
            <?php foreach ($flashMessages as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-auto-dismiss no-print"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
