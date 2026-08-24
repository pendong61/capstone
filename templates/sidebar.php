<?php
if (!defined('APP_NAME')) {
    exit('Direct access is not allowed.');
}
$navigationUser = auth_user();
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$sidebarBarangay = settings_get($pdo, 'barangay_name', 'Barangay');
$sidebarLogo = barangay_logo_url();

function nav_state(string $needle): string
{
    return strpos($_SERVER['SCRIPT_NAME'] ?? '', $needle) !== false ? 'active' : '';
}
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <?php if ($sidebarLogo !== ''): ?>
            <img class="mark mark-image" src="<?= e($sidebarLogo) ?>" alt="<?= e($sidebarBarangay) ?> seal">
        <?php else: ?>
            <div class="mark">BDPS</div>
        <?php endif; ?>
        <div>
            <h1>Barangay Profiling</h1>
            <span><?= e(str_replace('Barangay ', '', $sidebarBarangay)) ?></span>
        </div>
    </div>

    <div class="nav-section-label">Overview</div>
    <a class="sidebar-link <?= nav_state('/dashboard.php') ?>" href="<?= e(url('pages/dashboard.php')) ?>">Dashboard</a>
    <a class="sidebar-link <?= nav_state('/analytics.php') ?>" href="<?= e(url('pages/reports/analytics.php')) ?>">Data Analytics</a>

    <div class="nav-section-label">Registration</div>
    <a class="sidebar-link <?= nav_state('/residents/') ?>" href="<?= e(url('pages/residents/index.php')) ?>">Residents</a>
    <a class="sidebar-link <?= nav_state('/households/') ?>" href="<?= e(url('pages/households/index.php')) ?>">Households</a>
    <a class="sidebar-link <?= nav_state('/relationships/') ?>" href="<?= e(url('pages/relationships/index.php')) ?>">Relationships</a>
    <a class="sidebar-link <?= nav_state('/search.php') ?>" href="<?= e(url('pages/residents/search.php')) ?>">Profile Search</a>

    <div class="nav-section-label">Family Intelligence</div>
    <a class="sidebar-link <?= nav_state('/familytree/index.php') ?>" href="<?= e(url('pages/familytree/index.php')) ?>">Family Tree</a>
    <a class="sidebar-link <?= nav_state('/analyzer.php') ?>" href="<?= e(url('pages/familytree/analyzer.php')) ?>">Relationship Analyzer</a>
    <a class="sidebar-link <?= nav_state('/validation.php') ?>" href="<?= e(url('pages/familytree/validation.php')) ?>">Data Validation</a>

    <div class="nav-section-label">Barangay Information</div>
    <a class="sidebar-link <?= nav_state('/announcements/') ?>" href="<?= e(url('pages/announcements/index.php')) ?>">Announcements</a>

    <div class="nav-section-label">Reports</div>
    <a class="sidebar-link <?= nav_state('/reports/index.php') ?>" href="<?= e(url('pages/reports/index.php')) ?>">Statistical Reports</a>
    <a class="sidebar-link <?= nav_state('/reports/education.php') ?>" href="<?= e(url('pages/reports/education.php')) ?>">Education and Work</a>
    <a class="sidebar-link <?= nav_state('/reports/masterlist.php') ?>" href="<?= e(url('pages/reports/masterlist.php')) ?>">Master List</a>
    <a class="sidebar-link <?= nav_state('/registry_form.php') ?>" href="<?= e(url('pages/reports/registry_form.php')) ?>">Household Registry Form</a>
    <a class="sidebar-link <?= nav_state('/resident_form.php') ?>" href="<?= e(url('pages/reports/resident_form.php')) ?>">Resident Registration Form</a>

    <?php if (auth_is_admin()): ?>
        <div class="nav-section-label">Administration</div>
        <a class="sidebar-link <?= nav_state('/users/') ?>" href="<?= e(url('pages/users/index.php')) ?>">User Accounts</a>
        <a class="sidebar-link <?= nav_state('/system/puroks.php') ?>" href="<?= e(url('pages/system/puroks.php')) ?>">Purok Setup</a>
        <a class="sidebar-link <?= nav_state('/system/audit.php') ?>" href="<?= e(url('pages/system/audit.php')) ?>">Audit Trail</a>
        <a class="sidebar-link <?= nav_state('/system/maintenance.php') ?>" href="<?= e(url('pages/system/maintenance.php')) ?>">Maintenance</a>
    <?php endif; ?>

    <div class="sidebar-user d-flex align-items-center gap-3">
        <div class="avatar"><?= e(strtoupper(substr($navigationUser['full_name'], 0, 2))) ?></div>
        <div>
            <strong><?= e($navigationUser['full_name']) ?></strong>
            <span><?= e($navigationUser['position'] ?: $navigationUser['role']) ?></span>
        </div>
    </div>
</aside>
