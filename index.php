<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (auth_is_logged_in()) {
    redirect('pages/dashboard.php');
}

$errorMessage = '';
$username = '';

if (is_post()) {
    $username = post_value('username');
    $password = post_value('password');

    if (!verify_csrf()) {
        $errorMessage = 'Security token mismatch. Please reload the page and try again.';
    } elseif ($username === '' || $password === '') {
        $errorMessage = 'Please provide both the username and the password.';
    } else {
        $result = auth_attempt_login($pdo, $username, $password);
        if ($result['success']) {
            set_flash('success', $result['message']);
            redirect('pages/dashboard.php');
        }
        $errorMessage = $result['message'];
        audit_log($pdo, 'Authentication', 'Failed Login', 'Failed sign in attempt for username: ' . $username);
    }
}

$flashMessages = get_flash();

$barangayName = 'Barangay Guiday T. Biruar';
$municipalityName = 'Parang';
$provinceName = 'Maguindanao del Norte';
$regionName = 'Republic of the Philippines';

$systemTitle = 'Barangay Demographic Profiling System';

$systemSubtitle = 'A web-based demographic profiling system with automated family tree generation '
    . 'and relationship analysis for ' . $barangayName . ', ' . $municipalityName . ', ' . $provinceName . '.';

$systemDescription = 'The system keeps one centralized registry of every resident and household in the '
    . 'barangay. It builds the family tree of a clan on its own from the encoded parent and spouse '
    . 'records, checks those records for logical errors, and turns the registry into ready to print '
    . 'reports and statistics for barangay planning.';

$announcements = announcement_get_published($pdo, 6);

$backgroundUrl = barangay_background_url();
$logoUrl = barangay_logo_url();
$panelOpen = ($errorMessage !== '' || !empty($flashMessages)) ? ' open' : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | <?= e(APP_SHORT_NAME) ?></title>
    <script>(function () { try { var t = window.localStorage.getItem('bdps-theme'); if (t === 'dark' || t === 'light') { document.documentElement.setAttribute('data-theme', t); } } catch (e) {} })();</script>
    <link href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="landing-body">

<div class="landing<?= $backgroundUrl === '' ? ' no-photo' : '' ?>"
     <?= $backgroundUrl !== '' ? 'style="--hero-image: url(\'' . e($backgroundUrl) . '\');"' : '' ?>>

    <header class="landing-topbar">
        <div class="landing-brand">
            <?php if ($logoUrl !== ''): ?>
                <img class="landing-seal" src="<?= e($logoUrl) ?>" alt="<?= e($barangayName) ?> seal">
            <?php else: ?>
                <span class="landing-seal placeholder">BDPS</span>
            <?php endif; ?>
            <div class="landing-brand-text">
                <strong><?= e($barangayName) ?></strong>
                <span><?= e($municipalityName) ?>, <?= e($provinceName) ?></span>
            </div>
        </div>
        <div class="landing-topbar-actions">
            <span class="landing-topbar-note">Registry of Barangay Inhabitants</span>
            <button class="theme-toggle landing-theme-toggle" type="button" data-theme-toggle>Dark mode</button>
        </div>
    </header>

    <main class="landing-hero">
        <span class="landing-eyebrow"><?= e($regionName) ?></span>
        <h1 class="landing-title"><?= e($systemTitle) ?></h1>
        <p class="landing-subtitle"><?= e($systemSubtitle) ?></p>
        <p class="landing-description"><?= e($systemDescription) ?></p>
        <div class="landing-actions">
            <button class="landing-btn primary" type="button" data-open-signin>Sign in to the system</button>
            <a class="landing-btn ghost" href="#announcements">Read announcements</a>
        </div>
    </main>

    <section class="landing-announcements" id="announcements">
        <div class="landing-section-head">
            <h2>Barangay Announcements</h2>
            <span>Latest updates from the barangay hall</span>
        </div>

        <?php if (empty($announcements)): ?>
            <p class="announcement-empty">There is no announcement posted at the moment. Please check again soon.</p>
        <?php else: ?>
            <div class="announcement-grid">
                <?php foreach ($announcements as $announcement): ?>
                    <?php $announcementImage = announcement_image_url($announcement['image']); ?>
                    <article class="announcement-card<?= $announcementImage !== '' ? ' has-photo' : '' ?>">
                        <?php if ($announcementImage !== ''): ?>
                            <div class="announcement-photo">
                                <img src="<?= e($announcementImage) ?>" alt="<?= e($announcement['title']) ?>" loading="lazy">
                            </div>
                        <?php endif; ?>
                        <div class="announcement-body">
                            <span class="announcement-tag tone-<?= e(strtolower($announcement['category'])) ?>"><?= e($announcement['category']) ?></span>
                            <h3><?= e($announcement['title']) ?></h3>
                            <p><?= e($announcement['body']) ?></p>
                            <time><?= e(format_date($announcement['published_at'])) ?></time>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <footer class="landing-footer">
        <span><?= e($regionName) ?> &middot; <?= e($municipalityName) ?>, <?= e($provinceName) ?></span>
    </footer>
</div>

<div class="signin-overlay<?= $panelOpen ?>" id="signinOverlay">
    <div class="signin-card" role="dialog" aria-modal="true" aria-labelledby="signinHeading">
        <button class="signin-close" type="button" data-close-signin aria-label="Close">Close</button>

        <div class="signin-head">
            <?php if ($logoUrl !== ''): ?>
                <img src="<?= e($logoUrl) ?>" alt="<?= e($barangayName) ?> seal">
            <?php endif; ?>
            <div>
                <h2 id="signinHeading">Sign in to continue</h2>
                <p>Enter the credentials issued by the barangay administrator.</p>
            </div>
        </div>

        <?php foreach ($flashMessages as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <form method="post" data-guard>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="landing-btn primary w-100" type="submit" data-loading="Signing in">Sign in</button>
        </form>
    </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
