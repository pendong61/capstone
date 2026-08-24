<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$panel = cache_remember($pdo, 'validation', static function () use ($pdo) {
    $engine = family_tree_engine($pdo);

    return [
        'issues' => analysis_run_full_check($pdo, $engine),
        'graph'  => $engine->statistics(),
    ];
});

$issues = $panel['issues'];
$graphStats = $panel['graph'];
$summary = analysis_summarize($issues);

$severityFilter = get_value('severity');
$typeFilter = get_value('type');

$types = [];
foreach ($issues as $issue) {
    $types[$issue['type']] = true;
}
ksort($types);

$filteredIssues = array_values(array_filter($issues, static function ($issue) use ($severityFilter, $typeFilter) {
    if ($severityFilter !== '' && $issue['severity'] !== $severityFilter) {
        return false;
    }
    if ($typeFilter !== '' && $issue['type'] !== $typeFilter) {
        return false;
    }
    return true;
}));

$pageTitle = 'Data Validation Report';
$pageCrumb = 'Relationship Analysis and Validation';
include APP_ROOT . '/templates/header.php';
?>

<div class="stat-grid">
    <div class="stat-tile tone-rose">
        <div class="label">Critical Findings</div>
        <div class="value"><?= format_number($summary['danger']) ?></div>
        <div class="caption">Logical errors that must be corrected</div>
    </div>
    <div class="stat-tile tone-amber">
        <div class="label">Warnings</div>
        <div class="value"><?= format_number($summary['warning']) ?></div>
        <div class="caption">Records that need verification</div>
    </div>
    <div class="stat-tile tone-indigo">
        <div class="label">Advisories</div>
        <div class="value"><?= format_number($summary['info']) ?></div>
        <div class="caption">Incomplete or unlinked records</div>
    </div>
    <div class="stat-tile">
        <div class="label">Linked Residents</div>
        <div class="value"><?= format_number($graphStats['total_people'] - $graphStats['isolated']) ?></div>
        <div class="caption"><?= format_number($graphStats['isolated']) ?> resident(s) still isolated</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Integrity Findings</h3>
            <p>The validation engine re-examines every resident, household, and relationship record on each run.</p>
        </div>
        <button class="btn btn-outline-line btn-sm no-print" type="button" data-print>Print report</button>
    </div>
    <div class="panel-body">
        <form method="get" class="filter-bar mb-4">
            <div>
                <label class="form-label" for="severity">Severity</label>
                <select class="form-select" id="severity" name="severity">
                    <option value="">All severities</option>
                    <option value="danger" <?= $severityFilter === 'danger' ? 'selected' : '' ?>>Critical</option>
                    <option value="warning" <?= $severityFilter === 'warning' ? 'selected' : '' ?>>Warning</option>
                    <option value="info" <?= $severityFilter === 'info' ? 'selected' : '' ?>>Advisory</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="type">Finding type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">All types</option>
                    <?php foreach (array_keys($types) as $type): ?>
                        <option value="<?= e($type) ?>" <?= $typeFilter === $type ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $type))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Filter</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/familytree/validation.php')) ?>">Reset</a>
            </div>
        </form>

        <?php if (empty($filteredIssues)): ?>
            <div class="empty-state">
                <h4>No finding for the selected filter</h4>
                <p>The relationship records currently satisfy every validation rule of the system.</p>
            </div>
        <?php endif; ?>

        <?php foreach ($filteredIssues as $issue): ?>
            <div class="issue-item severity-<?= e($issue['severity']) ?>">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                    <div>
                        <h5><?= e($issue['title']) ?></h5>
                        <p><?= e($issue['detail']) ?></p>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge-soft-<?= $issue['severity'] === 'danger' ? 'danger' : ($issue['severity'] === 'warning' ? 'warning' : 'info') ?>">
                            <?= e(ucwords(str_replace('_', ' ', $issue['type']))) ?>
                        </span>
                        <?php if (!empty($issue['resident_id'])): ?>
                            <a class="btn btn-outline-line btn-sm no-print" href="<?= e(url('pages/residents/view.php?id=' . $issue['resident_id'])) ?>">Open record</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Relationship Graph Health</h3>
            <p>Structural summary of the encoded family network.</p>
        </div>
    </div>
    <div class="panel-body">
        <div class="detail-grid">
            <div class="detail-item"><div class="detail-label">Residents in the graph</div><div class="detail-value"><?= format_number($graphStats['total_people']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Residents with parents</div><div class="detail-value"><?= format_number($graphStats['with_parents']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Residents with a spouse</div><div class="detail-value"><?= format_number($graphStats['with_spouse']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Family clusters</div><div class="detail-value"><?= format_number($graphStats['family_clusters']) ?></div></div>
            <div class="detail-item"><div class="detail-label">Largest family cluster</div><div class="detail-value"><?= format_number($graphStats['largest_family']) ?> members</div></div>
            <div class="detail-item"><div class="detail-label">Isolated residents</div><div class="detail-value"><?= format_number($graphStats['isolated']) ?></div></div>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
