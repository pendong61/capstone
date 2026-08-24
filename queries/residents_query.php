<?php

function resident_build_filter(array $filters): array
{
    $conditions = [];
    $params = [];

    if (!empty($filters['search'])) {
        $words = search_words($filters['search']);

        foreach ($words as $index => $word) {
            $nameParam = ':search_name_' . $index;
            $workParam = ':search_work_' . $index;
            $houseParam = ':search_house_' . $index;

            $conditions[] = "(CONCAT(' ', CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix)) LIKE $nameParam
                              OR CONCAT(' ', r.occupation) LIKE $workParam
                              OR CONCAT(' ', h.household_number) LIKE $houseParam)";

            $params[$nameParam] = search_pattern($word);
            $params[$workParam] = search_pattern($word);
            $params[$houseParam] = search_pattern($word);
        }
    }
    if (!empty($filters['purok_id'])) {
        $conditions[] = "h.purok_id = :purok_id";
        $params[':purok_id'] = (int) $filters['purok_id'];
    }
    if (!empty($filters['household_id'])) {
        $conditions[] = "r.household_id = :household_id";
        $params[':household_id'] = (int) $filters['household_id'];
    }
    if (!empty($filters['sex'])) {
        $conditions[] = "r.sex = :sex";
        $params[':sex'] = $filters['sex'];
    }
    if (!empty($filters['civil_status'])) {
        $conditions[] = "r.civil_status = :civil_status";
        $params[':civil_status'] = $filters['civil_status'];
    }
    if (!empty($filters['employment_status'])) {
        $conditions[] = "r.employment_status = :employment_status";
        $params[':employment_status'] = $filters['employment_status'];
    }
    if (!empty($filters['educational_attainment'])) {
        $conditions[] = "r.educational_attainment = :educational_attainment";
        $params[':educational_attainment'] = $filters['educational_attainment'];
    }
    if (!empty($filters['status'])) {
        $conditions[] = "r.status = :status";
        $params[':status'] = $filters['status'];
    }
    if (isset($filters['age_min']) && $filters['age_min'] !== '') {
        $conditions[] = "TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) >= :age_min";
        $params[':age_min'] = (int) $filters['age_min'];
    }
    if (isset($filters['age_max']) && $filters['age_max'] !== '') {
        $conditions[] = "TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) <= :age_max";
        $params[':age_max'] = (int) $filters['age_max'];
    }
    if (!empty($filters['is_voter'])) {
        $conditions[] = "r.is_voter = 1";
    }
    if (!empty($filters['is_pwd'])) {
        $conditions[] = "r.is_pwd = 1";
    }
    if (!empty($filters['is_fourps'])) {
        $conditions[] = "r.is_fourps = 1";
    }

    return [
        'where'  => $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '',
        'params' => $params,
    ];
}

function resident_get_filtered(PDO $pdo, array $filters, int $limit, int $offset): array
{
    $filter = resident_build_filter($filters);
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.photo,
                   r.sex, r.birthdate, r.civil_status, r.educational_attainment, r.occupation,
                   r.employment_status, r.school_name, r.youth_classification, r.relation_to_head,
                   r.status, r.is_voter, r.is_pwd, r.is_fourps, r.contact_number,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age,
                   h.household_number, h.family_name, p.purok_name
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            {$filter['where']}
            ORDER BY r.last_name ASC, r.first_name ASC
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

function resident_count_filtered(PDO $pdo, array $filters): int
{
    $filter = resident_build_filter($filters);
    $sql = "SELECT COUNT(*)
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            {$filter['where']}";
    $statement = $pdo->prepare($sql);
    $statement->execute($filter['params']);
    return (int) $statement->fetchColumn();
}

function resident_export_filtered(PDO $pdo, array $filters): array
{
    $filter = resident_build_filter($filters);
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex,
                   r.birthdate, TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, r.civil_status,
                   r.relation_to_head, r.educational_attainment, r.school_name, r.occupation,
                   r.employment_status, r.youth_classification, r.contact_number, r.status,
                   h.household_number, p.purok_name
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            {$filter['where']}
            ORDER BY p.purok_name ASC, h.household_number ASC, r.last_name ASC";
    $statement = $pdo->prepare($sql);
    $statement->execute($filter['params']);
    return $statement->fetchAll();
}

function resident_find_by_id(PDO $pdo, int $residentId): ?array
{
    $sql = "SELECT r.*, TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age,
                   h.household_number, h.family_name, h.provincial_address, h.monthly_income AS household_income,
                   h.length_of_stay, h.house_ownership, p.purok_name, p.purok_id, u.full_name AS encoded_by
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            LEFT JOIN users u ON u.user_id = r.created_by
            WHERE r.resident_id = :resident_id
            LIMIT 1";
    $statement = $pdo->prepare($sql);
    $statement->execute([':resident_id' => $residentId]);
    $row = $statement->fetch();
    return $row ?: null;
}

function resident_exists(PDO $pdo, string $firstName, ?string $middleName, string $lastName, string $birthdate, int $excludeId = 0): bool
{
    $sql = "SELECT COUNT(*) FROM residents
            WHERE first_name = :first_name
              AND IFNULL(middle_name,'') = :middle_name
              AND last_name = :last_name
              AND birthdate = :birthdate
              AND resident_id <> :exclude_id";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':first_name'  => $firstName,
        ':middle_name' => $middleName ?? '',
        ':last_name'   => $lastName,
        ':birthdate'   => $birthdate,
        ':exclude_id'  => $excludeId,
    ]);
    return (int) $statement->fetchColumn() > 0;
}

