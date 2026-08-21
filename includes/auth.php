<?php

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        $_SESSION = [];
        session_destroy();
        session_start();
        $_SESSION['flash'][] = ['type' => 'warning', 'message' => 'Your session expired after 30 minutes of inactivity. Please sign in again.'];
    }

    $_SESSION['last_activity'] = time();
}

function auth_attempt_login(PDO $pdo, string $username, string $password): array
{
    $user = user_find_by_username($pdo, $username);

    if ($user === null) {
        return ['success' => false, 'message' => 'The username you entered was not found.'];
    }

    if ($user['status'] !== 'Active') {
        return ['success' => false, 'message' => 'This account has been disabled. Please contact the administrator.'];
    }

    if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'The password you entered is incorrect.'];
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'user_id'   => (int) $user['user_id'],
        'username'  => $user['username'],
        'full_name' => $user['full_name'],
        'position'  => $user['position'],
        'role'      => $user['role'],
    ];
    $_SESSION['last_activity'] = time();

    user_update_last_login($pdo, (int) $user['user_id']);
    audit_log($pdo, 'Authentication', 'Login', $user['full_name'] . ' signed in to the system.');

    return ['success' => true, 'message' => 'Welcome back, ' . $user['full_name'] . '.'];
}

function auth_logout(PDO $pdo): void
{
    if (isset($_SESSION['user'])) {
        audit_log($pdo, 'Authentication', 'Logout', $_SESSION['user']['full_name'] . ' signed out of the system.');
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_id(): int
{
    return (int) ($_SESSION['user']['user_id'] ?? 0);
}

function auth_role(): string
{
    return $_SESSION['user']['role'] ?? '';
}

function auth_is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function auth_is_admin(): bool
{
    return auth_role() === 'Admin';
}

function auth_require_login(): void
{
    if (!auth_is_logged_in()) {
        set_flash('warning', 'Please sign in to continue.');
        redirect('index.php');
    }
}

function auth_require_admin(): void
{
    auth_require_login();
    if (!auth_is_admin()) {
        set_flash('danger', 'Administrator access is required to open that page.');
        redirect('pages/dashboard.php');
    }
}
