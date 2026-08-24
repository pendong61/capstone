<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$announcement = announcement_form_defaults();
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_announcement_input();
        $errors = $validation['errors'];

        $upload = handle_announcement_upload($_FILES['image'] ?? [], null);
        $errors = array_merge($errors, $upload['errors']);

        $announcement = merge_form_values($announcement, $validation['data']);
        $announcement['image'] = $upload['image'];

        if (empty($errors)) {
            try {
                $announcement['posted_by'] = auth_id();
                $announcementId = announcement_create($pdo, $announcement);
                audit_log($pdo, 'Announcements', 'Create', 'Posted the announcement ' . $announcement['title'] . ' with record ID ' . $announcementId . '.');
                set_flash('success', 'The announcement was posted successfully.');
                redirect('pages/announcements/index.php');
            } catch (PDOException $exception) {
                $errors[] = 'The announcement could not be saved: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Post announcement';
$pageTitle = 'New Announcement';
$pageCrumb = 'Barangay Announcements';
include APP_ROOT . '/templates/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Please correct the following:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" data-guard>
    <?= csrf_field() ?>
    <?php include __DIR__ . '/_form.php'; ?>
</form>

<?php include APP_ROOT . '/templates/footer.php'; ?>
