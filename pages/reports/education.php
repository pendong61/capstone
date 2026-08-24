<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$panel = cache_remember($pdo, 'education', static fn () => [
    'summary'    => stats_population_summary($pdo),
    'education'  => stats_by_education($pdo),
    'groups'     => stats_education_level_groups($pdo),
    'employment' => stats_by_employment($pdo),
    'school'     => stats_school_enrollment($pdo),
    'youth'      => stats_youth_classification($pdo),
    'residents'  => resident_get_filtered($pdo, ['search' => ''], 200, 0),
]);

$summary = $panel['summary'];
$educationData = $panel['education'];
$educationGroups = $panel['groups'];
$employmentData = $panel['employment'];
$schoolData = $panel['school'];
$youthData = $panel['youth'];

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

$groupLabels = [
    'no_education'   => 'No formal education',
    'pre_elementary' => 'Day care and pre-school',
    'elementary'     => 'Elementary level',
    'high_school'    => 'High school level',
    'college'        => 'College level',
    'technical'      => 'Vocational, TESDA, and ALS',
    'post_graduate'  => 'Masteral and doctorate',
];

$groupValues = [];
foreach ($groupLabels as $key => $label) {
    $groupValues[$label] = (int) ($educationGroups[$key] ?? 0);
}

$outOfSchoolYouth = $panel['residents'];
$outOfSchoolList = array_values(array_filter($outOfSchoolYouth, static function ($resident) {
    return $resident['youth_classification'] === 'OSY';
}));

$chartPayload = [
    'employment' => [
        'labels' => array_column($employmentData, 'label'),
        'values' => array_map('intval', array_column($employmentData, 'total')),
    ],
    'education' => [
        'labels' => array_column($educationData, 'label'),
        'values' => array_map('intval', array_column($educationData, 'total')),
    ],
    'education_groups' => [
        'labels' => array_keys($groupValues),
        'values' => array_values($groupValues),
    ],
    'youth' => [
        'labels' => array_map(static fn($row) => YOUTH_CLASSIFICATION_OPTIONS[$row['label']] ?? $row['label'], $youthData),
        'values' => array_map('intval', array_column($youthData, 'total')),
    ],
];

$pageTitle = 'Education and Employment Report';
$pageCrumb = 'Reporting and Statistics';
$useCharts = true;
include APP_ROOT . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="text-muted small">Educational background and work status of <?= format_number($totalPopulation) ?> residents.</div>
    <button class="btn btn-primary btn-sm" type="button" data-print>Print report</button>
</div>

<div class="stat-grid">
    <div class="stat-tile tone-indigo">
        <div class="label">Studying</div>
        <div class="value"><?= e(number_format(percentage($studying, $totalPopulation), 1)) ?>%</div>
        <div class="caption"><?= format_number($studying) ?> resident(s) currently enrolled</div>
    </div>
    <div class="stat-tile">
        <div class="label">With Work</div>
        <div class="value"><?= e(number_format(percentage($employed, $totalPopulation), 1)) ?>%</div>
        <div class="caption"><?= format_number($employed) ?> resident(s) employed or self employed</div>
    </div>
    <div class="stat-tile tone-rose">
        <div class="label">Without Work</div>
        <div class="value"><?= e(number_format(percentage($unemployed, $totalPopulation), 1)) ?>%</div>
        <div class="caption"><?= format_number($unemployed) ?> resident(s) with no work at present</div>
    </div>
    <div class="stat-tile tone-amber">
        <div class="label">Retired</div>
        <div class="value"><?= e(number_format(percentage($retired, $totalPopulation), 1)) ?>%</div>
        <div class="caption"><?= format_number($retired) ?> resident(s) already retired</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Interpretation</h3>
            <p>Automatically generated summary statement of the current registry.</p>
        </div>
    </div>
    <div class="panel-body">
        <p class="mb-0">
            Out of <?= format_number($totalPopulation) ?> registered residents,
            <strong><?= e(number_format(percentage($studying, $totalPopulation), 1)) ?>%</strong> are studying,
            <strong><?= e(number_format(percentage($employed, $totalPopulation), 1)) ?>%</strong> have work,
            <strong><?= e(number_format(percentage($unemployed, $totalPopulation), 1)) ?>%</strong> have no work, and
            <strong><?= e(number_format(percentage($retired, $totalPopulation), 1)) ?>%</strong> are retired.
            The highest educational attainment reached by most residents is
            <strong><?= e($educationData[0]['label'] ?? 'not yet available') ?></strong>
            with <?= format_number($educationData[0]['total'] ?? 0) ?> resident(s).
        </p>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><div><h3>Work Status Distribution</h3></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="employmentChart"></canvas></div></div>
        </div>
        <div class="panel">
            <div class="panel-header"><div><h3>Youth Classification</h3><p>Residents aged 13 to 21 years old.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="youthChart"></canvas></div></div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><div><h3>Educational Level Grouping</h3><p>Residents grouped by the level of education reached.</p></div></div>
            <div class="panel-body"><div class="chart-frame tall"><canvas id="educationGroupChart"></canvas></div></div>
        </div>
    </div>

    <div class="col-12">
        <div class="panel">
            <div class="panel-header"><div><h3>Highest Educational Attainment</h3><p>Complete breakdown following the registry legend.</p></div></div>
            <div class="panel-body"><div class="chart-frame tall"><canvas id="educationChart"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><div><h3>Educational Attainment Table</h3></div></div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead><tr><th>Attainment</th><th>Residents</th><th>Percentage</th><th>Share</th></tr></thead>
                    <tbody>
                    <?php foreach ($educationData as $row): ?>
                        <tr>
                            <td><?= e($row['label']) ?></td>
                            <td><?= format_number($row['total']) ?></td>
                            <td><?= e(number_format(percentage($row['total'], $totalPopulation), 1)) ?>%</td>
                            <td style="min-width: 160px;">
                                <div class="progress-line"><span style="width: <?= e(percentage($row['total'], $totalPopulation)) ?>%"></span></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><div><h3>Enrolled Residents per School</h3></div></div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead><tr><th>School</th><th>Students</th></tr></thead>
                    <tbody>
                    <?php if (empty($schoolData)): ?>
                        <tr><td colspan="2" class="text-center text-muted py-4">No school has been encoded yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($schoolData as $school): ?>
                        <tr><td><?= e($school['label']) ?></td><td><?= format_number($school['total']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header"><div><h3>Out-of-School Youth</h3><p>Residents tagged as OSY in the registry.</p></div></div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead><tr><th>Resident</th><th>Age</th><th>Purok</th></tr></thead>
                    <tbody>
                    <?php if (empty($outOfSchoolList)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No out-of-school youth has been recorded.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($outOfSchoolList as $youth): ?>
                        <tr>
                            <td><a href="<?= e(url('pages/residents/view.php?id=' . $youth['resident_id'])) ?>"><?= e(resident_full_name($youth)) ?></a></td>
                            <td><?= (int) $youth['age'] ?></td>
                            <td><?= e($youth['purok_name'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="chart-data"><?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<?php include APP_ROOT . '/templates/footer.php'; ?>
