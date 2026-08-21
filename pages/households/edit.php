<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$householdId = get_int('id');
$existing = household_find_by_id($pdo, $householdId);

if ($existing === null) {
    set_flash('danger', 'The household record was not found.');
    redirect('pages/households/index.php');
}

$puroks = purok_get_options($pdo);
$household = merge_form_values(household_form_defaults(), $existing);
$household['household_id'] = $householdId;
$suggestedNumber = $existing['household_number'];
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_household_input($pdo, $householdId);
        $errors = $validation['errors'];
        $household = merge_form_values($household, $validation['data']);
        $household['purok_id'] = $validation['data']['purok_id'] ?? 0;

        if (empty($errors)) {
            try {
                household_update($pdo, $householdId, $validation['data']);
                audit_log($pdo, 'Households', 'Update', 'Updated household ' . $validation['data']['household_number'] . '.');
                set_flash('success', 'The household record was updated successfully.');
                redirect('pages/households/view.php?id=' . $householdId);
            } catch (PDOException $exception) {
                $errors[] = 'The household could not be updated: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Update household';
$pageTitle = 'Edit Household';
$pageCrumb = 'Data Entry and Registration';
include APP_ROOT . '/templates/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Please correct the following:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" data-guard>
    <?= csrf_field() ?>
    <?php include __DIR__ . '/_form.php'; ?>
</form>

<?php include APP_ROOT . '/templates/footer.php'; ?>
