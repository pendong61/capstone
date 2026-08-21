<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$keyword = get_value('keyword');
$scope = get_value('scope', 'all');
$relationOf = get_int('relation_of');

$residentResults = [];
$householdResults = [];
$relationResults = [];
$anchorPerson = null;

$engine = family_tree_engine($pdo);

if ($keyword !== '' && in_array($scope, ['all', 'resident'], true)) {
    $residentResults = resident_get_filtered($pdo, ['search' => $keyword], 30, 0);
}

if ($keyword !== '' && in_array($scope, ['all', 'household', 'purok'], true)) {
    $householdFilters = $scope === 'purok' ? ['search' => $keyword] : ['search' => $keyword];
    $householdResults = household_get_filtered($pdo, $householdFilters, 20, 0);
}

if ($keyword !== '' && $scope === 'purok') {
    $residentResults = [];
    foreach (purok_get_options($pdo) as $purok) {
        if (stripos($purok['purok_name'], $keyword) !== false || stripos((string) $purok['sitio'], $keyword) !== false) {
            $residentResults = array_merge($residentResults, resident_get_filtered($pdo, ['purok_id' => (int) $purok['purok_id']], 50, 0));
        }
    }
}

if ($relationOf > 0 && $engine->exists($relationOf)) {
    $anchorPerson = $engine->person($relationOf);
    foreach ($engine->connectedFamily($relationOf) as $memberId) {
        if ($memberId === $relationOf) {
            continue;
        }
        $member = $engine->person($memberId);
        $description = $engine->describeRelationship($memberId, $relationOf);
        $relationResults[] = [
            'resident_id' => $memberId,
            'name'        => resident_full_name($member),
            'sex'         => $member['sex'],
            'age'         => (int) $member['age'],
            'household'   => $member['household_number'],
            'purok'       => $member['purok_name'],
            'label'       => $description['label'],
            'category'    => $description['category'],
            'degree'      => $description['degree'],
        ];
    }
    usort($relationResults, static fn($first, $second) => $first['degree'] <=> $second['degree']);
}

$residentOptions = resident_get_options($pdo);

