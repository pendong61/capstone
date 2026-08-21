<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!auth_is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication is required.']);
    exit;
}

$keyword = get_value('keyword');

if (strlen($keyword) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$results = [];
foreach (resident_quick_search($pdo, $keyword, 12) as $person) {
    $results[] = [
        'resident_id' => (int) $person['resident_id'],
        'name'        => resident_full_name($person),
        'sex'         => $person['sex'],
        'age'         => (int) $person['age'],
        'household'   => $person['household_number'],
        'purok'       => $person['purok_name'],
    ];
}

echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
