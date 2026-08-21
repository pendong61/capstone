<?php

function relationship_exists(PDO $pdo, int $personId, int $relativeId, string $type): bool
{
    $sql = "SELECT COUNT(*) FROM relationships
            WHERE person_id = :person_id AND relative_id = :relative_id AND relationship_type = :relationship_type";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':person_id'         => $personId,
        ':relative_id'       => $relativeId,
        ':relationship_type' => $type,
    ]);
    return (int) $statement->fetchColumn() > 0;
}

function relationship_create(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO relationships (person_id, relative_id, relationship_type, is_derived, notes, created_by)
            VALUES (:person_id, :relative_id, :relationship_type, :is_derived, :notes, :created_by)";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':person_id'         => $data['person_id'],
        ':relative_id'       => $data['relative_id'],
        ':relationship_type' => $data['relationship_type'],
        ':is_derived'        => $data['is_derived'] ?? 0,
        ':notes'             => $data['notes'] ?? null,
        ':created_by'        => $data['created_by'] ?? null,
    ]);
    return (int) $pdo->lastInsertId();
}

function relationship_find_by_id(PDO $pdo, int $relationshipId): ?array
{
    $sql = "SELECT * FROM relationships WHERE relationship_id = :relationship_id LIMIT 1";
    $statement = $pdo->prepare($sql);
    $statement->execute([':relationship_id' => $relationshipId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function relationship_delete(PDO $pdo, int $relationshipId): bool
{
    $statement = $pdo->prepare("DELETE FROM relationships WHERE relationship_id = :relationship_id");
    return $statement->execute([':relationship_id' => $relationshipId]);
}

function relationship_build_filter(array $filters): array
{
    $conditions = [];
    $params = [];

    if (!empty($filters['type'])) {
        $conditions[] = "rel.relationship_type = :relationship_type";
        $params[':relationship_type'] = $filters['type'];
    }
    if (!empty($filters['search'])) {
        $conditions[] = "(CONCAT_WS(' ', a.first_name, a.last_name) LIKE :search_person
                          OR CONCAT_WS(' ', b.first_name, b.last_name) LIKE :search_relative)";
        $params[':search_person'] = '%' . $filters['search'] . '%';
        $params[':search_relative'] = '%' . $filters['search'] . '%';
    }

    return [
        'where'  => $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '',
        'params' => $params,
    ];
}

function relationship_get_filtered(PDO $pdo, array $filters, int $limit, int $offset): array
{
    $filter = relationship_build_filter($filters);
    $sql = "SELECT rel.relationship_id, rel.relationship_type, rel.notes, rel.is_derived, rel.created_at,
                   a.resident_id AS person_id, a.first_name AS person_first, a.middle_name AS person_middle,
                   a.last_name AS person_last, a.suffix AS person_suffix, a.birthdate AS person_birthdate,
                   b.resident_id AS relative_id, b.first_name AS relative_first, b.middle_name AS relative_middle,
                   b.last_name AS relative_last, b.suffix AS relative_suffix, b.birthdate AS relative_birthdate,
                   u.full_name AS encoded_by
            FROM relationships rel
            INNER JOIN residents a ON a.resident_id = rel.person_id
            INNER JOIN residents b ON b.resident_id = rel.relative_id
            LEFT JOIN users u ON u.user_id = rel.created_by
            {$filter['where']}
            ORDER BY rel.created_at DESC, rel.relationship_id DESC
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

function relationship_count_filtered(PDO $pdo, array $filters): int
{
    $filter = relationship_build_filter($filters);
    $sql = "SELECT COUNT(*)
            FROM relationships rel
            INNER JOIN residents a ON a.resident_id = rel.person_id
            INNER JOIN residents b ON b.resident_id = rel.relative_id
            {$filter['where']}";
    $statement = $pdo->prepare($sql);
    $statement->execute($filter['params']);
    return (int) $statement->fetchColumn();
}

function relationship_get_parents(PDO $pdo, int $residentId): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, rel.relationship_id
            FROM relationships rel
            INNER JOIN residents r ON r.resident_id = rel.person_id
            WHERE rel.relative_id = :resident_id AND rel.relationship_type = 'Parent'
            ORDER BY r.sex DESC";
    $statement = $pdo->prepare($sql);
    $statement->execute([':resident_id' => $residentId]);
    return $statement->fetchAll();
}

function relationship_get_children(PDO $pdo, int $residentId): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, rel.relationship_id
            FROM relationships rel
            INNER JOIN residents r ON r.resident_id = rel.relative_id
            WHERE rel.person_id = :resident_id AND rel.relationship_type = 'Parent'
            ORDER BY r.birthdate ASC";
    $statement = $pdo->prepare($sql);
    $statement->execute([':resident_id' => $residentId]);
    return $statement->fetchAll();
}

function relationship_get_spouses(PDO $pdo, int $residentId): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, rel.relationship_id, rel.notes
            FROM relationships rel
            INNER JOIN residents r ON r.resident_id = rel.relative_id
            WHERE rel.person_id = :person_id AND rel.relationship_type = 'Spouse'
            UNION
            SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, rel.relationship_id, rel.notes
            FROM relationships rel
            INNER JOIN residents r ON r.resident_id = rel.person_id
            WHERE rel.relative_id = :relative_id AND rel.relationship_type = 'Spouse'";
    $statement = $pdo->prepare($sql);
    $statement->execute([':person_id' => $residentId, ':relative_id' => $residentId]);
    return $statement->fetchAll();
}

