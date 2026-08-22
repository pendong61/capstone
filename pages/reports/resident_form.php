<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$residentId = get_int('id');
$resident = $residentId > 0 ? resident_find_by_id($pdo, $residentId) : null;

if ($residentId > 0 && $resident === null) {
    set_flash('danger', 'The resident record was not found.');
    redirect('pages/residents/index.php');
}

$parents = $resident !== null ? relationship_get_parents($pdo, $residentId) : [];
$spouses = $resident !== null ? relationship_get_spouses($pdo, $residentId) : [];
$children = $resident !== null ? relationship_get_children($pdo, $residentId) : [];

$settings = settings_get_all($pdo);
$logoUrl = barangay_logo_url();

$fatherName = '';
$motherName = '';
foreach ($parents as $parent) {
    if ($parent['sex'] === 'Male' && $fatherName === '') {
        $fatherName = resident_full_name($parent);
    }
    if ($parent['sex'] === 'Female' && $motherName === '') {
        $motherName = resident_full_name($parent);
    }
}

$spouseNames = [];
foreach ($spouses as $spouse) {
    $spouseNames[] = resident_full_name($spouse);
}

$childNames = [];
foreach ($children as $child) {
    $childNames[] = resident_full_name($child) . ' (' . calculate_age($child['birthdate']) . ')';
}

$photoUrl = ($resident !== null && !empty($resident['photo'])) ? resident_photo_url($resident['photo']) : '';

$pageTitle = 'Resident Registration Form';
$pageCrumb = 'Printable Form';
include APP_ROOT . '/templates/header.php';
?>

