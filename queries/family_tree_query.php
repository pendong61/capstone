<?php

function family_tree_fetch_nodes(PDO $pdo): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo,
                   r.birthdate, r.civil_status, r.status, r.occupation, r.educational_attainment,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age,
                   r.household_id, h.household_number, h.family_name, p.purok_name
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id";
    $rows = $pdo->query($sql)->fetchAll();

    $nodes = [];
    foreach ($rows as $row) {
        $row['resident_id'] = (int) $row['resident_id'];
        $row['age'] = (int) $row['age'];
        $nodes[$row['resident_id']] = $row;
    }
    return $nodes;
}

function family_tree_fetch_edges(PDO $pdo): array
{
    $sql = "SELECT relationship_id, person_id, relative_id, relationship_type FROM relationships";
    $rows = $pdo->query($sql)->fetchAll();

    $edges = [];
    foreach ($rows as $row) {
        $edges[] = [
            'relationship_id'   => (int) $row['relationship_id'],
            'person_id'         => (int) $row['person_id'],
            'relative_id'       => (int) $row['relative_id'],
            'relationship_type' => $row['relationship_type'],
        ];
    }
    return $edges;
}

function family_tree_root_candidates(PDO $pdo): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex,
                   r.birthdate, TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age,
                   h.household_number, p.purok_name,
                   (SELECT COUNT(*) FROM relationships c WHERE c.person_id = r.resident_id AND c.relationship_type = 'Parent') AS child_count
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            WHERE NOT EXISTS (
                    SELECT 1 FROM relationships pr
                    WHERE pr.relative_id = r.resident_id AND pr.relationship_type = 'Parent'
                  )
              AND EXISTS (
                    SELECT 1 FROM relationships ch
                    WHERE ch.person_id = r.resident_id AND ch.relationship_type = 'Parent'
                  )
            ORDER BY child_count DESC, r.birthdate ASC";
    return $pdo->query($sql)->fetchAll();
}

function family_tree_household_members(PDO $pdo, int $householdId): array
{
    $sql = "SELECT resident_id FROM residents WHERE household_id = :household_id";
    $statement = $pdo->prepare($sql);
    $statement->execute([':household_id' => $householdId]);
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

function family_tree_surname_members(PDO $pdo, string $surname): array
{
    $sql = "SELECT resident_id FROM residents WHERE last_name = :last_name";
    $statement = $pdo->prepare($sql);
    $statement->execute([':last_name' => $surname]);
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}
