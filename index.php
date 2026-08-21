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
$barangayName = 'Barangay Datu Usman Mampen';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | <?= e(APP_SHORT_NAME) ?></title>
    <link href="<?= e(url('assets/vendor/bootstrap/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-shell">
    <section class="auth-visual">
        <div>
            <div class="auth-brand-mark">BDPS</div>
            <h1>Barangay Demographic Profiling System</h1>
            <p class="lead-copy">
                A centralized resident registry for <?= e($barangayName) ?> with automated family tree generation,
                relationship analysis, and real time demographic statistics.
            </p>
            <div class="auth-feature-grid">
                <div class="auth-feature">
                    <strong>Automated Family Tree</strong>
                    <span>Recursive tree building from encoded parent, spouse, and sibling links.</span>
                </div>
                <div class="auth-feature">
                    <strong>Relationship Analyzer</strong>
                    <span>Traces kinship between any two residents through the shortest family path.</span>
                </div>
                <div class="auth-feature">
                    <strong>Validation Engine</strong>
                    <span>Detects duplicate entries, age inconsistencies, and circular family records.</span>
                </div>
                <div class="auth-feature">
                    <strong>Live Statistics</strong>
                    <span>Population, education, and employment dashboards refreshed on every entry.</span>
                </div>
            </div>
        </div>
        <div class="small" style="color: rgba(233,244,255,0.5);">
            Republic of the Philippines | City Government of Cotabato
        </div>
    </section>

    <section class="auth-form-panel">
        <div class="auth-form-inner">
            <h2>Sign in to continue</h2>
            <p class="subtitle">Enter the credentials issued by the barangay administrator.</p>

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
                    <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit" data-loading="Signing in">Sign in</button>
            </form>

            <div class="credential-hint">
                Default accounts for testing: administrator <code>admin</code> / <code>admin123</code> and
                encoder <code>encoder</code> / <code>encoder123</code>. Change these passwords after deployment.
            </div>
        </div>
    </section>
</div>
<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
