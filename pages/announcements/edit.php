<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$announcementId = get_int('id');
$existing = announcement_find_by_id($pdo, $announcementId);

if ($existing === null) {
    set_flash('danger', 'The announcement was not found.');
    redirect('pages/announcements/index.php');
}

$announcement = $existing;
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_announcement_input();
        $errors = $validation['errors'];

        $upload = handle_announcement_upload($_FILES['image'] ?? [], $existing['image']);
        $errors = array_merge($errors, $upload['errors']);

        $image = $upload['image'];
        if (post_value('remove_image') === '1' && $image === $existing['image']) {
            delete_announcement_image($existing['image']);
            $image = null;
        }

        $announcement = merge_form_values($announcement, $validation['data']);
        $announcement['image'] = $image;

        if (empty($errors)) {
            try {
                announcement_update($pdo, $announcementId, $announcement);
                audit_log($pdo, 'Announcements', 'Update', 'Updated the announcement ' . $announcement['title'] . ' with record ID ' . $announcementId . '.');
                set_flash('success', 'The announcement was updated successfully.');
                redirect('pages/announcements/index.php');
            } catch (PDOException $exception) {
                $errors[] = 'The announcement could not be saved: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Save changes';
$pageTitle = 'Edit Announcement';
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
