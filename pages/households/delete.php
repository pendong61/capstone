<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$householdId = get_int('id');
$token = get_value('token');

if (!hash_equals(csrf_token(), $token)) {
    set_flash('danger', 'Security token mismatch. The delete request was blocked.');
    redirect('pages/households/index.php');
}

$household = household_find_by_id($pdo, $householdId);

if ($household === null) {
    set_flash('danger', 'The household record was not found.');
    redirect('pages/households/index.php');
}

try {
    household_delete($pdo, $householdId);
    audit_log($pdo, 'Households', 'Delete', 'Deleted household ' . $household['household_number'] . '.');
    set_flash('success', 'The household record was deleted. Its members are now unassigned.');
} catch (PDOException $exception) {
    set_flash('danger', 'The household could not be deleted: ' . $exception->getMessage());
}

redirect('pages/households/index.php');
