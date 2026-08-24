<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$panel = cache_remember($pdo, 'reports', static fn () => [
    'summary'      => stats_population_summary($pdo),
    'sex'          => stats_by_sex($pdo),
    'civil'        => stats_by_civil_status($pdo),
    'age'          => stats_age_distribution($pdo),
    'purok'        => stats_by_purok($pdo),
    'occupation'   => stats_top_occupations($pdo, 10),
    'sizes'        => stats_household_size_distribution($pdo),
    'income'       => stats_income_brackets($pdo),
    'sectors'      => stats_special_sectors($pdo),
    'youth'        => stats_youth_classification($pdo),
    'relationship' => relationship_count_by_type($pdo),
]);

$summary = $panel['summary'];
$sexData = $panel['sex'];
$civilStatusData = $panel['civil'];
$ageData = $panel['age'];
$purokData = $panel['purok'];
$occupationData = $panel['occupation'];
$householdSizes = $panel['sizes'];
$incomeBrackets = $panel['income'];
$specialSectors = $panel['sectors'];
$youthData = $panel['youth'];
$relationshipTypes = $panel['relationship'];

$totalPopulation = (int) ($summary['total_population'] ?? 0);

$chartPayload = [
    'sex' => [
        'labels' => array_column($sexData, 'label'),
        'values' => array_map('intval', array_column($sexData, 'total')),
    ],
    'civil_status' => [
        'labels' => array_column($civilStatusData, 'label'),
        'values' => array_map('intval', array_column($civilStatusData, 'total')),
    ],
    'pyramid' => [
        'labels' => array_column($ageData, 'label'),
        'male'   => array_map('intval', array_column($ageData, 'male')),
        'female' => array_map('intval', array_column($ageData, 'female')),
    ],
    'purok' => [
        'labels' => array_column($purokData, 'label'),
        'male'   => array_map('intval', array_column($purokData, 'male')),
        'female' => array_map('intval', array_column($purokData, 'female')),
    ],
    'occupations' => [
        'labels' => array_column($occupationData, 'label'),
        'values' => array_map('intval', array_column($occupationData, 'total')),
    ],
    'household_size' => [
        'labels' => array_map(static fn($row) => $row['label'] . ' member(s)', $householdSizes),
        'values' => array_map('intval', array_column($householdSizes, 'total')),
    ],
    'income' => [
        'labels' => ['Below 10,000', '10,000 to 19,999', '20,000 to 39,999', '40,000 and above'],
        'values' => [
            (int) ($incomeBrackets['below_10k'] ?? 0),
            (int) ($incomeBrackets['from_10k_to_20k'] ?? 0),
            (int) ($incomeBrackets['from_20k_to_40k'] ?? 0),
            (int) ($incomeBrackets['above_40k'] ?? 0),
        ],
    ],
    'youth' => [
        'labels' => array_map(static fn($row) => YOUTH_CLASSIFICATION_OPTIONS[$row['label']] ?? $row['label'], $youthData),
        'values' => array_map('intval', array_column($youthData, 'total')),
    ],
    'relationship_types' => [
        'labels' => array_column($relationshipTypes, 'relationship_type'),
        'values' => array_map('intval', array_column($relationshipTypes, 'total')),
    ],
];

