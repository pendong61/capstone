<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$filters = [
    'purok_id'          => get_int('purok_id'),
    'sex'               => get_value('sex'),
    'employment_status' => get_value('employment_status'),
    'status'            => get_value('status', 'Active'),
    'search'            => get_value('search'),
];

if (get_value('export') === 'csv') {
    $rows = resident_export_filtered($pdo, $filters);
    audit_log($pdo, 'Reports', 'Export', 'Exported the resident master list with ' . count($rows) . ' record(s).');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=barangay_master_list_' . date('Y_m_d') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, [
        'Record ID', 'Last Name', 'First Name', 'Middle Name', 'Suffix', 'Sex', 'Birthdate', 'Age',
        'Civil Status', 'Relation to Head', 'Educational Attainment', 'School', 'Occupation',
        'Work Status', 'Youth Classification', 'Contact Number', 'Record Status', 'Household Number', 'Purok',
    ]);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['resident_id'],
            $row['last_name'],
            $row['first_name'],
            $row['middle_name'],
            $row['suffix'],
            $row['sex'],
            $row['birthdate'],
            $row['age'],
            $row['civil_status'],
            $row['relation_to_head'],
            $row['educational_attainment'],
            $row['school_name'],
            $row['occupation'],
            $row['employment_status'],
            $row['youth_classification'],
            $row['contact_number'],
            $row['status'],
            $row['household_number'],
            $row['purok_name'],
        ]);
    }

    fclose($output);
    exit;
}

$residents = resident_export_filtered($pdo, $filters);
$puroks = purok_get_options($pdo);
$reportSettings = settings_get_all($pdo);

$pageTitle = 'Resident Master List';
$pageCrumb = 'Reporting and Statistics';
include APP_ROOT . '/templates/header.php';
?>

<div class="panel no-print">
    <div class="panel-header">
        <div>
            <h3>Master List Filter</h3>
            <p><?= format_number(count($residents)) ?> record(s) included in the current list.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-line btn-sm" href="?<?= e(build_query_string(['export' => 'csv'])) ?>">Export to CSV</a>
            <button class="btn btn-primary btn-sm" type="button" data-print>Print list</button>
        </div>
    </div>
    <div class="panel-body">
        <form method="get" class="filter-bar">
            <div>
                <label class="form-label" for="search">Search</label>
                <input type="search" class="form-control" id="search" name="search" value="<?= e($filters['search']) ?>">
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
            <div class="d-flex gap-2">
                <button class="btn btn-dark-soft w-100" type="submit">Apply</button>
                <a class="btn btn-outline-line" href="<?= e(url('pages/reports/masterlist.php')) ?>">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Registry of Barangay Inhabitants</h3>
            <p><?= e($reportSettings['region_name'] ?? 'Republic of the Philippines') ?> | <?= e($reportSettings['city_name'] ?? '') ?> | <?= e($reportSettings['barangay_name'] ?? '') ?><?= !empty($reportSettings['province_name']) ? ' | ' . e($reportSettings['province_name']) : '' ?></p>
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table-modern">
            <thead>
            <tr>
                <th>Number</th>
                <th>Name</th>
                <th>Relation to head</th>
                <th>Sex</th>
                <th>Birthday</th>
                <th>Age</th>
                <th>Civil status</th>
                <th>Highest educational attainment</th>
                <th>Profession or nature of work</th>
                <th>Name of school</th>
                <th>Household</th>
                <th>Purok</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($residents)): ?>
                <tr><td colspan="12" class="text-center text-muted py-4">No resident matched the selected filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($residents as $index => $resident): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><strong><?= e(resident_listing_name($resident)) ?></strong></td>
                    <td><?= e($resident['relation_to_head']) ?></td>
                    <td><?= e(substr($resident['sex'], 0, 1)) ?></td>
                    <td><?= e(format_date($resident['birthdate'], 'm/d/Y')) ?></td>
                    <td><?= (int) $resident['age'] ?></td>
                    <td><?= e(substr($resident['civil_status'], 0, 1)) ?></td>
                    <td><?= e($resident['educational_attainment']) ?></td>
                    <td><?= e($resident['occupation'] ?: '-') ?></td>
                    <td><?= e($resident['school_name'] ?: '-') ?></td>
                    <td><?= e($resident['household_number'] ?: '-') ?></td>
                    <td><?= e($resident['purok_name'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="panel-body">
        <div class="row g-4 mt-1">
            <div class="col-md-6">
                <div class="detail-label">Prepared by</div>
                <div style="border-bottom: 1px solid var(--line); height: 42px;"></div>
                <div class="small text-muted mt-1"><?= e(auth_user()['full_name']) ?> | <?= e(auth_user()['position'] ?: auth_user()['role']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="detail-label">Verified by</div>
                <div style="border-bottom: 1px solid var(--line); height: 42px;"></div>
                <div class="small text-muted mt-1">Barangay Kagawad</div>
            </div>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