$pageTitle = 'Profile Search and Retrieval';
$pageCrumb = 'Search';
include APP_ROOT . '/templates/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Search the Registry</h3>
            <p>Search by resident name, household number, purok, or by the family relationship of a resident.</p>
        </div>
    </div>
    <div class="panel-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label" for="keyword">Keyword</label>
                <input type="search" class="form-control" id="keyword" name="keyword" value="<?= e($keyword) ?>" placeholder="Type a name, household number, or purok">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="scope">Search scope</label>
                <select class="form-select" id="scope" name="scope">
                    <option value="all" <?= $scope === 'all' ? 'selected' : '' ?>>All records</option>
                    <option value="resident" <?= $scope === 'resident' ? 'selected' : '' ?>>Resident name</option>
                    <option value="household" <?= $scope === 'household' ? 'selected' : '' ?>>Household number</option>
                    <option value="purok" <?= $scope === 'purok' ? 'selected' : '' ?>>Purok or sitio</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Search</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/residents/search.php')) ?>">Clear</a>
            </div>
        </form>

        <hr class="my-4">

        <form method="get" class="row g-3 align-items-end">
            <input type="hidden" name="scope" value="<?= e($scope) ?>">
            <div class="col-md-4">
                <label class="form-label" for="relativeSearch">Filter the resident list</label>
                <input type="text" class="form-control" id="relativeSearch" placeholder="Type to filter the names below">
            </div>
            <div class="col-md-5">
                <label class="form-label" for="relation_of">Search by relationship of</label>
                <select class="form-select" id="relation_of" name="relation_of" data-resident-picker="#relativeSearch">
                    <option value="">Select a resident</option>
                    <?php foreach ($residentOptions as $option): ?>
                        <option value="<?= (int) $option['resident_id'] ?>" <?= $relationOf === (int) $option['resident_id'] ? 'selected' : '' ?>>
                            <?= e(resident_listing_name($option) . ' (' . (int) $option['age'] . ' yrs)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100" type="submit">Trace relatives</button>
            </div>
        </form>
    </div>
</div>

<?php if ($anchorPerson !== null): ?>
    <div class="panel">
        <div class="panel-header">
            <div>
                <h3>Relatives of <?= e(resident_full_name($anchorPerson)) ?></h3>
                <p><?= count($relationResults) ?> resident(s) are connected to this profile through recorded family links.</p>
            </div>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/familytree/index.php?resident_id=' . $relationOf)) ?>">Open the family tree</a>
        </div>
        <div class="table-wrapper">
            <table class="table-modern">
                <thead><tr><th>Relative</th><th>Relationship</th><th>Type</th><th>Household</th><th>Purok</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                <?php foreach ($relationResults as $relative): ?>
                    <tr>
                        <td>
                            <div class="person-cell">
                                <div class="person-avatar <?= $relative['sex'] === 'Male' ? 'male' : 'female' ?>"><?= e(strtoupper(substr($relative['name'], 0, 2))) ?></div>
                                <div>
                                    <div class="name"><?= e($relative['name']) ?></div>
                                    <div class="meta"><?= e($relative['sex']) ?> | <?= (int) $relative['age'] ?> years old</div>
                                </div>
                            </div>
                        </td>
                        <td><strong><?= e($relative['label']) ?></strong></td>
                        <td><span class="badge-soft-info"><?= e(ucfirst($relative['category'])) ?></span></td>
                        <td><?= e($relative['household'] ?: '-') ?></td>
                        <td><?= e($relative['purok'] ?: '-') ?></td>
                        <td class="text-end"><a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/view.php?id=' . $relative['resident_id'])) ?>">Open profile</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($keyword !== ''): ?>
    <div class="panel">
        <div class="panel-header">
            <div>
                <h3>Resident Matches</h3>
                <p><?= count($residentResults) ?> resident record(s) matched the keyword.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table class="table-modern">
                <thead><tr><th>Resident</th><th>Age</th><th>Household</th><th>Purok</th><th>Work status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                <?php if (empty($residentResults)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No resident matched the keyword.</td></tr>
                <?php endif; ?>
                <?php foreach ($residentResults as $result): ?>
                    <tr>
                        <td>
                            <div class="person-cell">
                                <div class="person-avatar <?= $result['sex'] === 'Male' ? 'male' : 'female' ?>"><?= e(name_initials($result)) ?></div>
                                <div>
                                    <div class="name"><?= e(resident_full_name($result)) ?></div>
                                    <div class="meta"><?= e($result['civil_status']) ?> | <?= e($result['educational_attainment']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= (int) $result['age'] ?></td>
                        <td><?= e($result['household_number'] ?: 'Unassigned') ?></td>
                        <td><?= e($result['purok_name'] ?: '-') ?></td>
                        <td><span class="<?= e(employment_badge_class($result['employment_status'])) ?>"><?= e($result['employment_status']) ?></span></td>
                        <td class="text-end"><a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/view.php?id=' . $result['resident_id'])) ?>">Open profile</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <h3>Household Matches</h3>
                <p><?= count($householdResults) ?> household record(s) matched the keyword.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table class="table-modern">
                <thead><tr><th>Household number</th><th>Family name</th><th>Head</th><th>Purok</th><th>Members</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                <?php if (empty($householdResults)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No household matched the keyword.</td></tr>
                <?php endif; ?>
                <?php foreach ($householdResults as $household): ?>
                    <tr>
                        <td><strong><?= e($household['household_number']) ?></strong></td>
                        <td><?= e($household['family_name']) ?></td>
                        <td><?= e($household['head_name'] ?: 'Not assigned') ?></td>
                        <td><?= e($household['purok_name'] ?: '-') ?></td>
                        <td><?= (int) $household['member_count'] ?></td>
                        <td class="text-end"><a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/households/view.php?id=' . $household['household_id'])) ?>">Open household</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include APP_ROOT . '/templates/footer.php'; ?>
