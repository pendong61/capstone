<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$filters = [
    'module'    => get_value('module'),
    'search'    => get_value('search'),
    'date_from' => get_value('date_from'),
    'date_to'   => get_value('date_to'),
];

$page = max(1, get_int('page', 1));
$perPage = 20;
$totalRecords = audit_log_count_filtered($pdo, $filters);
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$logs = audit_log_get_filtered($pdo, $filters, $perPage, $offset);
$modules = audit_log_modules($pdo);

$pageTitle = 'Audit Trail';
$pageCrumb = 'System Administration';
include APP_ROOT . '/templates/header.php';
?>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>System Audit Trail</h3>
            <p><?= format_number($totalRecords) ?> activity record(s) logged by the system.</p>
        </div>
        <button class="btn btn-outline-line btn-sm no-print" type="button" data-print>Print</button>
    </div>

    <div class="panel-body tight">
        <form method="get" class="filter-bar mb-3">
            <div>
                <label class="form-label" for="search">Search</label>
                <input type="search" class="form-control" id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="User, action, or description">
            </div>
            <div>
                <label class="form-label" for="module">Module</label>
                <select class="form-select" id="module" name="module">
                    <option value="">All modules</option>
                    <?php foreach ($modules as $module): ?>
                        <option value="<?= e($module) ?>" <?= $filters['module'] === $module ? 'selected' : '' ?>><?= e($module) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="date_from">Date from</label>
                <input type="date" class="form-control" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>
            <div>
                <label class="form-label" for="date_to">Date to</label>
                <input type="date" class="form-control" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Apply</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/system/audit.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table class="table-modern">
            <thead><tr><th>Date and time</th><th>User</th><th>Module</th><th>Action</th><th>Description</th><th>IP address</th></tr></thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No activity record matched the filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= e(format_date($log['created_at'], 'M j, Y g:i A')) ?></td>
                    <td><?= e($log['username']) ?></td>
                    <td><span class="badge-soft-info"><?= e($log['module']) ?></span></td>
                    <td><?= e($log['action']) ?></td>
                    <td class="small text-muted"><?= e($log['description']) ?></td>
                    <td class="small text-muted"><?= e($log['ip_address']) ?></td>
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
