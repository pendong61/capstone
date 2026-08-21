<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!auth_is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication is required.']);
    exit;
}

$summary = stats_population_summary($pdo);
$sex = stats_by_sex($pdo);
$civilStatus = stats_by_civil_status($pdo);
$employment = stats_by_employment($pdo);
$education = stats_by_education($pdo);
$ageGroups = stats_age_distribution($pdo);
$purok = stats_by_purok($pdo);

echo json_encode([
    'generated_at' => date('c'),
    'summary'      => $summary,
    'sex'          => $sex,
    'civil_status' => $civilStatus,
    'employment'   => $employment,
    'education'    => $education,
    'age_groups'   => $ageGroups,
    'purok'        => $purok,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
