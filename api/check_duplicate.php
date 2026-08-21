<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!auth_is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication is required.']);
    exit;
}

$firstName = get_value('first_name');
$lastName = get_value('last_name');
$birthdate = get_value('birthdate');
$excludeId = get_int('exclude_id');

if ($firstName === '' || $lastName === '') {
    echo json_encode(['exact' => false, 'similar' => []]);
    exit;
}

$exact = false;
if ($birthdate !== '' && date_create($birthdate) !== false) {
    $exact = resident_exists_by_name_and_birthdate($pdo, $firstName, $lastName, $birthdate, $excludeId);
}

$similar = [];
foreach (resident_find_similar($pdo, $firstName, $lastName, $excludeId) as $person) {
    $similar[] = [
        'resident_id' => (int) $person['resident_id'],
        'name'        => resident_full_name($person),
        'birthdate'   => format_date($person['birthdate'], 'M j, Y'),
        'sex'         => $person['sex'],
        'household'   => $person['household_number'],
        'purok'       => $person['purok_name'],
    ];
}

echo json_encode([
    'exact'   => $exact,
    'similar' => $similar,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
