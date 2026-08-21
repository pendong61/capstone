<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$engine = family_tree_engine($pdo);
$residents = resident_get_options($pdo);

$firstId = get_int('first_id');
$secondId = get_int('second_id');

$result = null;
$pathSteps = [];
$firstPerson = null;
$secondPerson = null;
$reverseResult = null;

if ($firstId > 0 && $secondId > 0 && $engine->exists($firstId) && $engine->exists($secondId)) {
    $firstPerson = $engine->person($firstId);
    $secondPerson = $engine->person($secondId);
    $result = $engine->describeRelationship($firstId, $secondId);
    $reverseResult = $engine->describeRelationship($secondId, $firstId);
    $path = $engine->shortestPath($firstId, $secondId);
    if ($path !== null) {
        $pathSteps = $engine->describePathSteps($path);
    }
}

$pageTitle = 'Relationship Analyzer';
$pageCrumb = 'Relationship Analysis and Validation';
include APP_ROOT . '/templates/header.php';
?>

<div class="panel no-print">
    <div class="panel-header">
        <div>
            <h3>Trace the Relationship Between Two Residents</h3>
            <p>The system computes the kinship term through the common ancestor and the shortest family path.</p>
        </div>
    </div>
    <div class="panel-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="analyzerSearch">Filter residents</label>
                <input type="text" class="form-control" id="analyzerSearch" placeholder="Type a family name">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="first_id">First resident</label>
                <select class="form-select" id="first_id" name="first_id" data-resident-picker="#analyzerSearch" required>
                    <option value="">Select resident</option>
                    <?php foreach ($residents as $option): ?>
                        <option value="<?= (int) $option['resident_id'] ?>" <?= $firstId === (int) $option['resident_id'] ? 'selected' : '' ?>>
                            <?= e(resident_listing_name($option) . ' (' . (int) $option['age'] . ' yrs)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="second_id">Second resident</label>
                <select class="form-select" id="second_id" name="second_id" data-resident-picker="#analyzerSearch" required>
                    <option value="">Select resident</option>
                    <?php foreach ($residents as $option): ?>
                        <option value="<?= (int) $option['resident_id'] ?>" <?= $secondId === (int) $option['resident_id'] ? 'selected' : '' ?>>
                            <?= e(resident_listing_name($option) . ' (' . (int) $option['age'] . ' yrs)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <button class="btn btn-primary w-100" type="submit">Analyze</button>
            </div>
        </form>
    </div>
</div>

<?php if ($result !== null): ?>
    <div class="result-banner mb-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="small text-uppercase" style="letter-spacing: 0.14em; color: rgba(226,238,250,0.6);">Analysis result</div>
                <div class="result-label"><?= e($result['label']) ?></div>
                <?php if (!empty($result['filipino']) && $result['filipino'] !== $result['label']): ?>
                    <div style="font-size: 1.05rem; color: rgba(226,238,250,0.85); font-weight: 600;"><?= e($result['filipino']) ?></div>
                <?php endif; ?>
                <p>
                    <strong><?= e(resident_full_name($firstPerson)) ?></strong> is the
                    <strong><?= e(strtolower($result['label'])) ?></strong> of
                    <strong><?= e(resident_full_name($secondPerson)) ?></strong>.
                    Reverse relationship: <strong><?= e($reverseResult['label']) ?></strong>
                    <?= !empty($reverseResult['filipino']) && $reverseResult['filipino'] !== $reverseResult['label'] ? '(' . e($reverseResult['filipino']) . ')' : '' ?>.
                </p>
                <p><?= e($result['explanation']) ?></p>
            </div>
            <div class="col-lg-4">
                <div class="d-flex flex-column gap-2">
                    <span class="badge-soft-accent">Category: <?= e(ucfirst($result['category'])) ?></span>
                    <span class="badge-soft-info">Degree of separation: <?= (int) $result['degree'] ?></span>
                    <span class="badge-soft-warning"><?= e(relationship_degree_label(max(0, (int) $result['degree']))) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <h3>Family Path</h3>
                        <p>Shortest chain of recorded relationships connecting the two residents.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <?php if (empty($pathSteps)): ?>
                        <p class="text-muted mb-0">No recorded relationship path connects these two residents.</p>
                    <?php else: ?>
                        <div class="relationship-path">
                            <?php foreach ($pathSteps as $index => $step): ?>
                                <div class="relationship-step">
                                    <small><?= e($step['connection']) ?></small>
                                    <a href="<?= e(url('pages/residents/view.php?id=' . $step['from_id'])) ?>"><?= e($step['from']) ?></a>
                                </div>
                                <span class="path-arrow">to</span>
                                <?php if ($index === count($pathSteps) - 1): ?>
                                    <div class="relationship-step">
                                        <small>End of the path</small>
                                        <a href="<?= e(url('pages/residents/view.php?id=' . $step['to_id'])) ?>"><?= e($step['to']) ?></a>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel">
                <div class="panel-header"><div><h3>Compared Profiles</h3></div></div>
                <div class="panel-body">
                    <?php foreach ([$firstPerson, $secondPerson] as $person): ?>
                        <div class="relative-card">
                            <?= avatar_html($person) ?>
                            <div class="flex-grow-1">
                                <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $person['resident_id'])) ?>"><?= e(resident_full_name($person)) ?></a></div>
                                <div class="meta"><?= e($person['sex']) ?> | <?= (int) $person['age'] ?> years old | <?= e($person['household_number'] ?: 'Unassigned') ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="alert alert-info mb-0 mt-3">
                        The kinship term is derived from the number of generations between each resident and their nearest
                        common ancestor. Marriage links are labelled as relatives by affinity.
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="panel">
        <div class="panel-body">
            <div class="empty-state">
                <h4>Select two residents to analyze</h4>
                <p>The analyzer identifies parents, children, siblings, uncles, aunts, cousins, and relatives by marriage.</p>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include APP_ROOT . '/templates/footer.php'; ?>
