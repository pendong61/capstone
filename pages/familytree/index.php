<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$engine = family_tree_engine($pdo);
$residents = resident_get_options($pdo);
$rootCandidates = family_tree_root_candidates($pdo);

$residentId = get_int('resident_id');
$mode = get_value('mode', 'clan');

if ($residentId <= 0 && !empty($rootCandidates)) {
    $residentId = (int) $rootCandidates[0]['resident_id'];
}

$selected = $residentId > 0 ? $engine->person($residentId) : null;
$treeData = null;
$summary = ['members' => 0, 'generations' => 0, 'male' => 0, 'female' => 0, 'living' => 0];
$rootPerson = null;

if ($selected !== null) {
    $summary = $engine->treeSummary($residentId);

    if ($mode === 'ancestors') {
        $treeData = $engine->buildAncestorTree($residentId, 5);
        $rootPerson = $selected;
    } elseif ($mode === 'descendants') {
        $treeData = $engine->buildDescendantTree($residentId, 8);
        $rootPerson = $selected;
    } else {
        $rootId = $engine->primaryRoot($residentId);
        $rootPerson = $engine->person($rootId);
        $treeData = $engine->buildDescendantTree($rootId, 8);
    }

    if ($treeData !== null) {
        $treeData = $engine->labelTree($treeData, $residentId);
    }
}

$modeLabels = [
    'clan'        => 'Whole clan tree',
    'descendants' => 'Descendants only',
    'ancestors'   => 'Ancestors only',
];

$modeDescriptions = [
    'clan'        => 'Complete clan generated from the eldest traceable ancestor.',
    'descendants' => 'Descendants of the selected resident.',
    'ancestors'   => 'Ancestors of the selected resident.',
];

$inlineScript = '';
if ($treeData !== null) {
    $inlineScript = "document.addEventListener('DOMContentLoaded', function () {"
        . "var holder = document.getElementById('tree-data');"
        . "if (!holder) { return; }"
        . "var data = JSON.parse(holder.textContent);"
        . "FamilyTree.render('treeCanvas', data, { profileUrl: '" . url('pages/residents/view.php?id=') . "', mode: '" . ($mode === 'ancestors' ? 'ancestors' : 'descendants') . "', focusId: " . (int) $residentId . " });"
        . "});";
}

$pageTitle = 'Automated Family Tree';
$pageCrumb = 'Family Tree Generation';
$useTree = true;
include APP_ROOT . '/templates/header.php';
?>

