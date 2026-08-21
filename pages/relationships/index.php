<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$filters = [
    'type'   => get_value('type'),
    'search' => get_value('search'),
];

$page = max(1, get_int('page', 1));
$totalRecords = relationship_count_filtered($pdo, $filters);
$totalPages = max(1, (int) ceil($totalRecords / RECORDS_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * RECORDS_PER_PAGE;

$relationships = relationship_get_filtered($pdo, $filters, RECORDS_PER_PAGE, $offset);
$typeCounts = relationship_count_by_type($pdo);
$unlinked = relationship_residents_without_links($pdo);

$pageTitle = 'Family Relationships';
$pageCrumb = 'Relationship Analysis and Validation';
include APP_ROOT . '/templates/header.php';
?>

<div class="stat-grid">
    <?php
    $typeMap = ['Parent' => 0, 'Spouse' => 0, 'Sibling' => 0];
    foreach ($typeCounts as $row) {
        $typeMap[$row['relationship_type']] = (int) $row['total'];
    }
    ?>
    <div class="stat-tile">
        <div class="label">Parent Links</div>
        <div class="value"><?= format_number($typeMap['Parent']) ?></div>
        <div class="caption">Used to build the family tree</div>
    </div>
    <div class="stat-tile tone-amber">
        <div class="label">Spouse Links</div>
        <div class="value"><?= format_number($typeMap['Spouse']) ?></div>
        <div class="caption">Marriage records encoded</div>
    </div>
    <div class="stat-tile tone-indigo">
        <div class="label">Sibling Links</div>
        <div class="value"><?= format_number($typeMap['Sibling']) ?></div>
        <div class="caption">Manually encoded siblings</div>
    </div>
    <div class="stat-tile tone-rose">
        <div class="label">Residents Without Links</div>
        <div class="value"><?= format_number(count($unlinked)) ?></div>
        <div class="caption">Not yet part of any family tree</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Encoded Relationships</h3>
            <p><?= format_number($totalRecords) ?> relationship record(s). Sibling links are also derived automatically from shared parents.</p>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= e(url('pages/relationships/add.php')) ?>">Add relationship</a>
    </div>

    <div class="panel-body tight">
        <form method="get" class="filter-bar mb-3">
            <div>
                <label class="form-label" for="search">Search resident</label>
                <input type="search" class="form-control" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Name of any side of the link">
            </div>
            <div>
                <label class="form-label" for="type">Relationship type</label>
                <select class="form-select" id="type" name="type">
                    <option value="">All types</option>
                    <?php foreach (RELATIONSHIP_TYPE_OPTIONS as $option): ?>
                        <option value="<?= e($option) ?>" <?= $filters['type'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Apply</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/relationships/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="table-modern">
            <thead>
            <tr>
                <th>Resident</th>
                <th>Relationship</th>
                <th>Related resident</th>
                <th>Notes</th>
                <th>Encoded by</th>
                <th class="text-end">Action</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($relationships)): ?>
                <tr>
                    <td colspan="6">
                        <div class="empty-state">
                            <h4>No relationship has been encoded</h4>
                            <p>Add parent, spouse, or sibling links so the system can generate the family tree automatically.</p>
                            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/relationships/add.php')) ?>">Add relationship</a>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($relationships as $relationship): ?>
                <?php
                $person = [
                    'first_name'  => $relationship['person_first'],
                    'middle_name' => $relationship['person_middle'],
                    'last_name'   => $relationship['person_last'],
                    'suffix'      => $relationship['person_suffix'],
                ];
                $relative = [
                    'first_name'  => $relationship['relative_first'],
                    'middle_name' => $relationship['relative_middle'],
                    'last_name'   => $relationship['relative_last'],
                    'suffix'      => $relationship['relative_suffix'],
                ];
                $verb = match ($relationship['relationship_type']) {
                    'Parent' => 'is the parent of',
                    'Spouse' => 'is married to',
                    default  => 'is the sibling of',
                };
                ?>
                <tr>
                    <td><a href="<?= e(url('pages/residents/view.php?id=' . $relationship['person_id'])) ?>"><?= e(resident_full_name($person)) ?></a></td>
                    <td><span class="badge-soft-accent"><?= e($relationship['relationship_type']) ?></span> <span class="text-muted small"><?= e($verb) ?></span></td>
                    <td><a href="<?= e(url('pages/residents/view.php?id=' . $relationship['relative_id'])) ?>"><?= e(resident_full_name($relative)) ?></a></td>
                    <td class="text-muted small"><?= e($relationship['notes'] ?: '-') ?></td>
                    <td class="text-muted small"><?= e($relationship['encoded_by'] ?: 'System') ?></td>
                    <td class="text-end">
                        <a class="btn btn-danger-soft btn-sm"
                           href="<?= e(url('pages/relationships/delete.php?id=' . $relationship['relationship_id'] . '&token=' . csrf_token())) ?>"
                           data-confirm="Remove this relationship link? The family tree will be rebuilt without it.">Remove</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Showing page <?= (int) $page ?> of <?= (int) $totalPages ?></span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="?<?= e(build_query_string(['page' => $page - 1])) ?>">Previous</a></li>
                    <?php for ($index = max(1, $page - 2); $index <= min($totalPages, $page + 2); $index++): ?>
                        <li class="page-item <?= $index === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e(build_query_string(['page' => $index])) ?>"><?= $index ?></a></li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="?<?= e(build_query_string(['page' => $page + 1])) ?>">Next</a></li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($unlinked)): ?>
    <div class="panel">
        <div class="panel-header">
            <div>
                <h3>Residents Without Family Links</h3>
                <p>These residents are not yet connected to any family tree.</p>
            </div>
        </div>
        <div class="table-wrapper">
            <table class="table-modern">
                <thead><tr><th>Resident</th><th>Age</th><th>Household</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                <?php foreach (array_slice($unlinked, 0, 12) as $resident): ?>
                    <tr>
                        <td><a href="<?= e(url('pages/residents/view.php?id=' . $resident['resident_id'])) ?>"><?= e(resident_full_name($resident)) ?></a></td>
                        <td><?= (int) $resident['age'] ?></td>
                        <td><?= e($resident['household_number'] ?: 'Unassigned') ?></td>
                        <td class="text-end"><a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/relationships/add.php?person_id=' . $resident['resident_id'])) ?>">Link family</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include APP_ROOT . '/templates/footer.php'; ?>
