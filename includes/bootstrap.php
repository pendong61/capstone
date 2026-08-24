<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/cache.php';

require_once __DIR__ . '/../queries/users_query.php';
require_once __DIR__ . '/../queries/puroks_query.php';
require_once __DIR__ . '/../queries/households_query.php';
require_once __DIR__ . '/../queries/residents_query.php';
require_once __DIR__ . '/../queries/relationships_query.php';
require_once __DIR__ . '/../queries/family_tree_query.php';
require_once __DIR__ . '/../queries/statistics_query.php';
require_once __DIR__ . '/../queries/audit_logs_query.php';
require_once __DIR__ . '/../queries/settings_query.php';
require_once __DIR__ . '/../queries/announcements_query.php';

require_once __DIR__ . '/audit.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/backup.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/family_tree.php';
require_once __DIR__ . '/relationship_analysis.php';
require_once __DIR__ . '/auth.php';

auth_start_session();

$pdo = db();

function family_tree_engine(PDO $pdo): FamilyTreeEngine
{
    static $engine = null;
    if ($engine === null) {
        $engine = new FamilyTreeEngine(family_tree_fetch_nodes($pdo), family_tree_fetch_edges($pdo));
    }
    return $engine;
}
