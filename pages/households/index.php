<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$filters = [
    'search'   => get_value('search'),
    'purok_id' => get_int('purok_id'),
];

$page = max(1, get_int('page', 1));
$totalRecords = household_count_filtered($pdo, $filters);
$totalPages = max(1, (int) ceil($totalRecords / RECORDS_PER_PAGE));
$page = min($page, $totalPages);
$offset = ($page - 1) * RECORDS_PER_PAGE;

$households = household_get_filtered($pdo, $filters, RECORDS_PER_PAGE, $offset);
$puroks = purok_get_options($pdo);

$pageTitle = 'Household Registry';
$pageCrumb = 'Data Entry and Registration';
include APP_ROOT . '/templates/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Registered Households</h3>
            <p><?= format_number($totalRecords) ?> household unit(s) encoded in the system.</p>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= e(url('pages/households/add.php')) ?>">Register household</a>
    </div>

    <div class="panel-body tight">
        <form method="get" class="filter-bar mb-3">
            <div>
                <label class="form-label" for="search">Search</label>
                <input type="search" class="form-control" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Household number or family name">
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
            <div class="d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Apply</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/households/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="table-modern">
            <thead>
            <tr>
                <th>Household</th>
                <th>Head of the family</th>
                <th>Purok</th>
                <th>Members</th>
                <th>Monthly income</th>
                <th>Ownership</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($households)): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <h4>No household record found</h4>
                            <p>Register the first household unit so residents can be linked to a family.</p>
                            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/households/add.php')) ?>">Register household</a>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
            <?php foreach ($households as $household): ?>
                <tr>
                    <td>
                        <div class="name"><a href="<?= e(url('pages/households/view.php?id=' . $household['household_id'])) ?>"><?= e($household['household_number']) ?></a></div>
                        <div class="meta text-muted small"><?= e($household['family_name']) ?> family</div>
                    </td>
                    <td><?= e($household['head_name'] ?: 'Not assigned') ?></td>
                    <td><?= e($household['purok_name'] ?: '-') ?></td>
                    <td><span class="badge-soft-accent"><?= (int) $household['member_count'] ?> member(s)</span></td>
                    <td><?= e(format_money($household['monthly_income'])) ?></td>
                    <td><?= e($household['house_ownership']) ?></td>
                    <td class="text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/registry_form.php?household_id=' . $household['household_id'])) ?>" target="_blank">Form</a>
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/add.php?household_id=' . $household['household_id'])) ?>">Add member</a>
                            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/households/edit.php?id=' . $household['household_id'])) ?>">Edit</a>
                            <?php if (auth_is_admin()): ?>
                                <a class="btn btn-danger-soft btn-sm"
                                   href="<?= e(url('pages/households/delete.php?id=' . $household['household_id'] . '&token=' . csrf_token())) ?>"
                                   data-confirm="Delete household <?= e($household['household_number']) ?>? Residents will remain but will be unassigned.">Delete</a>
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

<?php include APP_ROOT . '/templates/footer.php'; ?>
