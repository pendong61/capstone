<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$householdId = get_int('household_id');
$blankRows = max(5, min(20, get_int('rows', 12)));

$household = $householdId > 0 ? household_find_by_id($pdo, $householdId) : null;
$members = $household !== null ? household_get_members($pdo, $householdId) : [];
$settings = settings_get_all($pdo);
$logoUrl = barangay_logo_url();

$headName = '';
$headContact = '';
foreach ($members as $member) {
    if ($member['relation_to_head'] === 'Head') {
        $headName = resident_full_name($member);
        break;
    }
}
if ($household !== null) {
    $headContact = (string) $household['contact_number'];
}

$rowCount = $household !== null ? max(count($members), 10) : $blankRows;

$pageTitle = 'Registry of Barangay Inhabitants';
$pageCrumb = 'Printable Form';
include APP_ROOT . '/templates/header.php';
?>

<style>
    @page { size: landscape; margin: 10mm; }

    .registry-sheet {
        background: #ffffff;
        color: #000000;
        border: 1px solid var(--line);
        border-radius: var(--radius-md);
        padding: 22px 24px 26px;
        font-family: "Times New Roman", Georgia, serif;
    }

    .registry-head { text-align: center; position: relative; margin-bottom: 14px; }
    .registry-head img { position: absolute; left: 0; top: 0; width: 74px; height: 74px; object-fit: contain; }
    .registry-head .line-1 { font-size: 0.86rem; }
    .registry-head .line-2 { font-size: 0.86rem; }
    .registry-head .line-3 { font-size: 1rem; font-weight: 700; letter-spacing: 0.02em; }
    .registry-head .line-4 { font-size: 1.12rem; font-weight: 700; letter-spacing: 0.06em; margin-top: 6px; }

    .registry-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px 22px; margin: 12px 0 14px; font-size: 0.82rem; }
    .registry-field { display: flex; align-items: flex-end; gap: 6px; }
    .registry-field span { white-space: nowrap; font-weight: 700; }
    .registry-field .value { flex: 1; border-bottom: 1px solid #000000; min-height: 18px; padding: 0 4px; font-weight: 400; }

    table.registry-table { width: 100%; border-collapse: collapse; font-size: 0.72rem; }
    table.registry-table th,
    table.registry-table td { border: 1px solid #000000; padding: 4px 5px; vertical-align: middle; }
    table.registry-table th { text-align: center; font-weight: 700; font-size: 0.68rem; line-height: 1.2; }
    table.registry-table td.empty { height: 22px; }

    .registry-legend { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; border: 1px solid #000000; padding: 8px 10px; margin-top: 12px; font-size: 0.63rem; line-height: 1.5; }
    .registry-legend h4 { font-size: 0.66rem; font-weight: 700; margin: 0 0 3px; text-decoration: underline; }

    .registry-sign { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 40px; margin-top: 16px; font-size: 0.75rem; }
    .registry-sign .slot { margin-top: 26px; }
    .registry-sign .rule { border-bottom: 1px solid #000000; height: 20px; }
    .registry-sign .caption { font-size: 0.68rem; margin-top: 2px; }
    .registry-sign .certify { font-size: 0.75rem; font-style: italic; }

    @media print {
        .registry-sheet { border: none; border-radius: 0; padding: 0; }
        .app-content { padding: 0; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div class="text-muted small">
        <?= $household !== null
            ? 'Filled form for household ' . e($household['household_number'])
            : 'Blank form with ' . (int) $rowCount . ' rows for field encoding' ?>
    </div>
    <div class="d-flex gap-2">
        <?php if ($household !== null): ?>
            <a class="btn btn-outline-line btn-sm" href="?rows=12">Blank form</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/households/view.php?id=' . $householdId)) ?>">Back to household</a>
        <?php else: ?>
            <a class="btn btn-outline-line btn-sm" href="?rows=16">Longer blank form</a>
            <a class="btn btn-outline-line btn-sm" href="<?= e(url('pages/households/index.php')) ?>">Choose a household</a>
        <?php endif; ?>
        <button class="btn btn-primary btn-sm" type="button" data-print>Print this form</button>
    </div>
</div>

<div class="registry-sheet">
    <div class="registry-head">
        <?php if ($logoUrl !== ''): ?>
            <img src="<?= e($logoUrl) ?>" alt="Barangay seal">
        <?php endif; ?>
        <div class="line-1"><?= e($settings['region_name'] ?? 'Republic of the Philippines') ?></div>
        <div class="line-2"><?= e($settings['city_name'] ?? '') ?><?= !empty($settings['province_name']) ? ', ' . e($settings['province_name']) : '' ?></div>
        <div class="line-3"><?= e(strtoupper($settings['barangay_name'] ?? '')) ?></div>
        <div class="line-4">REGISTRY OF BARANGAY INHABITANTS</div>
    </div>

    <div class="registry-fields">
        <div class="registry-field"><span>Purok:</span><div class="value"><?= e($household['purok_name'] ?? '') ?></div></div>
        <div class="registry-field"><span>Number:</span><div class="value"><?= e($household['household_number'] ?? '') ?></div></div>
        <div class="registry-field"><span>Provincial Address:</span><div class="value"><?= e($household['provincial_address'] ?? '') ?></div></div>

        <div class="registry-field"><span>Family Name:</span><div class="value"><?= e($household['family_name'] ?? '') ?></div></div>
        <div class="registry-field"><span>Ethnicity:</span><div class="value"><?= e($household['ethnicity'] ?? '') ?></div></div>
        <div class="registry-field"><span>Monthly Income:</span><div class="value"><?= $household !== null ? e(number_format((float) $household['monthly_income'], 2)) : '' ?></div></div>

        <div class="registry-field"><span>Length of Stay in the Barangay:</span><div class="value"><?= e($household['length_of_stay'] ?? '') ?></div></div>
        <div class="registry-field"><span>Head's Contact Number:</span><div class="value"><?= e($headContact) ?></div></div>
        <div class="registry-field"><span>Religion:</span><div class="value"><?= e($household['religion'] ?? '') ?></div></div>
    </div>

    <table class="registry-table">
        <thead>
        <tr>
            <th style="width: 4%;">No.</th>
            <th style="width: 21%;">Name</th>
            <th style="width: 10%;">Relation to<br>the Head</th>
            <th style="width: 5%;">Sex</th>
            <th style="width: 10%;">Birthday</th>
            <th style="width: 5%;">Age</th>
            <th style="width: 8%;">Civil<br>Status</th>
            <th style="width: 12%;">Highest Educational<br>Attainment</th>
            <th style="width: 13%;">Profession /<br>Occupation /<br>Nature of Work</th>
            <th style="width: 12%;">Name of School<br>(For Student)</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($members as $index => $member): ?>
            <tr>
                <td style="text-align: center;"><?= $index + 1 ?></td>
                <td><?= e(resident_full_name($member)) ?></td>
                <td style="text-align: center;"><?= e($member['relation_to_head']) ?></td>
                <td style="text-align: center;"><?= e(substr($member['sex'], 0, 1)) ?></td>
                <td style="text-align: center;"><?= e(format_date($member['birthdate'], 'm/d/Y')) ?></td>
                <td style="text-align: center;"><?= calculate_age($member['birthdate']) ?></td>
                <td style="text-align: center;"><?= e(substr($member['civil_status'], 0, 1)) ?></td>
                <td><?= e($member['educational_attainment']) ?></td>
                <td><?= e($member['occupation'] ?: '') ?></td>
                <td><?= e($member['school_name'] ?: '') ?></td>
            </tr>
        <?php endforeach; ?>

        <?php for ($row = count($members); $row < $rowCount; $row++): ?>
            <tr>
                <td class="empty" style="text-align: center;"><?= $row + 1 ?></td>
                <td class="empty"></td>
                <td class="empty"></td>
                <td class="empty"></td>
                <td class="empty"></td>
                <td class="empty"></td>
                <td class="empty"></td>
                <td class="empty"></td>
                <td class="empty"></td>
                <td class="empty"></td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="registry-legend">
        <div>
            <h4>Relationship</h4>
            1-HH<br>
            2-Husband/Wife<br>
            3-Father/Mother<br>
            4-Uncle/Auntie<br>
            5-Son/Daughter<br>
            6-Other: Specify the position in the family
        </div>
        <div>
            <h4>Sex</h4>
            M - Male<br>
            F - Female
            <h4 style="margin-top: 8px;">Civil Status</h4>
            S - Single<br>
            M - Married<br>
            W - Widow/er<br>
            D - Separated
        </div>
        <div>
            <h4>Highest Educational Attainment</h4>
            0-None &nbsp; 1 to 12-Grade 1 to Grade 12<br>
            13-1st Year &nbsp; 14-2nd Year<br>
            15-3rd Year &nbsp; 16-4th Year<br>
            17-Masteral &nbsp; 18-Doctorate<br>
            19-Vocational &nbsp; 20-ALS<br>
            21-TESDA &nbsp; 22-Day Care &nbsp; 22-Pre-School
        </div>
        <div>
            <h4>Profession (13 to 21 years old)</h4>
            ISY - In-school Youth<br>
            WS - Working Student<br>
            WY - Working Youth<br>
            OSY - Out-of-School Youth
        </div>
    </div>

    <div class="registry-sign">
        <div>
            <div class="certify">I hereby certify to the correctness of the above information.</div>
            <div class="slot">
                <div class="rule"></div>
                <div class="caption">Enumerated by: Name &amp; Signature</div>
            </div>
            <div class="slot">
                <div class="rule"></div>
                <div class="caption">Date</div>
            </div>
        </div>
        <div>
            <div class="slot" style="margin-top: 22px;">
                <div class="rule"></div>
                <div class="caption">Verified by: Name &amp; Signature</div>
            </div>
            <div class="slot">
                <div class="rule"></div>
                <div class="caption">Date</div>
            </div>
        </div>
    </div>
</div>

<?php include APP_ROOT . '/templates/footer.php'; ?>
