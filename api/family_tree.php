<?php
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!auth_is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication is required.']);
    exit;
}

$residentId = get_int('resident_id');
$mode = get_value('mode', 'clan');

$engine = family_tree_engine($pdo);

if ($residentId <= 0 || !$engine->exists($residentId)) {
    http_response_code(404);
    echo json_encode(['error' => 'The resident record was not found.']);
    exit;
}

if ($mode === 'ancestors') {
    $tree = $engine->buildAncestorTree($residentId, 5);
    $rootId = $residentId;
} elseif ($mode === 'descendants') {
    $tree = $engine->buildDescendantTree($residentId, 8);
    $rootId = $residentId;
} else {
    $rootId = $engine->primaryRoot($residentId);
    $tree = $engine->buildDescendantTree($rootId, 8);
}

if ($tree !== null) {
    $tree = $engine->labelTree($tree, $residentId);
}

echo json_encode([
    'mode'    => $mode,
    'root_id' => $rootId,
    'summary' => $engine->treeSummary($residentId),
    'tree'    => $tree,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
