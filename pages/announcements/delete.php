<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
auth_require_login();

$announcementId = get_int('id');
$token = get_value('token');

if (!hash_equals(csrf_token(), $token)) {
    set_flash('danger', 'The delete request could not be verified.');
    redirect('pages/announcements/index.php');
}

$announcement = announcement_find_by_id($pdo, $announcementId);

if ($announcement === null) {
    set_flash('danger', 'The announcement was not found.');
    redirect('pages/announcements/index.php');
}

try {
    delete_announcement_image($announcement['image']);
    announcement_delete($pdo, $announcementId);
    audit_log($pdo, 'Announcements', 'Delete', 'Deleted the announcement ' . $announcement['title'] . ' with record ID ' . $announcementId . '.');
    set_flash('success', 'The announcement was deleted.');
} catch (PDOException $exception) {
    set_flash('danger', 'The announcement could not be deleted: ' . $exception->getMessage());
}

redirect('pages/announcements/index.php');
