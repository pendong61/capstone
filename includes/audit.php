<?php

function audit_log(PDO $pdo, string $module, string $action, string $description): void
{
    $user = $_SESSION['user'] ?? null;

    audit_log_insert($pdo, [
        'user_id'     => $user['user_id'] ?? null,
        'username'    => $user['username'] ?? 'guest',
        'module'      => $module,
        'action'      => $action,
        'description' => mb_substr($description, 0, 255),
        'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
    ]);
}
