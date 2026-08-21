<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$residentId = get_int('id');
$resident = resident_find_by_id($pdo, $residentId);

if ($resident === null) {
    set_flash('danger', 'The resident record was not found.');
    redirect('pages/residents/index.php');
}

$parents = relationship_get_parents($pdo, $residentId);
$children = relationship_get_children($pdo, $residentId);
$spouses = relationship_get_spouses($pdo, $residentId);
$siblings = relationship_get_derived_siblings($pdo, $residentId);
$recordedSiblings = relationship_get_recorded_siblings($pdo, $residentId);

$engine = family_tree_engine($pdo);
$siblingSuggestions = analysis_suggest_siblings($engine, $residentId);
$familySummary = $engine->treeSummary($residentId);
$rootAncestor = $engine->primaryRoot($residentId);
$rootPerson = $engine->person($rootAncestor);

$householdMembers = $resident['household_id'] ? household_get_members($pdo, (int) $resident['household_id']) : [];

$pageTitle = 'Resident Profile';
$pageCrumb = 'Profile Search and Retrieval';
include APP_ROOT . '/templates/header.php';
?>

<div class="profile-hero">
    <div class="identity">
        <div class="avatar"><?= e(name_initials($resident)) ?></div>
        <div class="flex-grow-1">
            <h2><?= e(resident_full_name($resident)) ?></h2>
            <span>
                <?= e($resident['sex']) ?> | <?= (int) $resident['age'] ?> years old | <?= e($resident['civil_status']) ?>
                | Household <?= e($resident['household_number'] ?: 'Unassigned') ?>
                | <?= e($resident['purok_name'] ?: 'No purok') ?>
            </span>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/familytree/index.php?resident_id=' . $residentId)) ?>">View family tree</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/relationships/add.php?person_id=' . $residentId)) ?>">Add relationship</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/edit.php?id=' . $residentId)) ?>">Edit record</a>
            <button class="btn btn-outline-line btn-sm" type="button" data-print>Print</button>
        </div>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-tile">
        <div class="label">Family Members Traced</div>
        <div class="value"><?= format_number($familySummary['members']) ?></div>
        <div class="caption">Connected through recorded relationships</div>
    </div>
    <div class="stat-tile tone-indigo">
        <div class="label">Generations Mapped</div>
        <div class="value"><?= format_number($familySummary['generations']) ?></div>
        <div class="caption">Starting from <?= e($rootPerson ? resident_full_name($rootPerson) : 'this resident') ?></div>
    </div>
    <div class="stat-tile tone-amber">
        <div class="label">Direct Relatives</div>
        <div class="value"><?= format_number(count($parents) + count($children) + count($spouses) + count($siblings)) ?></div>
        <div class="caption"><?= count($parents) ?> parents | <?= count($children) ?> children | <?= count($siblings) ?> siblings</div>
    </div>
    <div class="stat-tile tone-rose">
        <div class="label">Record Status</div>
        <div class="value" style="font-size: 1.4rem; padding-top: 8px;"><?= e($resident['status']) ?></div>
        <div class="caption">Registered on <?= e(format_date($resident['date_registered'])) ?></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-header"><div><h3>Personal Information</h3></div></div>
            <div class="panel-body">
                <div class="detail-grid">
                    <div class="detail-item"><div class="detail-label">Complete name</div><div class="detail-value"><?= e(resident_full_name($resident)) ?></div></div>
                    <div class="detail-item"><div class="detail-label">Birthdate</div><div class="detail-value"><?= e(format_date($resident['birthdate'])) ?></div></div>
                    <div class="detail-item"><div class="detail-label">Age</div><div class="detail-value"><?= (int) $resident['age'] ?> years old</div></div>
                    <div class="detail-item"><div class="detail-label">Birthplace</div><div class="detail-value"><?= e($resident['birthplace'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Sex</div><div class="detail-value"><?= e($resident['sex']) ?></div></div>
                    <div class="detail-item"><div class="detail-label">Civil status</div><div class="detail-value"><?= e($resident['civil_status']) ?></div></div>
                    <div class="detail-item"><div class="detail-label">Religion</div><div class="detail-value"><?= e($resident['religion'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Ethnicity</div><div class="detail-value"><?= e($resident['ethnicity'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Contact number</div><div class="detail-value"><?= e($resident['contact_number'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Age group</div><div class="detail-value"><?= e(age_group_label((int) $resident['age'])) ?></div></div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header"><div><h3>Education and Livelihood</h3></div></div>
            <div class="panel-body">
                <div class="detail-grid">
                    <div class="detail-item"><div class="detail-label">Highest educational attainment</div><div class="detail-value"><?= e($resident['educational_attainment']) ?></div></div>
                    <div class="detail-item"><div class="detail-label">School</div><div class="detail-value"><?= e($resident['school_name'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Work status</div><div class="detail-value"><span class="<?= e(employment_badge_class($resident['employment_status'])) ?>"><?= e($resident['employment_status']) ?></span></div></div>
                    <div class="detail-item"><div class="detail-label">Occupation</div><div class="detail-value"><?= e($resident['occupation'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Personal monthly income</div><div class="detail-value"><?= e(format_money($resident['monthly_income'])) ?></div></div>
                    <div class="detail-item"><div class="detail-label">Youth classification</div><div class="detail-value"><?= e(YOUTH_CLASSIFICATION_OPTIONS[$resident['youth_classification']] ?? 'Not applicable') ?></div></div>
                </div>
                <hr class="my-4">
                <div class="d-flex flex-wrap gap-2">
                    <span class="<?= (int) $resident['is_voter'] === 1 ? 'badge-soft-success' : 'badge-soft-muted' ?>">Registered voter: <?= (int) $resident['is_voter'] === 1 ? 'Yes' : 'No' ?></span>
                    <span class="<?= (int) $resident['is_pwd'] === 1 ? 'badge-soft-warning' : 'badge-soft-muted' ?>">Person with disability: <?= (int) $resident['is_pwd'] === 1 ? 'Yes' : 'No' ?></span>
                    <span class="<?= (int) $resident['is_solo_parent'] === 1 ? 'badge-soft-info' : 'badge-soft-muted' ?>">Solo parent: <?= (int) $resident['is_solo_parent'] === 1 ? 'Yes' : 'No' ?></span>
                    <span class="<?= (int) $resident['is_fourps'] === 1 ? 'badge-soft-accent' : 'badge-soft-muted' ?>">4Ps beneficiary: <?= (int) $resident['is_fourps'] === 1 ? 'Yes' : 'No' ?></span>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Household Information</h3>
                    <p>Household <?= e($resident['household_number'] ?: 'not assigned') ?></p>
                </div>
                <?php if ($resident['household_id']): ?>
                    <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/households/view.php?id=' . $resident['household_id'])) ?>">Open household</a>
                <?php endif; ?>
            </div>
            <div class="panel-body">
                <div class="detail-grid mb-4">
                    <div class="detail-item"><div class="detail-label">Family name</div><div class="detail-value"><?= e($resident['family_name'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Relation to the head</div><div class="detail-value"><?= e($resident['relation_to_head']) ?><?= $resident['relation_other_detail'] ? ' (' . e($resident['relation_other_detail']) . ')' : '' ?></div></div>
                    <div class="detail-item"><div class="detail-label">Purok</div><div class="detail-value"><?= e($resident['purok_name'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Provincial address</div><div class="detail-value"><?= e($resident['provincial_address'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Length of stay</div><div class="detail-value"><?= e($resident['length_of_stay'] ?: '-') ?></div></div>
                    <div class="detail-item"><div class="detail-label">Family monthly income</div><div class="detail-value"><?= e(format_money($resident['household_income'] ?? 0)) ?></div></div>
                </div>

                <?php if (!empty($householdMembers)): ?>
                    <div class="form-section-title">Household members</div>
                    <div class="table-wrapper">
                        <table class="table-modern">
                            <thead><tr><th>Name</th><th>Relation</th><th>Age</th><th>Work status</th></tr></thead>
                            <tbody>
                            <?php foreach ($householdMembers as $member): ?>
                                <tr>
                                    <td>
                                        <a href="<?= e(url('pages/residents/view.php?id=' . $member['resident_id'])) ?>"><?= e(resident_listing_name($member)) ?></a>
                                        <?= (int) $member['resident_id'] === $residentId ? ' <span class="badge-soft-accent">This resident</span>' : '' ?>
                                    </td>
                                    <td><?= e($member['relation_to_head']) ?></td>
                                    <td><?= (int) calculate_age($member['birthdate']) ?></td>
                                    <td><?= e($member['employment_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Immediate Family</h3>
                    <p>Generated from the encoded relationship records.</p>
                </div>
            </div>
            <div class="panel-body">
                <div class="form-section-title">Parents</div>
                <?php if (empty($parents)): ?>
                    <p class="text-muted small">No parent record has been encoded.</p>
                <?php endif; ?>
                <?php foreach ($parents as $parent): ?>
                    <div class="relative-card">
                        <div class="person-avatar <?= $parent['sex'] === 'Male' ? 'male' : 'female' ?>"><?= e(name_initials($parent)) ?></div>
                        <div class="flex-grow-1">
                            <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $parent['resident_id'])) ?>"><?= e(resident_full_name($parent)) ?></a></div>
                            <div class="meta"><?= $parent['sex'] === 'Male' ? 'Father' : 'Mother' ?> | <?= (int) $parent['age'] ?> years old</div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="form-section-title mt-4">Spouse</div>
                <?php if (empty($spouses)): ?>
                    <p class="text-muted small">No spouse record has been encoded.</p>
                <?php endif; ?>
                <?php foreach ($spouses as $spouse): ?>
                    <div class="relative-card">
                        <div class="person-avatar <?= $spouse['sex'] === 'Male' ? 'male' : 'female' ?>"><?= e(name_initials($spouse)) ?></div>
                        <div class="flex-grow-1">
                            <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $spouse['resident_id'])) ?>"><?= e(resident_full_name($spouse)) ?></a></div>
                            <div class="meta"><?= $spouse['sex'] === 'Male' ? 'Husband' : 'Wife' ?> | <?= (int) $spouse['age'] ?> years old</div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="form-section-title mt-4">Children</div>
                <?php if (empty($children)): ?>
                    <p class="text-muted small">No child record has been encoded.</p>
                <?php endif; ?>
                <?php foreach ($children as $child): ?>
                    <div class="relative-card">
                        <div class="person-avatar <?= $child['sex'] === 'Male' ? 'male' : 'female' ?>"><?= e(name_initials($child)) ?></div>
                        <div class="flex-grow-1">
                            <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $child['resident_id'])) ?>"><?= e(resident_full_name($child)) ?></a></div>
                            <div class="meta"><?= $child['sex'] === 'Male' ? 'Son' : 'Daughter' ?> | <?= (int) $child['age'] ?> years old</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>Automatically Detected Siblings</h3>
                    <p>Derived from residents who share the same parents.</p>
                </div>
            </div>
            <div class="panel-body">
                <?php if (empty($siblingSuggestions)): ?>
                    <p class="text-muted small mb-0">No sibling was detected. Encode the parents first so the system can derive the siblings.</p>
                <?php endif; ?>
                <?php foreach ($siblingSuggestions as $sibling): ?>
                    <div class="relative-card">
                        <div class="person-avatar <?= $sibling['sex'] === 'Male' ? 'male' : 'female' ?>"><?= e(strtoupper(substr($sibling['name'], 0, 2))) ?></div>
                        <div class="flex-grow-1">
                            <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $sibling['resident_id'])) ?>"><?= e($sibling['name']) ?></a></div>
                            <div class="meta"><?= e($sibling['type']) ?> | <?= (int) $sibling['age'] ?> years old | <?= (int) $sibling['shared_parents'] ?> shared parent(s)</div>
                        </div>
                        <span class="<?= $sibling['type'] === 'Full Sibling' ? 'badge-soft-success' : 'badge-soft-warning' ?>"><?= e($sibling['type']) ?></span>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($recordedSiblings)): ?>
                    <div class="form-section-title mt-4">Manually encoded siblings</div>
                    <?php foreach ($recordedSiblings as $sibling): ?>
                        <div class="relative-card">
                            <div class="person-avatar <?= $sibling['sex'] === 'Male' ? 'male' : 'female' ?>"><?= e(name_initials($sibling)) ?></div>
                            <div class="flex-grow-1">
                                <div class="name"><a href="<?= e(url('pages/residents/view.php?id=' . $sibling['resident_id'])) ?>"><?= e(resident_full_name($sibling)) ?></a></div>
                                <div class="meta"><?= (int) $sibling['age'] ?> years old</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header"><div><h3>Record Information</h3></div></div>
            <div class="panel-body">
                <ul class="legend-list mb-0">
                    <li><span>Record number</span><strong><?= (int) $resident['resident_id'] ?></strong></li>
                    <li><span>Encoded by</span><strong><?= e($resident['encoded_by'] ?: 'System') ?></strong></li>
                    <li><span>Date encoded</span><strong><?= e(format_date($resident['created_at'], 'M j, Y g:i A')) ?></strong></li>
                    <li><span>Last updated</span><strong><?= e(format_date($resident['updated_at'], 'M j, Y g:i A')) ?></strong></li>
                    <li><span>Remarks</span><strong><?= e($resident['remarks'] ?: 'None') ?></strong></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
