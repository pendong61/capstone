<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$residentId = get_int('id');
$existing = resident_find_by_id($pdo, $residentId);

if ($existing === null) {
    set_flash('danger', 'The resident record was not found.');
    redirect('pages/residents/index.php');
}

$households = household_get_options($pdo);
$residentOptions = resident_get_options($pdo, $residentId);
$resident = merge_form_values(resident_form_defaults(), $existing);
$resident['resident_id'] = $residentId;
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_resident_input($pdo, $residentId);
        $errors = $validation['errors'];

        $currentPhoto = $existing['photo'] ?? null;

        if (post_checkbox('remove_photo') === 1) {
            delete_resident_photo($currentPhoto);
            $currentPhoto = null;
        }

        $upload = handle_photo_upload($_FILES['photo'] ?? [], $currentPhoto);
        $errors = array_merge($errors, $upload['errors']);
        $validation['data']['photo'] = $upload['photo'];
        $resident = merge_form_values($resident, $validation['data']);
        $resident['household_id'] = $validation['data']['household_id'] ?? 0;

        if (empty($errors)) {
            try {
                resident_update($pdo, $residentId, $validation['data']);
                audit_log($pdo, 'Residents', 'Update', 'Updated the record of ' . resident_full_name($validation['data']) . ' with record ID ' . $residentId . '.');
                set_flash('success', 'The resident record was updated successfully.');
                redirect('pages/residents/view.php?id=' . $residentId);
            } catch (PDOException $exception) {
                $errors[] = 'The record could not be updated: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Update resident record';
$showLinkage = false;
$excludeId = $residentId;

$pageTitle = 'Edit Resident Record';
$pageCrumb = 'Data Entry and Registration';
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

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div class="text-muted small">Editing record number <?= (int) $residentId ?> | Encoded by <?= e($existing['encoded_by'] ?: 'system') ?></div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/view.php?id=' . $residentId)) ?>">View profile</a>
        <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/familytree/index.php?resident_id=' . $residentId)) ?>">Family tree</a>
    </div>
</div>

<form method="post" enctype="multipart/form-data" data-guard>
    <?= csrf_field() ?>
    <?php include __DIR__ . '/_form.php'; ?>
</form>

<?php include APP_ROOT . '/templates/footer.php'; ?>
