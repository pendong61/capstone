<?php

function user_find_by_username(PDO $pdo, string $username): ?array
{
    $sql = "SELECT user_id, username, password_hash, full_name, position, contact_number, role, status, last_login
            FROM users
            WHERE username = :username
            LIMIT 1";
    $statement = $pdo->prepare($sql);
    $statement->execute([':username' => $username]);
    $row = $statement->fetch();
    return $row ?: null;
}

function user_find_by_id(PDO $pdo, int $userId): ?array
{
    $sql = "SELECT user_id, username, full_name, position, contact_number, role, status, last_login, created_at
            FROM users
            WHERE user_id = :user_id
            LIMIT 1";
    $statement = $pdo->prepare($sql);
    $statement->execute([':user_id' => $userId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function user_get_all(PDO $pdo, string $search = ''): array
{
    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(username LIKE :search_username OR full_name LIKE :search_name OR position LIKE :search_position)";
        $params[':search_username'] = '%' . $search . '%';
        $params[':search_name'] = '%' . $search . '%';
        $params[':search_position'] = '%' . $search . '%';
    }

    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT user_id, username, full_name, position, contact_number, role, status, last_login, created_at
            FROM users
            {$where}
            ORDER BY role ASC, full_name ASC";
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function user_username_exists(PDO $pdo, string $username, int $excludeId = 0): bool
{
    $sql = "SELECT COUNT(*) FROM users WHERE username = :username AND user_id <> :exclude_id";
    $statement = $pdo->prepare($sql);
    $statement->execute([':username' => $username, ':exclude_id' => $excludeId]);
    return (int) $statement->fetchColumn() > 0;
}

function user_create(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO users (username, password_hash, full_name, position, contact_number, role, status)
            VALUES (:username, :password_hash, :full_name, :position, :contact_number, :role, :status)";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':username'       => $data['username'],
        ':password_hash'  => password_hash($data['password'], PASSWORD_BCRYPT),
        ':full_name'      => $data['full_name'],
        ':position'       => $data['position'],
        ':contact_number' => $data['contact_number'],
        ':role'           => $data['role'],
        ':status'         => $data['status'],
    ]);
    return (int) $pdo->lastInsertId();
}

function user_update(PDO $pdo, int $userId, array $data): bool
{
    $sql = "UPDATE users
            SET username = :username,
                full_name = :full_name,
                position = :position,
                contact_number = :contact_number,
                role = :role,
                status = :status
            WHERE user_id = :user_id";
    $statement = $pdo->prepare($sql);
    return $statement->execute([
        ':username'       => $data['username'],
        ':full_name'      => $data['full_name'],
        ':position'       => $data['position'],
        ':contact_number' => $data['contact_number'],
        ':role'           => $data['role'],
        ':status'         => $data['status'],
        ':user_id'        => $userId,
    ]);
}

function user_update_password(PDO $pdo, int $userId, string $password): bool
{
    $sql = "UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id";
    $statement = $pdo->prepare($sql);
    return $statement->execute([
        ':password_hash' => password_hash($password, PASSWORD_BCRYPT),
        ':user_id'       => $userId,
    ]);
}

function user_update_last_login(PDO $pdo, int $userId): bool
{
    $sql = "UPDATE users SET last_login = NOW() WHERE user_id = :user_id";
    $statement = $pdo->prepare($sql);
    return $statement->execute([':user_id' => $userId]);
}

function user_delete(PDO $pdo, int $userId): bool
{
    $sql = "DELETE FROM users WHERE user_id = :user_id";
    $statement = $pdo->prepare($sql);
    return $statement->execute([':user_id' => $userId]);
}

function user_count_admins(PDO $pdo): int
{
    $sql = "SELECT COUNT(*) FROM users WHERE role = 'Admin' AND status = 'Active'";
    return (int) $pdo->query($sql)->fetchColumn();
}

function user_count_all(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
}