<div class="panel no-print">
    <div class="panel-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="treeSearch">Filter residents</label>
                <input type="text" class="form-control" id="treeSearch" placeholder="Type a family name">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="resident_id">Resident</label>
                <select class="form-select" id="resident_id" name="resident_id" data-resident-picker="#treeSearch">
                    <?php foreach ($residents as $option): ?>
                        <option value="<?= (int) $option['resident_id'] ?>" <?= $residentId === (int) $option['resident_id'] ? 'selected' : '' ?>>
                            <?= e(resident_listing_name($option) . ' (' . (int) $option['age'] . ' yrs)') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="mode">Tree view</label>
                <select class="form-select" id="mode" name="mode">
                    <?php foreach ($modeLabels as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $mode === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary w-100" type="submit">Generate</button>
                <button class="btn btn-outline-line" type="button" data-print>Print</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selected === null): ?>
    <div class="panel">
        <div class="panel-body">
            <div class="empty-state">
                <h4>No family tree can be generated yet</h4>
                <p>Register residents and encode their parent or spouse relationships so the system can build the tree automatically.</p>
                <a class="btn btn-primary btn-sm" href="<?= e(url('pages/relationships/add.php')) ?>">Encode a relationship</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="stat-grid">
        <div class="stat-tile">
            <div class="label">Family Members</div>
            <div class="value"><?= format_number($summary['members']) ?></div>
            <div class="caption">Connected to <?= e(resident_full_name($selected)) ?></div>
        </div>
        <div class="stat-tile tone-indigo">
            <div class="label">Generations</div>
            <div class="value"><?= format_number($summary['generations']) ?></div>
            <div class="caption">Depth of the generated tree</div>
        </div>
        <div class="stat-tile tone-amber">
            <div class="label">Male and Female</div>
            <div class="value"><?= format_number($summary['male']) ?> / <?= format_number($summary['female']) ?></div>
            <div class="caption">Composition of the family</div>
        </div>
        <div class="stat-tile tone-rose">
            <div class="label">Traced Root</div>
            <div class="value value-text"><?= e($rootPerson ? resident_full_name($rootPerson) : '-') ?></div>
            <div class="caption">Eldest recorded ancestor of the line</div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <h3>Family Tree Diagram</h3>
                <p><?= e($modeDescriptions[$mode] ?? '') ?> Move the diagram by dragging it, by sliding two fingers on the trackpad, by clicking the arrow pad, or by pressing the arrow keys while the pointer is over the diagram. Hold Shift with an arrow key to move farther. Press plus or minus to zoom and zero to fit everyone, or use the buttons above. Click a card to open the profile.</p>
            </div>
            <a class="btn btn-outline-line btn-sm no-print" href="<?= e(url('pages/residents/view.php?id=' . $residentId)) ?>">Open profile</a>
        </div>
        <div class="panel-body">
            <div class="tree-canvas-wrapper">
                <div class="tree-toolbar no-print">
                    <button type="button" id="treeZoomIn">Zoom in</button>
                    <button type="button" id="treeZoomOut">Zoom out</button>
                    <button type="button" id="treeFit">Fit all</button>
                    <button type="button" id="treeReset">Reset</button>
                </div>
                <div class="tree-pad no-print">
                    <button type="button" id="treePanUp" aria-label="Move up">&#9650;</button>
                    <div>
                        <button type="button" id="treePanLeft" aria-label="Move left">&#9664;</button>
                        <button type="button" id="treePanRight" aria-label="Move right">&#9654;</button>
                    </div>
                    <button type="button" id="treePanDown" aria-label="Move down">&#9660;</button>
                </div>
                <div class="tree-legend">
                    <span class="legend-dot" style="background: #1d4ed8;"></span> Male
                    <span class="legend-dot ms-3" style="background: #b23a5f;"></span> Female
                    <span class="legend-dot ms-3" style="background: #b8860f;"></span> First marriage
                    <span class="legend-dot ms-3" style="background: #0e7490;"></span> Second marriage
                    <span class="legend-dot ms-3" style="background: #b23a5f;"></span> Third marriage
                    <span class="legend-dot ms-3" style="background: #7c3aed;"></span> Step relationship
                    <span class="ms-3">Each card shows its relationship to <strong><?= e(resident_full_name($selected)) ?></strong></span>
                </div>
                <div id="treeCanvas" style="min-height: 540px;"></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <h3>Clan Founders Detected</h3>
                        <p>Residents without a recorded parent but with recorded children.</p>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table class="table-modern">
                        <thead><tr><th>Founder</th><th>Age</th><th>Children</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        <?php if (empty($rootCandidates)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No clan founder has been detected yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach (array_slice($rootCandidates, 0, 10) as $candidate): ?>
                            <tr>
                                <td><?= e(resident_full_name($candidate)) ?></td>
                                <td><?= (int) $candidate['age'] ?></td>
                                <td><span class="badge-soft-accent"><?= (int) $candidate['child_count'] ?></span></td>
                                <td class="text-end">
                                    <a class="btn btn-outline-line btn-sm" href="?resident_id=<?= (int) $candidate['resident_id'] ?>&amp;mode=descendants">Generate tree</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <h3>How the Tree is Generated</h3>
                        <p>Algorithm applied by the system on every request.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <ol class="small text-muted mb-0" style="line-height: 1.9;">
                        <li>All residents and relationship records are loaded into an adjacency graph in memory.</li>
                        <li>The parent links are indexed in both directions so parents and children can be traversed.</li>
                        <li>A breadth first search walks up the parent links to locate the eldest traceable ancestor of the selected resident.</li>
                        <li>A recursive depth first traversal expands the descendants of that ancestor, attaching each spouse to the couple level.</li>
                        <li>Every visited resident is marked so a circular record can never create an infinite loop.</li>
                        <li>The resulting structure is converted to a positioned diagram and drawn as a scalable vector graphic.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="tree-data"><?= json_encode($treeData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>

<?php include APP_ROOT . '/templates/footer.php'; ?>
