<?php

function household_build_filter(array $filters): array
{
    $conditions = [];
    $params = [];

    if (!empty($filters['search'])) {
        foreach (search_words($filters['search']) as $index => $word) {
            $numberParam = ':search_number_' . $index;
            $familyParam = ':search_family_' . $index;
            $addressParam = ':search_address_' . $index;

            $conditions[] = "(CONCAT(' ', h.household_number) LIKE $numberParam
                              OR CONCAT(' ', h.family_name) LIKE $familyParam
                              OR CONCAT(' ', h.provincial_address) LIKE $addressParam)";

            $params[$numberParam] = search_pattern($word);
            $params[$familyParam] = search_pattern($word);
            $params[$addressParam] = search_pattern($word);
        }
    }
    if (!empty($filters['purok_id'])) {
        $conditions[] = "h.purok_id = :purok_id";
        $params[':purok_id'] = (int) $filters['purok_id'];
    }

    return [
        'where'  => $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '',
        'params' => $params,
    ];
}

function household_get_filtered(PDO $pdo, array $filters, int $limit, int $offset): array
{
    $filter = household_build_filter($filters);
    $sql = "SELECT h.household_id,
                   h.household_number,
                   h.family_name,
                   h.provincial_address,
                   h.ethnicity,
                   h.religion,
                   h.monthly_income,
                   h.length_of_stay,
                   h.contact_number,
                   h.house_ownership,
                   h.date_registered,
                   p.purok_name,
                   (SELECT COUNT(*) FROM residents r WHERE r.household_id = h.household_id AND r.status = 'Active') AS member_count,
                   (SELECT CONCAT(r2.first_name, ' ', r2.last_name)
                      FROM residents r2
                     WHERE r2.household_id = h.household_id AND r2.relation_to_head = 'Head'
                     LIMIT 1) AS head_name
            FROM households h
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            {$filter['where']}
            ORDER BY h.household_number ASC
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

function household_count_filtered(PDO $pdo, array $filters): int
{
    $filter = household_build_filter($filters);
    $sql = "SELECT COUNT(*) FROM households h {$filter['where']}";
    $statement = $pdo->prepare($sql);
    $statement->execute($filter['params']);
    return (int) $statement->fetchColumn();
}

function household_find_by_id(PDO $pdo, int $householdId): ?array
{
    $sql = "SELECT h.*, p.purok_name, p.sitio, u.full_name AS encoded_by
            FROM households h
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            LEFT JOIN users u ON u.user_id = h.created_by
            WHERE h.household_id = :household_id
            LIMIT 1";
    $statement = $pdo->prepare($sql);
    $statement->execute([':household_id' => $householdId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function household_get_options(PDO $pdo): array
{
    $sql = "SELECT h.household_id, h.household_number, h.family_name, p.purok_name
            FROM households h
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            ORDER BY h.household_number ASC";
    return $pdo->query($sql)->fetchAll();
}

function household_number_exists(PDO $pdo, string $number, int $excludeId = 0): bool
{
    $statement = $pdo->prepare("SELECT COUNT(*) FROM households WHERE household_number = :household_number AND household_id <> :exclude_id");
    $statement->execute([':household_number' => $number, ':exclude_id' => $excludeId]);
    return (int) $statement->fetchColumn() > 0;
}

function household_create(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO households
                (household_number, family_name, purok_id, provincial_address, ethnicity, religion,
                 monthly_income, length_of_stay, contact_number, house_ownership, water_source,
                 toilet_facility, remarks, date_registered, created_by)
            VALUES
                (:household_number, :family_name, :purok_id, :provincial_address, :ethnicity, :religion,
                 :monthly_income, :length_of_stay, :contact_number, :house_ownership, :water_source,
                 :toilet_facility, :remarks, :date_registered, :created_by)";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':household_number'   => $data['household_number'],
        ':family_name'        => $data['family_name'],
        ':purok_id'           => $data['purok_id'],
        ':provincial_address' => $data['provincial_address'],
        ':ethnicity'          => $data['ethnicity'],
        ':religion'           => $data['religion'],
        ':monthly_income'     => $data['monthly_income'],
        ':length_of_stay'     => $data['length_of_stay'],
        ':contact_number'     => $data['contact_number'],
        ':house_ownership'    => $data['house_ownership'],
        ':water_source'       => $data['water_source'],
        ':toilet_facility'    => $data['toilet_facility'],
        ':remarks'            => $data['remarks'],
        ':date_registered'    => $data['date_registered'],
        ':created_by'         => $data['created_by'],
    ]);
    return (int) $pdo->lastInsertId();
}

function household_update(PDO $pdo, int $householdId, array $data): bool
{
    $sql = "UPDATE households SET
                household_number = :household_number,
                family_name = :family_name,
                purok_id = :purok_id,
                provincial_address = :provincial_address,
                ethnicity = :ethnicity,
                religion = :religion,
                monthly_income = :monthly_income,
                length_of_stay = :length_of_stay,
                contact_number = :contact_number,
                house_ownership = :house_ownership,
                water_source = :water_source,
                toilet_facility = :toilet_facility,
                remarks = :remarks,
                date_registered = :date_registered
            WHERE household_id = :household_id";
    $statement = $pdo->prepare($sql);
    return $statement->execute([
        ':household_number'   => $data['household_number'],
        ':family_name'        => $data['family_name'],
        ':purok_id'           => $data['purok_id'],
        ':provincial_address' => $data['provincial_address'],
        ':ethnicity'          => $data['ethnicity'],
        ':religion'           => $data['religion'],
        ':monthly_income'     => $data['monthly_income'],
        ':length_of_stay'     => $data['length_of_stay'],
        ':contact_number'     => $data['contact_number'],
        ':house_ownership'    => $data['house_ownership'],
        ':water_source'       => $data['water_source'],
        ':toilet_facility'    => $data['toilet_facility'],
        ':remarks'            => $data['remarks'],
        ':date_registered'    => $data['date_registered'],
        ':household_id'       => $householdId,
    ]);
}

function household_delete(PDO $pdo, int $householdId): bool
{
    $statement = $pdo->prepare("DELETE FROM households WHERE household_id = :household_id");
    return $statement->execute([':household_id' => $householdId]);
}

function household_get_members(PDO $pdo, int $householdId): array
{
    $sql = "SELECT resident_id, first_name, middle_name, last_name, suffix, photo, relation_to_head,
                   relation_other_detail, sex, birthdate, civil_status, educational_attainment,
                   occupation, employment_status, school_name, youth_classification, status
            FROM residents
            WHERE household_id = :household_id
            ORDER BY FIELD(relation_to_head,'Head','Husband/Wife','Father/Mother','Uncle/Auntie','Son/Daughter','Other'), birthdate ASC";
    $statement = $pdo->prepare($sql);
    $statement->execute([':household_id' => $householdId]);
    return $statement->fetchAll();
}

function household_count_all(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM households")->fetchColumn();
}

function household_has_head(PDO $pdo, int $householdId, int $excludeResidentId = 0): bool
{
    $sql = "SELECT COUNT(*) FROM residents
            WHERE household_id = :household_id AND relation_to_head = 'Head' AND resident_id <> :exclude_id";
    $statement = $pdo->prepare($sql);
    $statement->execute([':household_id' => $householdId, ':exclude_id' => $excludeResidentId]);
    return (int) $statement->fetchColumn() > 0;
}