function resident_exists_by_name_and_birthdate(PDO $pdo, string $firstName, string $lastName, string $birthdate, int $excludeId = 0): bool
{
    $sql = "SELECT COUNT(*) FROM residents
            WHERE first_name = :first_name
              AND last_name = :last_name
              AND birthdate = :birthdate
              AND resident_id <> :exclude_id";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':first_name' => $firstName,
        ':last_name'  => $lastName,
        ':birthdate'  => $birthdate,
        ':exclude_id' => $excludeId,
    ]);
    return (int) $statement->fetchColumn() > 0;
}

function resident_find_similar(PDO $pdo, string $firstName, string $lastName, int $excludeId = 0): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.birthdate, r.sex,
                   h.household_number, p.purok_name
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            WHERE SOUNDEX(r.first_name) = SOUNDEX(:first_name)
              AND SOUNDEX(r.last_name) = SOUNDEX(:last_name)
              AND r.resident_id <> :exclude_id
            ORDER BY r.last_name ASC
            LIMIT 10";
    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':first_name' => $firstName,
        ':last_name'  => $lastName,
        ':exclude_id' => $excludeId,
    ]);
    return $statement->fetchAll();
}

function resident_create(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO residents
                (household_id, first_name, middle_name, last_name, suffix, relation_to_head,
                 relation_other_detail, sex, birthdate, birthplace, civil_status, educational_attainment,
                 school_name, occupation, employment_status, youth_classification, monthly_income,
                 contact_number, religion, ethnicity, is_voter, is_pwd, is_solo_parent, is_fourps,
                 status, date_registered, remarks, photo, created_by)
            VALUES
                (:household_id, :first_name, :middle_name, :last_name, :suffix, :relation_to_head,
                 :relation_other_detail, :sex, :birthdate, :birthplace, :civil_status, :educational_attainment,
                 :school_name, :occupation, :employment_status, :youth_classification, :monthly_income,
                 :contact_number, :religion, :ethnicity, :is_voter, :is_pwd, :is_solo_parent, :is_fourps,
                 :status, :date_registered, :remarks, :photo, :created_by)";
    $statement = $pdo->prepare($sql);
    $statement->execute(resident_bind_data($data));
    return (int) $pdo->lastInsertId();
}

function resident_update(PDO $pdo, int $residentId, array $data): bool
{
    $sql = "UPDATE residents SET
                household_id = :household_id,
                first_name = :first_name,
                middle_name = :middle_name,
                last_name = :last_name,
                suffix = :suffix,
                relation_to_head = :relation_to_head,
                relation_other_detail = :relation_other_detail,
                sex = :sex,
                birthdate = :birthdate,
                birthplace = :birthplace,
                civil_status = :civil_status,
                educational_attainment = :educational_attainment,
                school_name = :school_name,
                occupation = :occupation,
                employment_status = :employment_status,
                youth_classification = :youth_classification,
                monthly_income = :monthly_income,
                contact_number = :contact_number,
                religion = :religion,
                ethnicity = :ethnicity,
                is_voter = :is_voter,
                is_pwd = :is_pwd,
                is_solo_parent = :is_solo_parent,
                is_fourps = :is_fourps,
                status = :status,
                date_registered = :date_registered,
                remarks = :remarks,
                photo = :photo,
                created_by = :created_by
            WHERE resident_id = :resident_id";
    $statement = $pdo->prepare($sql);
    $params = resident_bind_data($data);
    $params[':resident_id'] = $residentId;
    return $statement->execute($params);
}

