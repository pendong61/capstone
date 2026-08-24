<?php
require_once __DIR__ . '/../includes/bootstrap.php';
auth_require_login();

$panel = cache_remember($pdo, 'dashboard', static function () use ($pdo) {
    $engine = family_tree_engine($pdo);

    return [
        'summary'      => stats_population_summary($pdo),
        'sex'          => stats_by_sex($pdo),
        'age'          => stats_age_distribution($pdo),
        'employment'   => stats_by_employment($pdo),
        'purok'        => stats_by_purok($pdo),
        'trend'        => stats_registration_trend($pdo, 12),
        'education'    => stats_education_level_groups($pdo),
        'recent'       => resident_recent($pdo, 6),
        'household'    => stats_average_household_size($pdo),
        'dependency'   => stats_dependency_ratio($pdo),
        'tree'         => $engine->statistics(),
        'issueSummary' => analysis_summarize(analysis_run_full_check($pdo, $engine)),
    ];
});

$summary = $panel['summary'];
$sexData = $panel['sex'];
$ageData = $panel['age'];
$employmentData = $panel['employment'];
$purokData = $panel['purok'];
$trendData = $panel['trend'];
$educationGroups = $panel['education'];
$recentResidents = $panel['recent'];
$averageHouseholdSize = $panel['household'];
$dependency = $panel['dependency'];
$treeStats = $panel['tree'];
$issueSummary = $panel['issueSummary'];

$recentActivity = audit_log_recent($pdo, 7);

$totalPopulation = (int) ($summary['total_population'] ?? 0);
$studying = 0;
$employed = 0;
$unemployed = 0;
$retired = 0;
foreach ($employmentData as $row) {
    $count = (int) $row['total'];
    if ($row['label'] === 'Studying') {
        $studying = $count;
    } elseif ($row['label'] === 'Employed') {
        $employed = $count;
    } elseif ($row['label'] === 'Unemployed') {
        $unemployed = $count;
    } elseif ($row['label'] === 'Retired') {
        $retired = $count;
    }
}

$workingAge = (int) ($dependency['working_age'] ?? 0);
$youngDependents = (int) ($dependency['young_dependents'] ?? 0);
$oldDependents = (int) ($dependency['old_dependents'] ?? 0);
$dependencyRatio = $workingAge > 0 ? round((($youngDependents + $oldDependents) / $workingAge) * 100, 1) : 0;

$chartPayload = [
    'sex' => [
        'labels' => array_column($sexData, 'label'),
        'values' => array_map('intval', array_column($sexData, 'total')),
    ],
    'age_groups' => [
        'labels' => array_column($ageData, 'label'),
        'values' => array_map('intval', array_column($ageData, 'total')),
    ],
    'employment' => [
        'labels' => array_column($employmentData, 'label'),
        'values' => array_map('intval', array_column($employmentData, 'total')),
    ],
    'purok' => [
        'labels' => array_column($purokData, 'label'),
        'male'   => array_map('intval', array_column($purokData, 'male')),
        'female' => array_map('intval', array_column($purokData, 'female')),
    ],
    'trend' => [
        'labels' => array_map(static fn($row) => date('M Y', strtotime($row['period'] . '-01')), $trendData),
        'values' => array_map('intval', array_column($trendData, 'total')),
    ],
];

$pageTitle = 'Dashboard';
$pageCrumb = 'Overview';
$useCharts = true;
include APP_ROOT . '/templates/header.php';
?>

