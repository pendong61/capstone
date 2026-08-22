<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$puroks = purok_get_options($pdo);
$household = household_form_defaults();
$suggestedNumber = generate_household_number($pdo);
$household['household_number'] = $suggestedNumber;
$errors = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_household_input($pdo, 0);
        $errors = $validation['errors'];
        $household = merge_form_values($household, $validation['data']);
        $household['purok_id'] = $validation['data']['purok_id'] ?? 0;

        if (empty($errors)) {
            try {
                $householdId = household_create($pdo, $validation['data']);
                audit_log($pdo, 'Households', 'Create', 'Registered household ' . $validation['data']['household_number'] . ' for the ' . $validation['data']['family_name'] . ' family.');
                set_flash('success', 'The household was registered successfully. You may now add its members.');
                redirect('pages/households/view.php?id=' . $householdId);
            } catch (PDOException $exception) {
                $errors[] = 'The household could not be saved: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Save household';
$pageTitle = 'Register Household';
$pageCrumb = 'Data Entry and Registration';
include APP_ROOT . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="text-muted small">Register the household unit, or print a blank registry form to bring to the purok.</div>
    <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/registry_form.php?rows=12')) ?>" target="_blank">Print blank registry form</a>
</div>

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
