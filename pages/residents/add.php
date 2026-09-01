<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$households = household_get_options($pdo);
$residentOptions = resident_get_options($pdo);
$resident = resident_form_defaults();
$errors = [];

if (!empty($_GET['household_id'])) {
    $resident['household_id'] = get_int('household_id');
}

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } else {
        $validation = validate_resident_input($pdo, 0);
        $errors = $validation['errors'];

        $upload = handle_photo_upload($_FILES['photo'] ?? [], null);
        $errors = array_merge($errors, $upload['errors']);
        $validation['data']['photo'] = $upload['photo'];
        $resident = merge_form_values($resident, $validation['data']);
        $resident['household_id'] = $validation['data']['household_id'] ?? 0;

        $fatherId = post_int('father_id');
        $motherId = post_int('mother_id');
        $spouseId = post_int('spouse_id');

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                $residentId = resident_create($pdo, $validation['data']);

                $engine = new FamilyTreeEngine(family_tree_fetch_nodes($pdo), family_tree_fetch_edges($pdo));
                $linkMessages = [];

                $fatherLink = post_value('father_link', 'Parent') === 'Step-Parent' ? 'Step-Parent' : 'Parent';
                $motherLink = post_value('mother_link', 'Parent') === 'Step-Parent' ? 'Step-Parent' : 'Parent';

                foreach ([['id' => $fatherId, 'type' => $fatherLink], ['id' => $motherId, 'type' => $motherLink]] as $link) {
                    if ($link['id'] <= 0) {
                        continue;
                    }
                    $check = analysis_validate_new_relationship($engine, $link['id'], $residentId, $link['type']);
                    if (!empty($check['errors'])) {
                        $linkMessages[] = implode(' ', $check['errors']);
                        continue;
                    }
                    relationship_create($pdo, [
                        'person_id'         => $link['id'],
                        'relative_id'       => $residentId,
                        'relationship_type' => $link['type'],
                        'created_by'        => auth_id(),
                    ]);
                }

                foreach ([$spouseId, post_int('spouse_id_two')] as $partnerId) {
                    if ($partnerId <= 0) {
                        continue;
                    }
                    $check = analysis_validate_new_relationship($engine, $residentId, $partnerId, 'Spouse');
                    if (!empty($check['errors'])) {
                        $linkMessages[] = implode(' ', $check['errors']);
                        continue;
                    }
                    relationship_create($pdo, [
                        'person_id'         => $residentId,
                        'relative_id'       => $partnerId,
                        'relationship_type' => 'Spouse',
                        'created_by'        => auth_id(),
                    ]);
                }

                audit_log($pdo, 'Residents', 'Create', 'Registered resident ' . resident_full_name($validation['data']) . ' with record ID ' . $residentId . '.');
                $pdo->commit();

                set_flash('success', 'The resident record was registered successfully.');
                foreach ($linkMessages as $message) {
                    set_flash('warning', 'Family link skipped: ' . $message);
                }
                redirect('pages/residents/view.php?id=' . $residentId);
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'The record could not be saved: ' . $exception->getMessage();
            }
        }
    }
}

$submitLabel = 'Save resident record';
$showLinkage = true;
$excludeId = 0;

$pageTitle = 'Register Resident';
$pageCrumb = 'Data Entry and Registration';
include APP_ROOT . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="text-muted small">Encode the resident details, or print a blank form for field encoding.</div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/resident_form.php')) ?>" target="_blank">Print blank resident form</a>
        <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/registry_form.php?rows=12')) ?>" target="_blank">Print blank registry form</a>
    </div>
</div>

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
