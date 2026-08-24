<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$panel = cache_remember($pdo, 'analytics', static function () use ($pdo) {
    $engine = family_tree_engine($pdo);

    return [
        'summary'    => stats_population_summary($pdo),
        'age'        => stats_age_distribution($pdo),
        'purok'      => stats_by_purok($pdo),
        'employment' => stats_by_employment($pdo),
        'education'  => stats_education_level_groups($pdo),
        'sizes'      => stats_household_size_distribution($pdo),
        'clans'      => stats_largest_clans($pdo, 8),
        'dependency' => stats_dependency_ratio($pdo),
        'trend'      => stats_registration_trend($pdo, 12),
        'household'  => stats_average_household_size($pdo),
        'graph'      => $engine->statistics(),
        'clanLead'   => clan_lead_map($pdo, stats_largest_clans($pdo, 8)),
    ];
});

$summary = $panel['summary'];
$ageData = $panel['age'];
$purokData = $panel['purok'];
$employmentData = $panel['employment'];
$educationGroups = $panel['education'];
$householdSizes = $panel['sizes'];
$clans = $panel['clans'];
$dependency = $panel['dependency'];
$trendData = $panel['trend'];
$averageHouseholdSize = $panel['household'];
$graphStats = $panel['graph'];

$totalPopulation = (int) ($summary['total_population'] ?? 0);
$male = (int) ($summary['total_male'] ?? 0);
$female = (int) ($summary['total_female'] ?? 0);

$dominantAgeGroup = ['label' => 'Not available', 'total' => 0];
foreach ($ageData as $group) {
    if ($group['total'] > $dominantAgeGroup['total']) {
        $dominantAgeGroup = $group;
    }
}

$dominantPurok = ['label' => 'Not available', 'total' => 0];
foreach ($purokData as $purok) {
    if ((int) $purok['total'] > (int) $dominantPurok['total']) {
        $dominantPurok = $purok;
    }
}

$commonHouseholdSize = ['label' => 0, 'total' => 0];
foreach ($householdSizes as $size) {
    if ((int) $size['total'] > (int) $commonHouseholdSize['total']) {
        $commonHouseholdSize = $size;
    }
}

$workingAge = (int) ($dependency['working_age'] ?? 0);
$youngDependents = (int) ($dependency['young_dependents'] ?? 0);
$oldDependents = (int) ($dependency['old_dependents'] ?? 0);
$dependencyRatio = $workingAge > 0 ? round((($youngDependents + $oldDependents) / $workingAge) * 100, 1) : 0;
$genderRatio = $female > 0 ? round(($male / $female) * 100, 1) : 0;

$studying = 0;
$employed = 0;
$unemployed = 0;
foreach ($employmentData as $row) {
    if ($row['label'] === 'Studying') {
        $studying = (int) $row['total'];
    } elseif ($row['label'] === 'Employed') {
        $employed = (int) $row['total'];
    } elseif ($row['label'] === 'Unemployed') {
        $unemployed = (int) $row['total'];
    }
}

$literateBase = $totalPopulation - (int) ($educationGroups['no_education'] ?? 0);
$literacyRate = percentage($literateBase, $totalPopulation);

$insights = [
    [
        'title'  => 'Dominant age group',
        'value'  => $dominantAgeGroup['label'],
        'detail' => format_number($dominantAgeGroup['total']) . ' resident(s), or ' . number_format(percentage($dominantAgeGroup['total'], $totalPopulation), 1) . '% of the population, belong to this bracket.',
    ],
    [
        'title'  => 'Most populated purok',
        'value'  => $dominantPurok['label'],
        'detail' => format_number($dominantPurok['total']) . ' resident(s) live in this purok across ' . format_number($dominantPurok['households'] ?? 0) . ' household(s).',
    ],
    [
        'title'  => 'Common household size',
        'value'  => $commonHouseholdSize['label'] . ' member(s)',
        'detail' => format_number($commonHouseholdSize['total']) . ' household(s) share this family size. The barangay average is ' . number_format($averageHouseholdSize, 2) . ' members.',
    ],
    [
        'title'  => 'Dependency ratio',
        'value'  => $dependencyRatio . '%',
        'detail' => 'For every 100 residents of working age, there are ' . $dependencyRatio . ' dependents aged below 15 or above 64.',
    ],
    [
        'title'  => 'Gender ratio',
        'value'  => $genderRatio . ' males per 100 females',
        'detail' => format_number($male) . ' male and ' . format_number($female) . ' female residents are registered.',
    ],
    [
        'title'  => 'Literacy indicator',
        'value'  => number_format($literacyRate, 1) . '%',
        'detail' => 'Residents who reached at least day care or a higher educational level.',
    ],
    [
        'title'  => 'Largest clan',
        'value'  => $clans[0]['label'] ?? 'Not available',
        'detail' => format_number($clans[0]['total'] ?? 0) . ' resident(s) carry this family name in the barangay.',
    ],
    [
        'title'  => 'Family network coverage',
        'value'  => number_format(percentage($graphStats['total_people'] - $graphStats['isolated'], max(1, $graphStats['total_people'])), 1) . '%',
        'detail' => format_number($graphStats['isolated']) . ' resident(s) still have no encoded family relationship.',
    ],
];

