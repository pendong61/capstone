<?php

function audit_log_insert(PDO $pdo, array $data): bool
{
    $sql = "INSERT INTO audit_logs (user_id, username, module, action, description, ip_address)
            VALUES (:user_id, :username, :module, :action, :description, :ip_address)";
    $statement = $pdo->prepare($sql);
    return $statement->execute([
        ':user_id'     => $data['user_id'],
        ':username'    => $data['username'],
        ':module'      => $data['module'],
        ':action'      => $data['action'],
        ':description' => $data['description'],
        ':ip_address'  => $data['ip_address'],
    ]);
}

function audit_log_build_filter(array $filters): array
{
    $conditions = [];
    $params = [];

    if (!empty($filters['module'])) {
        $conditions[] = "module = :module";
        $params[':module'] = $filters['module'];
    }
    if (!empty($filters['search'])) {
        $conditions[] = "(username LIKE :search_user OR description LIKE :search_description OR action LIKE :search_action)";
        $params[':search_user'] = '%' . $filters['search'] . '%';
        $params[':search_description'] = '%' . $filters['search'] . '%';
        $params[':search_action'] = '%' . $filters['search'] . '%';
    }
    if (!empty($filters['date_from'])) {
        $conditions[] = "DATE(created_at) >= :date_from";
        $params[':date_from'] = $filters['date_from'];
    }
    if (!empty($filters['date_to'])) {
        $conditions[] = "DATE(created_at) <= :date_to";
        $params[':date_to'] = $filters['date_to'];
    }

    return [
        'where'  => $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '',
        'params' => $params,
    ];
}

function audit_log_get_filtered(PDO $pdo, array $filters, int $limit, int $offset): array
{
    $filter = audit_log_build_filter($filters);
    $sql = "SELECT log_id, user_id, username, module, action, description, ip_address, created_at
            FROM audit_logs
            {$filter['where']}
            ORDER BY created_at DESC, log_id DESC
            LIMIT :row_limit OFFSET :row_offset";
    $statement = $pdo->prepare($sql);
    foreach ($filter['params'] as $key => $value) {
        $statement->bindValue($key, $value);
    }
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->bindValue(':row_offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function audit_log_count_filtered(PDO $pdo, array $filters): int
{
    $filter = audit_log_build_filter($filters);
    $sql = "SELECT COUNT(*) FROM audit_logs {$filter['where']}";
    $statement = $pdo->prepare($sql);
    $statement->execute($filter['params']);
    return (int) $statement->fetchColumn();
}

function audit_log_modules(PDO $pdo): array
{
    return $pdo->query("SELECT DISTINCT module FROM audit_logs ORDER BY module ASC")->fetchAll(PDO::FETCH_COLUMN);
}

function audit_log_recent(PDO $pdo, int $limit = 8): array
{
    $statement = $pdo->prepare("SELECT username, module, action, description, created_at
                                FROM audit_logs
                                ORDER BY created_at DESC, log_id DESC
                                LIMIT :row_limit");
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function audit_log_clear(PDO $pdo, string $beforeDate): int
{
    $statement = $pdo->prepare("DELETE FROM audit_logs WHERE DATE(created_at) < :before_date");
    $statement->execute([':before_date' => $beforeDate]);
    return $statement->rowCount();
}

function audit_log_count_all(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
}