$pageTitle = 'Statistical Reports';
$pageCrumb = 'Reporting and Statistics';
$useCharts = true;
include APP_ROOT . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="text-muted small">Population report generated on <?= e(date('F j, Y g:i A')) ?></div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/education.php')) ?>">Education and work report</a>
        <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/masterlist.php')) ?>">Master list</a>
        <button class="btn btn-primary btn-sm" type="button" data-print>Print report</button>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-tile">
        <div class="label">Total Population</div>
        <div class="value"><?= format_number($totalPopulation) ?></div>
        <div class="caption">Active resident records</div>
    </div>
    <div class="stat-tile tone-indigo">
        <div class="label">Male Residents</div>
        <div class="value"><?= format_number($summary['total_male'] ?? 0) ?></div>
        <div class="caption"><?= e(number_format(percentage($summary['total_male'] ?? 0, $totalPopulation), 1)) ?>% of the population</div>
    </div>
    <div class="stat-tile tone-rose">
        <div class="label">Female Residents</div>
        <div class="value"><?= format_number($summary['total_female'] ?? 0) ?></div>
        <div class="caption"><?= e(number_format(percentage($summary['total_female'] ?? 0, $totalPopulation), 1)) ?>% of the population</div>
    </div>
    <div class="stat-tile tone-amber">
        <div class="label">Households</div>
        <div class="value"><?= format_number($summary['total_households'] ?? 0) ?></div>
        <div class="caption">Across <?= format_number($summary['total_puroks'] ?? 0) ?> puroks</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><div><h3>Population Pyramid</h3><p>Age bracket distribution by sex.</p></div></div>
            <div class="panel-body"><div class="chart-frame tall"><canvas id="pyramidChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><div><h3>Sex Distribution</h3><p>Gender ratio of the barangay.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="sexChart"></canvas></div></div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><div><h3>Civil Status</h3><p>Breakdown of the civil status of residents.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="civilStatusChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><div><h3>Population per Purok</h3><p>Male and female residents in every purok.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="purokChart"></canvas></div></div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-header"><div><h3>Top Occupations</h3><p>Most common livelihood of the residents.</p></div></div>
            <div class="panel-body"><div class="chart-frame tall"><canvas id="occupationChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-header"><div><h3>Household Size</h3><p>Number of households per family size.</p></div></div>
            <div class="panel-body"><div class="chart-frame tall"><canvas id="householdSizeChart"></canvas></div></div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-header"><div><h3>Family Income Bracket</h3><p>Monthly income of the households.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="incomeChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-header"><div><h3>Youth Classification</h3><p>Residents aged 13 to 21 years old.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="youthChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-header"><div><h3>Relationship Records</h3><p>Encoded family links by type.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="relationshipChart"></canvas></div></div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <div>
            <h3>Population Report per Purok</h3>
            <p>Tabular summary for the barangay records.</p>
        </div>
    </div>
    <div class="table-wrapper">
        <table class="table-modern">
            <thead>
            <tr><th>Purok</th><th>Households</th><th>Male</th><th>Female</th><th>Total</th><th>Share of population</th></tr>
            </thead>
            <tbody>
            <?php foreach ($purokData as $purok): ?>
                <tr>
                    <td><strong><?= e($purok['label']) ?></strong></td>
                    <td><?= format_number($purok['households']) ?></td>
                    <td><?= format_number($purok['male']) ?></td>
                    <td><?= format_number($purok['female']) ?></td>
                    <td><?= format_number($purok['total']) ?></td>
                    <td style="min-width: 180px;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress-line flex-grow-1"><span style="width: <?= e(percentage($purok['total'], $totalPopulation)) ?>%"></span></div>
                            <span class="small text-muted"><?= e(number_format(percentage($purok['total'], $totalPopulation), 1)) ?>%</span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-header"><div><h3>Age Distribution Table</h3></div></div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead><tr><th>Age group</th><th>Male</th><th>Female</th><th>Total</th><th>Percentage</th></tr></thead>
                    <tbody>
                    <?php foreach ($ageData as $group): ?>
                        <tr>
                            <td><?= e($group['label']) ?></td>
                            <td><?= format_number($group['male']) ?></td>
                            <td><?= format_number($group['female']) ?></td>
                            <td><?= format_number($group['total']) ?></td>
                            <td><?= e(number_format(percentage($group['total'], $totalPopulation), 1)) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-header"><div><h3>Special Sectors</h3></div></div>
            <div class="panel-body">
                <ul class="legend-list mb-0">
                    <li><span>Registered voters</span><strong><?= format_number($specialSectors['voters'] ?? 0) ?> (<?= e(number_format(percentage($specialSectors['voters'] ?? 0, $totalPopulation), 1)) ?>%)</strong></li>
                    <li><span>Persons with disability</span><strong><?= format_number($specialSectors['pwd'] ?? 0) ?> (<?= e(number_format(percentage($specialSectors['pwd'] ?? 0, $totalPopulation), 1)) ?>%)</strong></li>
                    <li><span>Solo parents</span><strong><?= format_number($specialSectors['solo_parents'] ?? 0) ?> (<?= e(number_format(percentage($specialSectors['solo_parents'] ?? 0, $totalPopulation), 1)) ?>%)</strong></li>
                    <li><span>4Ps beneficiaries</span><strong><?= format_number($specialSectors['fourps'] ?? 0) ?> (<?= e(number_format(percentage($specialSectors['fourps'] ?? 0, $totalPopulation), 1)) ?>%)</strong></li>
                    <li><span>Senior citizens</span><strong><?= format_number($specialSectors['seniors'] ?? 0) ?> (<?= e(number_format(percentage($specialSectors['seniors'] ?? 0, $totalPopulation), 1)) ?>%)</strong></li>
                    <li><span>Minors below 18</span><strong><?= format_number($summary['total_minors'] ?? 0) ?> (<?= e(number_format(percentage($summary['total_minors'] ?? 0, $totalPopulation), 1)) ?>%)</strong></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="chart-data"><?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<?php include APP_ROOT . '/templates/footer.php'; ?>