function relationship_get_recorded_siblings(PDO $pdo, int $residentId): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, rel.relationship_id
            FROM relationships rel
            INNER JOIN residents r ON r.resident_id = rel.relative_id
            WHERE rel.person_id = :person_id AND rel.relationship_type = 'Sibling'
            UNION
            SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, rel.relationship_id
            FROM relationships rel
            INNER JOIN residents r ON r.resident_id = rel.person_id
            WHERE rel.relative_id = :relative_id AND rel.relationship_type = 'Sibling'";
    $statement = $pdo->prepare($sql);
    $statement->execute([':person_id' => $residentId, ':relative_id' => $residentId]);
    return $statement->fetchAll();
}

function relationship_get_derived_siblings(PDO $pdo, int $residentId): array
{
    $sql = "SELECT DISTINCT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo,
                   r.birthdate, TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age,
                   COUNT(DISTINCT own.person_id) AS shared_parents
            FROM relationships own
            INNER JOIN relationships other
                    ON other.person_id = own.person_id
                   AND other.relationship_type = 'Parent'
            INNER JOIN residents r ON r.resident_id = other.relative_id
            WHERE own.relative_id = :resident_id
              AND own.relationship_type = 'Parent'
              AND other.relative_id <> :exclude_id
            GROUP BY r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo, r.birthdate
            ORDER BY r.birthdate ASC";
    $statement = $pdo->prepare($sql);
    $statement->execute([':resident_id' => $residentId, ':exclude_id' => $residentId]);
    return $statement->fetchAll();
}

function relationship_get_all_edges(PDO $pdo): array
{
    $sql = "SELECT relationship_id, person_id, relative_id, relationship_type
            FROM relationships";
    return $pdo->query($sql)->fetchAll();
}

function relationship_count_all(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM relationships")->fetchColumn();
}

function relationship_count_by_type(PDO $pdo): array
{
    $sql = "SELECT relationship_type, COUNT(*) AS total
            FROM relationships
            GROUP BY relationship_type
            ORDER BY total DESC";
    return $pdo->query($sql)->fetchAll();
}

function relationship_residents_without_links(PDO $pdo): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, h.household_number
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            WHERE r.status = 'Active'
              AND NOT EXISTS (SELECT 1 FROM relationships rel WHERE rel.person_id = r.resident_id)
              AND NOT EXISTS (SELECT 1 FROM relationships rel2 WHERE rel2.relative_id = r.resident_id)
            ORDER BY r.last_name ASC";
    return $pdo->query($sql)->fetchAll();
}

function relationship_parent_count(PDO $pdo, int $residentId): int
{
    $sql = "SELECT COUNT(*) FROM relationships WHERE relative_id = :resident_id AND relationship_type = 'Parent'";
    $statement = $pdo->prepare($sql);
    $statement->execute([':resident_id' => $residentId]);
    return (int) $statement->fetchColumn();
}
