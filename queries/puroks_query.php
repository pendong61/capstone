<?php

function purok_get_all(PDO $pdo): array
{
    $sql = "SELECT p.purok_id,
                   p.purok_name,
                   p.sitio,
                   p.description,
                   p.created_at,
                   (SELECT COUNT(*) FROM households h WHERE h.purok_id = p.purok_id) AS household_count,
                   (SELECT COUNT(*) FROM residents r
                     INNER JOIN households h2 ON h2.household_id = r.household_id
                     WHERE h2.purok_id = p.purok_id AND r.status = 'Active') AS resident_count
            FROM puroks p
            ORDER BY p.purok_name ASC";
    return $pdo->query($sql)->fetchAll();
}

function purok_get_options(PDO $pdo): array
{
    return $pdo->query("SELECT purok_id, purok_name, sitio FROM puroks ORDER BY purok_name ASC")->fetchAll();
}

function purok_find_by_id(PDO $pdo, int $purokId): ?array
{
    $statement = $pdo->prepare("SELECT purok_id, purok_name, sitio, description FROM puroks WHERE purok_id = :purok_id LIMIT 1");
    $statement->execute([':purok_id' => $purokId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function purok_name_exists(PDO $pdo, string $name, int $excludeId = 0): bool
{
    $statement = $pdo->prepare("SELECT COUNT(*) FROM puroks WHERE purok_name = :purok_name AND purok_id <> :exclude_id");
    $statement->execute([':purok_name' => $name, ':exclude_id' => $excludeId]);
    return (int) $statement->fetchColumn() > 0;
}

function purok_create(PDO $pdo, array $data): int
{
    $statement = $pdo->prepare("INSERT INTO puroks (purok_name, sitio, description) VALUES (:purok_name, :sitio, :description)");
    $statement->execute([
        ':purok_name'  => $data['purok_name'],
        ':sitio'       => $data['sitio'],
        ':description' => $data['description'],
    ]);
    return (int) $pdo->lastInsertId();
}

function purok_update(PDO $pdo, int $purokId, array $data): bool
{
    $sql = "UPDATE puroks SET purok_name = :purok_name, sitio = :sitio, description = :description WHERE purok_id = :purok_id";
    $statement = $pdo->prepare($sql);
    return $statement->execute([
        ':purok_name'  => $data['purok_name'],
        ':sitio'       => $data['sitio'],
        ':description' => $data['description'],
        ':purok_id'    => $purokId,
    ]);
}

function purok_delete(PDO $pdo, int $purokId): bool
{
    $statement = $pdo->prepare("DELETE FROM puroks WHERE purok_id = :purok_id");
    return $statement->execute([':purok_id' => $purokId]);
}

function purok_count_all(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM puroks")->fetchColumn();
}
