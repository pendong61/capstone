<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$householdId = get_int('id');
$household = household_find_by_id($pdo, $householdId);

if ($household === null) {
    set_flash('danger', 'The household record was not found.');
    redirect('pages/households/index.php');
}

$members = household_get_members($pdo, $householdId);
$engine = family_tree_engine($pdo);

$totalIncome = (float) $household['monthly_income'];
$studying = 0;
$employed = 0;
$unemployed = 0;
foreach ($members as $member) {
    if ($member['employment_status'] === 'Studying') {
        $studying++;
    } elseif ($member['employment_status'] === 'Employed') {
        $employed++;
    } elseif ($member['employment_status'] === 'Unemployed') {
        $unemployed++;
    }
}

$headMember = null;
foreach ($members as $member) {
    if ($member['relation_to_head'] === 'Head') {
        $headMember = $member;
        break;
    }
}

$pageTitle = 'Household Profile';
$pageCrumb = 'Household Registry';
include APP_ROOT . '/templates/header.php';
?>

<div class="profile-hero">
    <div class="identity">
        <div class="avatar"><?= e(strtoupper(substr($household['family_name'], 0, 2))) ?></div>
        <div class="flex-grow-1">
            <h2><?= e($household['family_name']) ?> Family</h2>
            <span>
                Household <?= e($household['household_number']) ?> | <?= e($household['purok_name'] ?: 'No purok') ?>
                | <?= count($members) ?> member(s) | <?= e(format_money($household['monthly_income'])) ?> monthly income
            </span>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/residents/add.php?household_id=' . $householdId)) ?>">Add member</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/households/edit.php?id=' . $householdId)) ?>">Edit household</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/registry_form.php?household_id=' . $householdId)) ?>" target="_blank">Registry form</a>
            <?php if ($headMember !== null): ?>
                <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/familytree/index.php?resident_id=' . $headMember['resident_id'])) ?>">Family tree</a>
            <?php endif; ?>
            <button class="btn btn-outline-line btn-sm" type="button" data-print>Print</button>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Household Members</h3>
                    <p>Listed in the same order as the registry form.</p>
                </div>
            </div>
            <div class="table-wrapper">
                <table class="table-modern">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Relation to head</th>
                        <th>Sex</th>
                        <th>Birthday</th>
                        <th>Age</th>
                        <th>Civil status</th>
                        <th>Education</th>
                        <th>Occupation</th>
                        <th>School</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($members)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No member has been added to this household yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <div class="person-cell">
                                    <?= avatar_html($member) ?>
                                    <div>
                                        <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $member['resident_id'])) ?>"><?= e(resident_full_name($member)) ?></a></div>
                                        <div class="meta"><?= e($member['status']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($member['relation_to_head']) ?><?= $member['relation_other_detail'] ? ' (' . e($member['relation_other_detail']) . ')' : '' ?></td>
                            <td><?= e(substr($member['sex'], 0, 1)) ?></td>
                            <td><?= e(format_date($member['birthdate'], 'M j, Y')) ?></td>
                            <td><?= calculate_age($member['birthdate']) ?></td>
                            <td><?= e($member['civil_status']) ?></td>
                            <td><?= e($member['educational_attainment']) ?></td>
                            <td><?= e($member['occupation'] ?: '-') ?></td>
                            <td><?= e($member['school_name'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-header"><div><h3>Household Details</h3></div></div>
            <div class="panel-body">
                <ul class="legend-list mb-0">
                    <li><span>Household number</span><strong><?= e($household['household_number']) ?></strong></li>
                    <li><span>Purok</span><strong><?= e($household['purok_name'] ?: '-') ?></strong></li>
                    <li><span>Sitio</span><strong><?= e($household['sitio'] ?: '-') ?></strong></li>
                    <li><span>Provincial address</span><strong><?= e($household['provincial_address'] ?: '-') ?></strong></li>
                    <li><span>Ethnicity</span><strong><?= e($household['ethnicity'] ?: '-') ?></strong></li>
                    <li><span>Religion</span><strong><?= e($household['religion'] ?: '-') ?></strong></li>
                    <li><span>Contact number</span><strong><?= e($household['contact_number'] ?: '-') ?></strong></li>
                    <li><span>Length of stay</span><strong><?= e($household['length_of_stay'] ?: '-') ?></strong></li>
                    <li><span>House ownership</span><strong><?= e($household['house_ownership']) ?></strong></li>
                    <li><span>Water source</span><strong><?= e($household['water_source'] ?: '-') ?></strong></li>
                    <li><span>Toilet facility</span><strong><?= e($household['toilet_facility'] ?: '-') ?></strong></li>
                    <li><span>Date registered</span><strong><?= e(format_date($household['date_registered'])) ?></strong></li>
                    <li><span>Encoded by</span><strong><?= e($household['encoded_by'] ?: 'System') ?></strong></li>
                </ul>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header"><div><h3>Household Analysis</h3></div></div>
            <div class="panel-body">
                <ul class="legend-list">
                    <li><span>Members studying</span><strong><?= $studying ?></strong></li>
                    <li><span>Members working</span><strong><?= $employed ?></strong></li>
                    <li><span>Members without work</span><strong><?= $unemployed ?></strong></li>
                    <li><span>Income per member</span><strong><?= e(format_money(count($members) > 0 ? $totalIncome / count($members) : 0)) ?></strong></li>
                </ul>
                <div class="alert alert-info mb-0">
                    <?= count($members) > 0
                        ? e(number_format(percentage($employed, count($members)), 1)) . '% of this household is working while '
                          . e(number_format(percentage($studying, count($members)), 1)) . '% is studying.'
                        : 'Add members to compute the household analysis.' ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
