<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$filters = [
    'search'            => get_value('search'),
    'purok_id'          => get_int('purok_id'),
    'sex'               => get_value('sex'),
    'civil_status'      => get_value('civil_status'),
    'employment_status' => get_value('employment_status'),
    'status'            => get_value('status'),
    'age_min'           => get_value('age_min'),
    'age_max'           => get_value('age_max'),
];

$page = max(1, get_int('page', 1));
$totalRecords = resident_count_filtered($pdo, $filters);
$totalPages = max(1, (int) ceil($totalRecords / RECORDS_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * RECORDS_PER_PAGE;

$residents = resident_get_filtered($pdo, $filters, RECORDS_PER_PAGE, $offset);
$puroks = purok_get_options($pdo);

$pageTitle = 'Resident Registry';
$pageCrumb = 'Data Entry and Registration';
include APP_ROOT . '/templates/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Registered Residents</h3>
            <p><?= format_number($totalRecords) ?> record(s) found in the barangay registry.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/masterlist.php')) ?>">Master list</a>
            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/residents/add.php')) ?>">Register resident</a>
        </div>
    </div>

    <div class="panel-body tight">
        <form method="get" class="filter-bar mb-3">
            <div>
                <label class="form-label" for="search">Search</label>
                <input type="search" class="form-control" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Name, occupation, household">
            </div>
            <div>
                <label class="form-label" for="purok_id">Purok</label>
                <select class="form-select" id="purok_id" name="purok_id">
                    <option value="">All puroks</option>
                    <?php foreach ($puroks as $purok): ?>
                        <option value="<?= (int) $purok['purok_id'] ?>" <?= $filters['purok_id'] === (int) $purok['purok_id'] ? 'selected' : '' ?>><?= e($purok['purok_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="sex">Sex</label>
                <select class="form-select" id="sex" name="sex">
                    <option value="">All</option>
                    <?php foreach (SEX_OPTIONS as $option): ?>
                        <option value="<?= e($option) ?>" <?= $filters['sex'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="civil_status">Civil status</label>
                <select class="form-select" id="civil_status" name="civil_status">
                    <option value="">All</option>
                    <?php foreach (CIVIL_STATUS_OPTIONS as $option): ?>
                        <option value="<?= e($option) ?>" <?= $filters['civil_status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="employment_status">Work status</label>
                <select class="form-select" id="employment_status" name="employment_status">
                    <option value="">All</option>
                    <?php foreach (EMPLOYMENT_STATUS_OPTIONS as $option): ?>
                        <option value="<?= e($option) ?>" <?= $filters['employment_status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="status">Record status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All</option>
                    <?php foreach (RESIDENT_STATUS_OPTIONS as $option): ?>
                        <option value="<?= e($option) ?>" <?= $filters['status'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="age_min">Age from</label>
                <input type="number" min="0" max="120" class="form-control" id="age_min" name="age_min" value="<?= e($filters['age_min']) ?>">
            </div>
            <div>
                <label class="form-label" for="age_max">Age to</label>
                <input type="number" min="0" max="120" class="form-control" id="age_max" name="age_max" value="<?= e($filters['age_max']) ?>">
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Apply</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/residents/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="table-modern">
            <thead>
            <tr>
                <th>Resident</th>
                <th>Age</th>
                <th>Civil status</th>
                <th>Household</th>
                <th>Purok</th>
                <th>Education</th>
                <th>Work status</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($residents)): ?>
                <tr>
                    <td colspan="9">
                        <div class="empty-state">
                            <h4>No resident record matched the filters</h4>
                            <p>Adjust the search filters or register a new resident to populate the registry.</p>
                            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/residents/add.php')) ?>">Register resident</a>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($residents as $resident): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <?= avatar_html($resident) ?>
                            <div>
                                <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $resident['resident_id'])) ?>"><?= e(resident_listing_name($resident)) ?></a></div>
                                <div class="meta"><?= e($resident['sex']) ?> | <?= e($resident['relation_to_head']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= (int) $resident['age'] ?></td>
                    <td><?= e($resident['civil_status']) ?></td>
                    <td><?= e($resident['household_number'] ?: 'Unassigned') ?></td>
                    <td><?= e($resident['purok_name'] ?: '-') ?></td>
                    <td><?= e($resident['educational_attainment']) ?></td>
                    <td><span class="<?= e(employment_badge_class($resident['employment_status'])) ?>"><?= e($resident['employment_status']) ?></span></td>
                    <td><span class="<?= e(status_badge_class($resident['status'])) ?>"><?= e($resident['status']) ?></span></td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/familytree/index.php?resident_id=' . $resident['resident_id'])) ?>">Tree</a>
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/resident_form.php?id=' . $resident['resident_id'])) ?>" target="_blank">Form</a>
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/edit.php?id=' . $resident['resident_id'])) ?>">Edit</a>
                            <?php if (auth_is_admin()): ?>
                                <a class="btn btn-danger-soft btn-sm"
                                   href="<?= e(url('pages/residents/delete.php?id=' . $resident['resident_id'] . '&token=' . csrf_token())) ?>"
                                   data-confirm="Delete the record of <?= e(resident_full_name($resident)) ?>? All linked relationships will also be removed.">Delete</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination-bar">
            <span>Showing page <?= (int) $page ?> of <?= (int) $totalPages ?> | <?= format_number($totalRecords) ?> total records</span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(build_query_string(['page' => $page - 1])) ?>">Previous</a>
                    </li>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($index = $start; $index <= $end; $index++):
                        ?>
                        <li class="page-item <?= $index === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(build_query_string(['page' => $index])) ?>"><?= $index ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(build_query_string(['page' => $page + 1])) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
