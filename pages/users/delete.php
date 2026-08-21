<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$userId = get_int('id');
$token = get_value('token');

if (!hash_equals(csrf_token(), $token)) {
    set_flash('danger', 'Security token mismatch. The delete request was blocked.');
    redirect('pages/users/index.php');
}

if ($userId === auth_id()) {
    set_flash('danger', 'You cannot delete the account you are currently using.');
    redirect('pages/users/index.php');
}

$user = user_find_by_id($pdo, $userId);

if ($user === null) {
    set_flash('danger', 'The user account was not found.');
    redirect('pages/users/index.php');
}

if ($user['role'] === 'Admin' && user_count_admins($pdo) <= 1) {
    set_flash('danger', 'The system must keep at least one active administrator account.');
    redirect('pages/users/index.php');
}

try {
    user_delete($pdo, $userId);
    audit_log($pdo, 'Users', 'Delete', 'Deleted the account ' . $user['username'] . '.');
    set_flash('success', 'The user account was deleted.');
} catch (PDOException $exception) {
    set_flash('danger', 'The account could not be deleted: ' . $exception->getMessage());
}

redirect('pages/users/index.php');
