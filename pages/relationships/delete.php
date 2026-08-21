<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$relationshipId = get_int('id');
$token = get_value('token');

if (!hash_equals(csrf_token(), $token)) {
    set_flash('danger', 'Security token mismatch. The delete request was blocked.');
    redirect('pages/relationships/index.php');
}

$relationship = relationship_find_by_id($pdo, $relationshipId);

if ($relationship === null) {
    set_flash('danger', 'The relationship record was not found.');
    redirect('pages/relationships/index.php');
}

try {
    relationship_delete($pdo, $relationshipId);
    audit_log($pdo, 'Relationships', 'Delete', 'Removed a ' . $relationship['relationship_type'] . ' link between record ' . $relationship['person_id'] . ' and record ' . $relationship['relative_id'] . '.');
    set_flash('success', 'The relationship was removed and the family tree was rebuilt.');
} catch (PDOException $exception) {
    set_flash('danger', 'The relationship could not be removed: ' . $exception->getMessage());
}

redirect('pages/relationships/index.php');