<style>
    @page { size: portrait; margin: 12mm; }

    .record-sheet {
        background: #ffffff;
        color: #000000;
        border: 1px solid var(--line);
        border-radius: var(--radius-md);
        padding: 24px 26px 28px;
        font-family: "Times New Roman", Georgia, serif;
        max-width: 900px;
        margin: 0 auto;
    }

    .record-head { text-align: center; position: relative; margin-bottom: 16px; }
    .record-head img.seal { position: absolute; left: 0; top: 0; width: 74px; height: 74px; object-fit: contain; }
    .record-head .line-1,
    .record-head .line-2 { font-size: 0.86rem; }
    .record-head .line-3 { font-size: 1rem; font-weight: 700; }
    .record-head .line-4 { font-size: 1.12rem; font-weight: 700; letter-spacing: 0.05em; margin-top: 6px; }
    .record-head .line-5 { font-size: 0.74rem; margin-top: 2px; }

    .record-band {
        border: 1px solid #000000;
        background: #f2f2f2;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        padding: 4px 8px;
        margin: 14px 0 0;
        text-transform: uppercase;
    }

    .record-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px 20px; margin-top: 10px; font-size: 0.8rem; }
    .record-grid.three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .record-item { display: flex; align-items: flex-end; gap: 6px; padding: 3px 0; }
    .record-item span.tag { white-space: nowrap; font-weight: 700; }
    .record-item .value { flex: 1; border-bottom: 1px solid #000000; min-height: 19px; padding: 0 4px; }
    .record-item.wide { grid-column: 1 / -1; }

    .record-identity { display: flex; gap: 20px; align-items: flex-start; margin-top: 10px; }
    .record-identity .fields { flex: 1; }
    .record-photo {
        width: 118px;
        height: 142px;
        border: 1px solid #000000;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        font-size: 0.62rem;
        line-height: 1.3;
        overflow: hidden;
        flex: none;
    }
    .record-photo img { width: 100%; height: 100%; object-fit: cover; }

    .record-marks { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px 14px; margin-top: 10px; font-size: 0.78rem; }
    .record-mark { display: flex; align-items: center; gap: 7px; }
    .record-mark .box { width: 13px; height: 13px; border: 1px solid #000000; display: inline-flex; align-items: center; justify-content: center; font-size: 0.7rem; line-height: 1; font-weight: 700; }

    .record-sign { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 40px; margin-top: 22px; font-size: 0.76rem; }
    .record-sign .certify { font-size: 0.76rem; font-style: italic; grid-column: 1 / -1; margin-bottom: 6px; }
    .record-sign .slot { margin-top: 26px; }
    .record-sign .rule { border-bottom: 1px solid #000000; height: 20px; }
    .record-sign .caption { font-size: 0.68rem; margin-top: 2px; }

    .record-foot { margin-top: 16px; font-size: 0.66rem; border-top: 1px solid #000000; padding-top: 6px; display: flex; justify-content: space-between; }

    @media print {
        .record-sheet { border: none; border-radius: 0; padding: 0; max-width: none; }
        .app-content { padding: 0; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="text-muted small">
        <?= $resident !== null
            ? 'Registration record of ' . e(resident_full_name($resident))
            : 'Blank resident registration form for field encoding' ?>
    </div>
    <div class="d-flex gap-2">
        <?php if ($resident !== null): ?>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/resident_form.php')) ?>">Blank form</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/view.php?id=' . $residentId)) ?>">Back to profile</a>
        <?php else: ?>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/reports/registry_form.php')) ?>">Household registry form</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/residents/index.php')) ?>">Choose a resident</a>
        <?php endif; ?>
        <button class="btn btn-primary btn-sm" type="button" data-print>Print this form</button>
    </div>
</div>

<div class="record-sheet">
    <div class="record-head">
        <?php if ($logoUrl !== ''): ?>
            <img class="seal" src="<?= e($logoUrl) ?>" alt="Barangay seal">
        <?php endif; ?>
        <div class="line-1"><?= e($settings['region_name'] ?? 'Republic of the Philippines') ?></div>
        <div class="line-2"><?= e($settings['city_name'] ?? '') ?><?= !empty($settings['province_name']) ? ', ' . e($settings['province_name']) : '' ?></div>
        <div class="line-3"><?= e(strtoupper($settings['barangay_name'] ?? '')) ?></div>
        <div class="line-4">RESIDENT REGISTRATION FORM</div>
        <div class="line-5">Registry of Barangay Inhabitants - Individual Record</div>
    </div>

    <div class="record-band">Personal Information</div>
    <div class="record-identity">
        <div class="fields">
            <div class="record-grid">
                <div class="record-item"><span class="tag">Last Name:</span><div class="value"><?= e($resident['last_name'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">First Name:</span><div class="value"><?= e($resident['first_name'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">Middle Name:</span><div class="value"><?= e($resident['middle_name'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">Suffix:</span><div class="value"><?= e($resident['suffix'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">Sex:</span><div class="value"><?= e($resident['sex'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">Civil Status:</span><div class="value"><?= e($resident['civil_status'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">Birthday:</span><div class="value"><?= $resident !== null ? e(format_date($resident['birthdate'], 'F j, Y')) : '' ?></div></div>
                <div class="record-item"><span class="tag">Age:</span><div class="value"><?= $resident !== null ? (int) $resident['age'] : '' ?></div></div>
                <div class="record-item wide"><span class="tag">Birthplace:</span><div class="value"><?= e($resident['birthplace'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">Religion:</span><div class="value"><?= e($resident['religion'] ?? '') ?></div></div>
                <div class="record-item"><span class="tag">Ethnicity:</span><div class="value"><?= e($resident['ethnicity'] ?? '') ?></div></div>
                <div class="record-item wide"><span class="tag">Contact Number:</span><div class="value"><?= e($resident['contact_number'] ?? '') ?></div></div>
            </div>
        </div>
        <div class="record-photo">
            <?php if ($photoUrl !== ''): ?>
                <img src="<?= e($photoUrl) ?>" alt="<?= e(resident_full_name($resident)) ?>">
            <?php else: ?>
                2 x 2<br>PHOTO
            <?php endif; ?>
        </div>
    </div>

    <div class="record-band">Household and Address</div>
    <div class="record-grid">
        <div class="record-item"><span class="tag">Household Number:</span><div class="value"><?= e($resident['household_number'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Family Name:</span><div class="value"><?= e($resident['family_name'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Purok:</span><div class="value"><?= e($resident['purok_name'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Relation to the Head:</span><div class="value"><?= e($resident['relation_to_head'] ?? '') ?><?= !empty($resident['relation_other_detail']) ? ' - ' . e($resident['relation_other_detail']) : '' ?></div></div>
        <div class="record-item wide"><span class="tag">Provincial Address:</span><div class="value"><?= e($resident['provincial_address'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Length of Stay:</span><div class="value"><?= e($resident['length_of_stay'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">House Ownership:</span><div class="value"><?= e($resident['house_ownership'] ?? '') ?></div></div>
    </div>

    <div class="record-band">Education and Livelihood</div>
    <div class="record-grid">
        <div class="record-item"><span class="tag">Highest Educational Attainment:</span><div class="value"><?= e($resident['educational_attainment'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Name of School:</span><div class="value"><?= e($resident['school_name'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Profession / Occupation:</span><div class="value"><?= e($resident['occupation'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Employment Status:</span><div class="value"><?= e($resident['employment_status'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Youth Classification:</span><div class="value"><?= e($resident['youth_classification'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Monthly Income:</span><div class="value"><?= $resident !== null ? e(number_format((float) $resident['monthly_income'], 2)) : '' ?></div></div>
    </div>

    <div class="record-band">Sectoral Classification</div>
    <div class="record-marks">
        <div class="record-mark"><span class="box"><?= ($resident !== null && (int) $resident['is_voter'] === 1) ? 'X' : '' ?></span> Registered Voter</div>
        <div class="record-mark"><span class="box"><?= ($resident !== null && (int) $resident['is_pwd'] === 1) ? 'X' : '' ?></span> Person With Disability</div>
        <div class="record-mark"><span class="box"><?= ($resident !== null && (int) $resident['is_solo_parent'] === 1) ? 'X' : '' ?></span> Solo Parent</div>
        <div class="record-mark"><span class="box"><?= ($resident !== null && (int) $resident['is_fourps'] === 1) ? 'X' : '' ?></span> 4Ps Beneficiary</div>
    </div>

    <div class="record-band">Family Linkage</div>
    <div class="record-grid">
        <div class="record-item"><span class="tag">Father:</span><div class="value"><?= e($fatherName) ?></div></div>
        <div class="record-item"><span class="tag">Mother:</span><div class="value"><?= e($motherName) ?></div></div>
        <div class="record-item wide"><span class="tag">Spouse:</span><div class="value"><?= e(implode(', ', $spouseNames)) ?></div></div>
        <div class="record-item wide"><span class="tag">Children:</span><div class="value"><?= e(implode(', ', $childNames)) ?></div></div>
    </div>

    <div class="record-band">Record Status</div>
    <div class="record-grid three">
        <div class="record-item"><span class="tag">Status:</span><div class="value"><?= e($resident['status'] ?? '') ?></div></div>
        <div class="record-item"><span class="tag">Date Registered:</span><div class="value"><?= $resident !== null ? e(format_date($resident['date_registered'], 'F j, Y')) : '' ?></div></div>
        <div class="record-item"><span class="tag">Encoded by:</span><div class="value"><?= e($resident['encoded_by'] ?? '') ?></div></div>
    </div>

    <div class="record-sign">
        <div class="certify">I hereby certify that the information written above is true and correct to the best of my knowledge.</div>
        <div>
            <div class="slot">
                <div class="rule"></div>
                <div class="caption">Resident or Guardian: Name &amp; Signature</div>
            </div>
            <div class="slot">
                <div class="rule"></div>
                <div class="caption">Date</div>
            </div>
        </div>
        <div>
            <div class="slot">
                <div class="rule"></div>
                <div class="caption">Enumerated by: Name &amp; Signature</div>
            </div>
            <div class="slot">
                <div class="rule"></div>
                <div class="caption">Verified by: Barangay Secretary</div>
            </div>
        </div>
    </div>

    <div class="record-foot">
        <span><?= e($settings['barangay_name'] ?? '') ?> - Demographic Profiling Office</span>
        <span>Printed on <?= e(date('F j, Y')) ?></span>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
