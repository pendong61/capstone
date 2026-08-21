<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$engine = family_tree_engine($pdo);
$residents = resident_get_options($pdo);

$personId = is_post() ? post_int('person_id') : get_int('person_id');
$relativeId = is_post() ? post_int('relative_id') : 0;
$type = is_post() ? post_value('relationship_type') : get_value('relationship_type', 'Parent');
$notes = is_post() ? post_value('notes') : '';

$errors = [];
$warnings = [];

if (is_post()) {
    if (!verify_csrf()) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    } elseif ($personId <= 0 || $relativeId <= 0) {
        $errors[] = 'Please select both residents of the relationship.';
    } elseif (!in_array($type, RELATIONSHIP_TYPE_OPTIONS, true)) {
        $errors[] = 'Please select a valid relationship type.';
    } else {
        $validation = analysis_validate_new_relationship($engine, $personId, $relativeId, $type);
        $errors = array_merge($errors, $validation['errors']);
        $warnings = $validation['warnings'];

        $acknowledged = post_checkbox('acknowledge') === 1;

        if (empty($errors) && (empty($warnings) || $acknowledged)) {
            if (relationship_exists($pdo, $personId, $relativeId, $type)) {
                $errors[] = 'This exact relationship record already exists.';
            } else {
                try {
                    relationship_create($pdo, [
                        'person_id'         => $personId,
                        'relative_id'       => $relativeId,
                        'relationship_type' => $type,
                        'notes'             => null_if_blank($notes),
                        'created_by'        => auth_id(),
                    ]);

                    $personName = resident_full_name($engine->person($personId));
                    $relativeName = resident_full_name($engine->person($relativeId));
                    audit_log($pdo, 'Relationships', 'Create', 'Linked ' . $personName . ' as ' . $type . ' of ' . $relativeName . '.');

                    set_flash('success', 'The relationship was recorded and the family tree was rebuilt.');
                    redirect('pages/familytree/index.php?resident_id=' . $personId);
                } catch (PDOException $exception) {
                    $errors[] = 'The relationship could not be saved: ' . $exception->getMessage();
                }
            }
        } elseif (empty($errors) && !empty($warnings) && !$acknowledged) {
            $errors[] = 'Please confirm the advisory findings below before saving the relationship.';
        }
    }
}

$selectedPerson = $personId > 0 ? $engine->person($personId) : null;
$selectedRelative = $relativeId > 0 ? $engine->person($relativeId) : null;

$pageTitle = 'Add Family Relationship';
$pageCrumb = 'Relationship Analysis and Validation';
include APP_ROOT . '/templates/header.php';
?>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Relationship Entry</h3>
                    <p>The statement below is validated before the record is stored.</p>
                </div>
            </div>
            <div class="panel-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <strong>The relationship was rejected:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($warnings)): ?>
                    <div class="alert alert-warning">
                        <strong>Advisory findings:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($warnings as $warning): ?><li><?= e($warning) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" data-guard>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label" for="personSearch">Filter the resident lists</label>
                            <input type="text" class="form-control" id="personSearch" placeholder="Type a family name to filter both lists">
                        </div>

                        <div class="col-md-5">
                            <label class="form-label" for="person_id">Resident</label>
                            <select class="form-select" id="person_id" name="person_id" data-resident-picker="#personSearch" required>
                                <option value="">Select resident</option>
                                <?php foreach ($residents as $option): ?>
                                    <option value="<?= (int) $option['resident_id'] ?>" <?= $personId === (int) $option['resident_id'] ? 'selected' : '' ?>>
                                        <?= e(resident_listing_name($option) . ' (' . (int) $option['age'] . ' yrs)') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label" for="relationship_type">Is the</label>
                            <select class="form-select" id="relationship_type" name="relationship_type" required>
                                <?php foreach (RELATIONSHIP_TYPE_OPTIONS as $option): ?>
                                    <option value="<?= e($option) ?>" <?= $type === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label" for="relative_id">Of resident</label>
                            <select class="form-select" id="relative_id" name="relative_id" data-resident-picker="#personSearch" required>
                                <option value="">Select resident</option>
                                <?php foreach ($residents as $option): ?>
                                    <option value="<?= (int) $option['resident_id'] ?>" <?= $relativeId === (int) $option['resident_id'] ? 'selected' : '' ?>>
                                        <?= e(resident_listing_name($option) . ' (' . (int) $option['age'] . ' yrs)') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="notes">Notes</label>
                            <input type="text" class="form-control" id="notes" name="notes" value="<?= e($notes) ?>" maxlength="180" placeholder="Married 2015, adopted, and other remarks">
                        </div>

                        <?php if (!empty($warnings)): ?>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="acknowledge" name="acknowledge" value="1">
                                    <label class="form-check-label" for="acknowledge">I verified the advisory findings and I want to save this relationship.</label>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="col-12 d-flex gap-2">
                            <button class="btn btn-primary" type="submit" data-loading="Validating">Validate and save</button>
                            <a class="btn btn-outline-line" href="<?= e(url('pages/relationships/index.php')) ?>">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Validation Rules Applied</h3>
                    <p>Every relationship passes through these logical checks.</p>
                </div>
            </div>
            <div class="panel-body">
                <ul class="legend-list mb-0">
                    <li><span>A resident cannot be linked to himself</span><span class="badge-soft-danger">Blocked</span></li>
                    <li><span>A parent must be older than the child</span><span class="badge-soft-danger">Blocked</span></li>
                    <li><span>Minimum parent age gap of <?= (int) MIN_PARENT_AGE_GAP ?> years</span><span class="badge-soft-danger">Blocked</span></li>
                    <li><span>A child cannot have more than two parents</span><span class="badge-soft-danger">Blocked</span></li>
                    <li><span>Circular ancestry is rejected</span><span class="badge-soft-danger">Blocked</span></li>
                    <li><span>Siblings cannot be recorded as spouses</span><span class="badge-soft-danger">Blocked</span></li>
                    <li><span>A minor cannot be recorded as a spouse</span><span class="badge-soft-danger">Blocked</span></li>
                    <li><span>Wide age gaps</span><span class="badge-soft-warning">Advisory</span></li>
                    <li><span>Existing spouse on record</span><span class="badge-soft-warning">Advisory</span></li>
                </ul>
            </div>
        </div>

        <?php if ($selectedPerson !== null && $selectedRelative !== null): ?>
            <div class="panel">
                <div class="panel-header"><div><h3>Statement Preview</h3></div></div>
                <div class="panel-body">
                    <p class="mb-0">
                        <strong><?= e(resident_full_name($selectedPerson)) ?></strong>
                        (<?= (int) $selectedPerson['age'] ?> years old)
                        is the <strong><?= e(strtolower($type)) ?></strong> of
                        <strong><?= e(resident_full_name($selectedRelative)) ?></strong>
                        (<?= (int) $selectedRelative['age'] ?> years old).
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
