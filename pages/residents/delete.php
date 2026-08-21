<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_admin();

$residentId = get_int('id');
$token = get_value('token');

if (!hash_equals(csrf_token(), $token)) {
    set_flash('danger', 'Security token mismatch. The delete request was blocked.');
    redirect('pages/residents/index.php');
}

$resident = resident_find_by_id($pdo, $residentId);

if ($resident === null) {
    set_flash('danger', 'The resident record was not found.');
    redirect('pages/residents/index.php');
}

try {
    delete_resident_photo($resident['photo'] ?? null);
    resident_delete($pdo, $residentId);
    audit_log($pdo, 'Residents', 'Delete', 'Deleted the record of ' . resident_full_name($resident) . ' with record ID ' . $residentId . '.');
    set_flash('success', 'The resident record and its family links were deleted.');
} catch (PDOException $exception) {
    set_flash('danger', 'The record could not be deleted: ' . $exception->getMessage());
}

redirect('pages/residents/index.php');