<div class="stat-grid">
    <div class="stat-tile">
        <div class="label">Total Population</div>
        <div class="value"><?= format_number($totalPopulation) ?></div>
        <div class="caption"><?= format_number($summary['total_male'] ?? 0) ?> male | <?= format_number($summary['total_female'] ?? 0) ?> female</div>
    </div>
    <div class="stat-tile tone-indigo">
        <div class="label">Registered Households</div>
        <div class="value"><?= format_number($summary['total_households'] ?? 0) ?></div>
        <div class="caption">Average size of <?= e(number_format($averageHouseholdSize, 2)) ?> members</div>
    </div>
    <div class="stat-tile tone-amber">
        <div class="label">Family Links Encoded</div>
        <div class="value"><?= format_number($summary['total_relationships'] ?? 0) ?></div>
        <div class="caption"><?= format_number($treeStats['family_clusters']) ?> family cluster(s) detected</div>
    </div>
    <div class="stat-tile tone-rose">
        <div class="label">Validation Findings</div>
        <div class="value"><?= format_number($issueSummary['total']) ?></div>
        <div class="caption"><?= format_number($issueSummary['danger']) ?> critical | <?= format_number($issueSummary['warning']) ?> warnings</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Education and Employment Profile</h3>
                    <p>Share of the population that is studying, working, or currently without work.</p>
                </div>
                <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/education.php')) ?>">Full report</a>
            </div>
            <div class="panel-body">
                <div class="row g-4">
                    <div class="col-md-7">
                        <?php
                        $employmentBreakdown = [
                            ['label' => 'Studying', 'value' => $studying, 'tone' => ''],
                            ['label' => 'Employed', 'value' => $employed, 'tone' => 'tone-amber'],
                            ['label' => 'Unemployed', 'value' => $unemployed, 'tone' => 'tone-rose'],
                            ['label' => 'Retired', 'value' => $retired, 'tone' => ''],
                        ];
                        ?>
                        <?php foreach ($employmentBreakdown as $item): ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-semibold"><?= e($item['label']) ?></span>
                                    <span class="text-muted small">
                                        <?= format_number($item['value']) ?> residents |
                                        <strong><?= e(number_format(percentage($item['value'], $totalPopulation), 1)) ?>%</strong>
                                    </span>
                                </div>
                                <div class="progress-line <?= e($item['tone']) ?>">
                                    <span style="width: <?= e(percentage($item['value'], $totalPopulation)) ?>%"></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div class="alert alert-info mb-0 mt-4">
                            <?= e(number_format(percentage($studying, $totalPopulation), 1)) ?>% of the residents are studying,
                            <?= e(number_format(percentage($employed, $totalPopulation), 1)) ?>% are working, and
                            <?= e(number_format(percentage($unemployed, $totalPopulation), 1)) ?>% have no work at present.
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="chart-frame"><canvas id="employmentChart"></canvas></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Population per Purok</h3>
                    <p>Distribution of residents across every purok of the barangay.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-frame"><canvas id="purokChart"></canvas></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Registration Trend</h3>
                    <p>Residents encoded in the last twelve months.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-frame"><canvas id="trendChart"></canvas></div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Sex Distribution</h3>
                    <p>Gender ratio of the active population.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-frame" style="height: 240px;"><canvas id="sexChart"></canvas></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Key Indicators</h3>
                    <p>Computed from the current registry.</p>
                </div>
            </div>
            <div class="panel-body">
                <ul class="legend-list">
                    <li><span>Minors below 18</span><strong><?= format_number($summary['total_minors'] ?? 0) ?></strong></li>
                    <li><span>Youth aged 15 to 30</span><strong><?= format_number($summary['total_youth'] ?? 0) ?></strong></li>
                    <li><span>Senior citizens</span><strong><?= format_number($summary['total_seniors'] ?? 0) ?></strong></li>
                    <li><span>Registered voters</span><strong><?= format_number($summary['total_voters'] ?? 0) ?></strong></li>
                    <li><span>Persons with disability</span><strong><?= format_number($summary['total_pwd'] ?? 0) ?></strong></li>
                    <li><span>4Ps beneficiaries</span><strong><?= format_number($summary['total_fourps'] ?? 0) ?></strong></li>
                    <li><span>Dependency ratio</span><strong><?= e($dependencyRatio) ?>%</strong></li>
                    <li><span>Average family income</span><strong><?= e(format_money($summary['average_income'] ?? 0)) ?></strong></li>
                </ul>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Age Distribution</h3>
                    <p>Residents grouped by age bracket.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-frame" style="height: 280px;"><canvas id="ageChart"></canvas></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Recently Registered Residents</h3>
                    <p>The latest entries encoded into the registry.</p>
                </div>
                <a class="btn btn-primary btn-sm" href="<?= e(url('pages/residents/add.php')) ?>">Register resident</a>
            </div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead>
                    <tr>
                        <th>Resident</th>
                        <th>Household</th>
                        <th>Purok</th>
                        <th>Encoded</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentResidents)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No resident has been registered yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentResidents as $resident): ?>
                        <tr>
                            <td>
                                <div class="person-cell">
                                    <?= avatar_html($resident) ?>
                                    <div>
                                        <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $resident['resident_id'])) ?>"><?= e(resident_full_name($resident)) ?></a></div>
                                        <div class="meta"><?= e($resident['sex']) ?> | <?= (int) $resident['age'] ?> years old</div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($resident['household_number'] ?: 'Unassigned') ?></td>
                            <td><?= e($resident['purok_name'] ?: '-') ?></td>
                            <td><?= e(format_date($resident['created_at'], 'M j, Y')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>System Activity</h3>
                    <p>Latest actions recorded in the audit trail.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="timeline">
                    <?php if (empty($recentActivity)): ?>
                        <p class="text-muted small mb-0">No activity has been logged yet.</p>
                    <?php endif; ?>
                    <?php foreach ($recentActivity as $activity): ?>
                        <div class="timeline-item">
                            <strong><?= e($activity['action']) ?> | <?= e($activity['module']) ?></strong>
                            <span><?= e($activity['description']) ?></span>
                            <span><?= e($activity['username']) ?> | <?= e(format_date($activity['created_at'], 'M j, Y g:i A')) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="chart-data"><?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<?php include APP_ROOT . '/templates/footer.php'; ?>