function resident_bind_data(array $data): array
{
    return [
        ':household_id'           => $data['household_id'],
        ':first_name'             => $data['first_name'],
        ':middle_name'            => $data['middle_name'],
        ':last_name'              => $data['last_name'],
        ':suffix'                 => $data['suffix'],
        ':relation_to_head'       => $data['relation_to_head'],
        ':relation_other_detail'  => $data['relation_other_detail'],
        ':sex'                    => $data['sex'],
        ':birthdate'              => $data['birthdate'],
        ':birthplace'             => $data['birthplace'],
        ':civil_status'           => $data['civil_status'],
        ':educational_attainment' => $data['educational_attainment'],
        ':school_name'            => $data['school_name'],
        ':occupation'             => $data['occupation'],
        ':employment_status'      => $data['employment_status'],
        ':youth_classification'   => $data['youth_classification'],
        ':monthly_income'         => $data['monthly_income'],
        ':contact_number'         => $data['contact_number'],
        ':religion'               => $data['religion'],
        ':ethnicity'              => $data['ethnicity'],
        ':is_voter'               => $data['is_voter'],
        ':is_pwd'                 => $data['is_pwd'],
        ':is_solo_parent'         => $data['is_solo_parent'],
        ':is_fourps'              => $data['is_fourps'],
        ':status'                 => $data['status'],
        ':date_registered'        => $data['date_registered'],
        ':remarks'                => $data['remarks'],
        ':photo'                  => $data['photo'] ?? null,
        ':created_by'             => $data['created_by'],
    ];
}

function resident_delete(PDO $pdo, int $residentId): bool
{
    $statement = $pdo->prepare("DELETE FROM residents WHERE resident_id = :resident_id");
    return $statement->execute([':resident_id' => $residentId]);
}

function resident_get_options(PDO $pdo, int $excludeId = 0): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.birthdate,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age, h.household_number
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            WHERE r.resident_id <> :exclude_id
            ORDER BY r.last_name ASC, r.first_name ASC";
    $statement = $pdo->prepare($sql);
    $statement->execute([':exclude_id' => $excludeId]);
    return $statement->fetchAll();
}

function resident_quick_search(PDO $pdo, string $keyword, int $limit = 12): array
{
    $clauses = [];
    $bindings = [];
    foreach (search_words($keyword) as $index => $word) {
        $name = ':keyword_' . $index;
        $clauses[] = "CONCAT(' ', CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name, r.suffix)) LIKE $name";
        $bindings[$name] = search_pattern($word);
    }
    $where = $clauses ? implode(' AND ', $clauses) : '1 = 1';

    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex,
                   TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age,
                   h.household_number, p.purok_name
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            WHERE $where
            ORDER BY r.last_name ASC
            LIMIT :row_limit";
    $statement = $pdo->prepare($sql);
    foreach ($bindings as $name => $value) {
        $statement->bindValue($name, $value);
    }
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function resident_get_all_basic(PDO $pdo): array
{
    $sql = "SELECT resident_id, first_name, middle_name, last_name, suffix, sex, birthdate,
                   civil_status, household_id, status,
                   TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) AS age
            FROM residents
            ORDER BY resident_id ASC";
    return $pdo->query($sql)->fetchAll();
}

function resident_count_all(PDO $pdo): int
{
    return (int) $pdo->query("SELECT COUNT(*) FROM residents WHERE status = 'Active'")->fetchColumn();
}

function resident_get_surnames(PDO $pdo): array
{
    $sql = "SELECT last_name, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active'
            GROUP BY last_name
            ORDER BY total DESC, last_name ASC";
    return $pdo->query($sql)->fetchAll();
}

function resident_get_by_surname(PDO $pdo, string $surname): array
{
    $sql = "SELECT resident_id, first_name, middle_name, last_name, suffix, sex, birthdate,
                   TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) AS age
            FROM residents
            WHERE last_name = :last_name
            ORDER BY birthdate ASC";
    $statement = $pdo->prepare($sql);
    $statement->execute([':last_name' => $surname]);
    return $statement->fetchAll();
}

function resident_recent(PDO $pdo, int $limit = 6): array
{
    $sql = "SELECT r.resident_id, r.first_name, r.middle_name, r.last_name, r.suffix, r.sex, r.photo,
                   r.created_at, TIMESTAMPDIFF(YEAR, r.birthdate, CURDATE()) AS age,
                   h.household_number, p.purok_name
            FROM residents r
            LEFT JOIN households h ON h.household_id = r.household_id
            LEFT JOIN puroks p ON p.purok_id = h.purok_id
            ORDER BY r.created_at DESC, r.resident_id DESC
            LIMIT :row_limit";
    $statement = $pdo->prepare($sql);
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}
