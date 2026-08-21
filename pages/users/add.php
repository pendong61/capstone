<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$user = [
    'username'       => '',
    'full_name'      => '',
    'position'       => '',
    'contact_number' => '',
    'role'           => 'Encoder',
    'status'         => 'Active',
];
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_user_input($pdo, 0, true);
        $errors = $validation['errors'];
        $user = array_merge($user, array_intersect_key($validation['data'], $user));

        if (empty($errors)) {
            try {
                $userId = user_create($pdo, $validation['data']);
                audit_log($pdo, 'Users', 'Create', 'Created the ' . $validation['data']['role'] . ' account ' . $validation['data']['username'] . '.');
                set_flash('success', 'The user account was created successfully.');
                redirect('pages/users/index.php');
            } catch (PDOException $exception) {
                $errors[] = 'The account could not be created: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Create account';
$requirePassword = true;
$pageTitle = 'Add User Account';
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