$chartPayload = [
    'age_groups' => [
        'labels' => array_column($ageData, 'label'),
        'values' => array_map('intval', array_column($ageData, 'total')),
    ],
    'trend' => [
        'labels' => array_map(static fn($row) => date('M Y', strtotime($row['period'] . '-01')), $trendData),
        'values' => array_map('intval', array_column($trendData, 'total')),
    ],
    'purok' => [
        'labels' => array_column($purokData, 'label'),
        'male'   => array_map('intval', array_column($purokData, 'male')),
        'female' => array_map('intval', array_column($purokData, 'female')),
    ],
    'household_size' => [
        'labels' => array_map(static fn($row) => $row['label'] . ' member(s)', $householdSizes),
        'values' => array_map('intval', array_column($householdSizes, 'total')),
    ],
];

$pageTitle = 'Comprehensive Data Analysis';
$pageCrumb = 'Data Visualization and Analysis';
$useCharts = true;
include APP_ROOT . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="text-muted small">Cross referenced insights generated from the resident, household, and relationship tables.</div>
    <button class="btn btn-primary btn-sm" type="button" data-print>Print analysis</button>
</div>

<div class="row g-3">
    <?php foreach ($insights as $index => $insight): ?>
        <div class="col-md-6 col-xl-3">
            <div class="stat-tile <?= ['', 'tone-indigo', 'tone-amber', 'tone-rose'][$index % 4] ?>" style="height: 100%;">
                <div class="label"><?= e($insight['title']) ?></div>
                <div class="value value-text"><?= e($insight['value']) ?></div>
                <div class="caption"><?= e($insight['detail']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><div><h3>Age Structure</h3><p>Residents per age bracket.</p></div></div>
            <div class="panel-body"><div class="chart-frame tall"><canvas id="ageChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><div><h3>Household Size Trend</h3><p>Distribution of family sizes.</p></div></div>
            <div class="panel-body"><div class="chart-frame tall"><canvas id="householdSizeChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><div><h3>Population Growth</h3><p>Residents encoded in the last twelve months.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="trendChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header"><div><h3>Purok Composition</h3><p>Male and female residents per purok.</p></div></div>
            <div class="panel-body"><div class="chart-frame"><canvas id="purokChart"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-header"><div><h3>Clan Analysis</h3><p>Family names with the most residents.</p></div></div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead><tr><th>Family name</th><th>Residents</th><th>Share</th><th class="text-end">Family tree</th></tr></thead>
                    <tbody>
                    <?php foreach ($clans as $clan): ?>
                        <?php $clanLead = $panel['clanLead'][$clan['label']] ?? 0; ?>
                        <tr>
                            <td><strong><?= e($clan['label']) ?></strong></td>
                            <td><?= format_number($clan['total']) ?></td>
                            <td style="min-width: 150px;">
                                <div class="progress-line tone-amber"><span style="width: <?= e(percentage($clan['total'], $totalPopulation)) ?>%"></span></div>
                            </td>
                            <td class="text-end">
                                <?php if ($clanLead > 0): ?>
                                    <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/familytree/index.php?resident_id=' . $clanLead)) ?>">Open</a>
                                <?php endif; ?>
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
            <div class="panel-header"><div><h3>Cross Referenced Findings</h3><p>Derived from combined resident and household data.</p></div></div>
            <div class="panel-body">
                <ul class="legend-list mb-0">
                    <li><span>Working age population (15 to 64)</span><strong><?= format_number($workingAge) ?></strong></li>
                    <li><span>Young dependents (below 15)</span><strong><?= format_number($youngDependents) ?></strong></li>
                    <li><span>Old dependents (above 64)</span><strong><?= format_number($oldDependents) ?></strong></li>
                    <li><span>Employed against working age</span><strong><?= e(number_format(percentage($employed, max(1, $workingAge)), 1)) ?>%</strong></li>
                    <li><span>Unemployed against working age</span><strong><?= e(number_format(percentage($unemployed, max(1, $workingAge)), 1)) ?>%</strong></li>
                    <li><span>Students against total population</span><strong><?= e(number_format(percentage($studying, $totalPopulation), 1)) ?>%</strong></li>
                    <li><span>Average family income</span><strong><?= e(format_money($summary['average_income'] ?? 0)) ?></strong></li>
                    <li><span>Family clusters mapped</span><strong><?= format_number($graphStats['family_clusters']) ?></strong></li>
                    <li><span>Largest family cluster</span><strong><?= format_number($graphStats['largest_family']) ?> members</strong></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="chart-data"><?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<?php include APP_ROOT . '/templates/footer.php'; ?>
