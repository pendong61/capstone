<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$userId = get_int('id');
$existing = user_find_by_id($pdo, $userId);

if ($existing === null) {
    set_flash('danger', 'The user account was not found.');
    redirect('pages/users/index.php');
}

$user = [
    'username'       => $existing['username'],
    'full_name'      => $existing['full_name'],
    'position'       => $existing['position'],
    'contact_number' => $existing['contact_number'],
    'role'           => $existing['role'],
    'status'         => $existing['status'],
];
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_user_input($pdo, $userId, false);
        $errors = $validation['errors'];
        $user = array_merge($user, array_intersect_key($validation['data'], $user));

        if ($existing['role'] === 'Admin' && $validation['data']['role'] !== 'Admin' && user_count_admins($pdo) <= 1) {
            $errors[] = 'The system must keep at least one active administrator account.';
        }

        if (empty($errors)) {
            try {
                user_update($pdo, $userId, $validation['data']);
                if ($validation['data']['password'] !== '') {
                    user_update_password($pdo, $userId, $validation['data']['password']);
                }
                audit_log($pdo, 'Users', 'Update', 'Updated the account ' . $validation['data']['username'] . '.');
                set_flash('success', 'The user account was updated successfully.');
                redirect('pages/users/index.php');
            } catch (PDOException $exception) {
                $errors[] = 'The account could not be updated: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Update account';
$requirePassword = false;
$pageTitle = 'Edit User Account';
$pageCrumb = 'System Administration';
include APP_ROOT . '/templates/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Please correct the following:</strong>
        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" data-guard>
    <?= csrf_field() ?>
    <?php include __DIR__ . '/_form.php'; ?>
</form>

<?php include APP_ROOT . '/templates/footer.php'; ?>
