<?php

function stats_population_summary(PDO $pdo): array
{
    $sql = "SELECT
                (SELECT COUNT(*) FROM residents WHERE status = 'Active') AS total_population,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND sex = 'Male') AS total_male,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND sex = 'Female') AS total_female,
                (SELECT COUNT(*) FROM households) AS total_households,
                (SELECT COUNT(*) FROM puroks) AS total_puroks,
                (SELECT COUNT(*) FROM relationships) AS total_relationships,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) < 18) AS total_minors,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 15 AND 30) AS total_youth,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= 60) AS total_seniors,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND is_voter = 1) AS total_voters,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND is_pwd = 1) AS total_pwd,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND is_solo_parent = 1) AS total_solo_parents,
                (SELECT COUNT(*) FROM residents WHERE status = 'Active' AND is_fourps = 1) AS total_fourps,
                (SELECT IFNULL(ROUND(AVG(monthly_income), 2), 0) FROM households) AS average_income";
    return $pdo->query($sql)->fetch() ?: [];
}

function stats_by_sex(PDO $pdo): array
{
    $sql = "SELECT sex AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active'
            GROUP BY sex
            ORDER BY total DESC";
    return $pdo->query($sql)->fetchAll();
}

function stats_by_civil_status(PDO $pdo): array
{
    $sql = "SELECT civil_status AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active'
            GROUP BY civil_status
            ORDER BY total DESC";
    return $pdo->query($sql)->fetchAll();
}

function stats_by_employment(PDO $pdo): array
{
    $sql = "SELECT employment_status AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active'
            GROUP BY employment_status
            ORDER BY total DESC";
    return $pdo->query($sql)->fetchAll();
}

function stats_by_education(PDO $pdo): array
{
    $sql = "SELECT educational_attainment AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active'
            GROUP BY educational_attainment
            ORDER BY total DESC";
    return $pdo->query($sql)->fetchAll();
}

function stats_education_level_groups(PDO $pdo): array
{
    $sql = "SELECT
                SUM(CASE WHEN educational_attainment IN ('None') THEN 1 ELSE 0 END) AS no_education,
                SUM(CASE WHEN educational_attainment IN ('Day Care','Pre-School') THEN 1 ELSE 0 END) AS pre_elementary,
                SUM(CASE WHEN educational_attainment IN ('Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6') THEN 1 ELSE 0 END) AS elementary,
                SUM(CASE WHEN educational_attainment IN ('Grade 7','Grade 8','Grade 9','Grade 10','Grade 11','Grade 12') THEN 1 ELSE 0 END) AS high_school,
                SUM(CASE WHEN educational_attainment IN ('1st Year','2nd Year','3rd Year','4th Year') THEN 1 ELSE 0 END) AS college,
                SUM(CASE WHEN educational_attainment IN ('Vocational','TESDA','ALS') THEN 1 ELSE 0 END) AS technical,
                SUM(CASE WHEN educational_attainment IN ('Masteral','Doctorate') THEN 1 ELSE 0 END) AS post_graduate
            FROM residents
            WHERE status = 'Active'";
    return $pdo->query($sql)->fetch() ?: [];
}

function stats_by_purok(PDO $pdo): array
{
    $sql = "SELECT p.purok_id,
                   p.purok_name AS label,
                   COUNT(DISTINCT h.household_id) AS households,
                   COUNT(CASE WHEN r.status = 'Active' THEN r.resident_id END) AS total,
                   COUNT(CASE WHEN r.status = 'Active' AND r.sex = 'Male' THEN r.resident_id END) AS male,
                   COUNT(CASE WHEN r.status = 'Active' AND r.sex = 'Female' THEN r.resident_id END) AS female
            FROM puroks p
            LEFT JOIN households h ON h.purok_id = p.purok_id
            LEFT JOIN residents r ON r.household_id = h.household_id
            GROUP BY p.purok_id, p.purok_name
            ORDER BY total DESC, p.purok_name ASC";
    return $pdo->query($sql)->fetchAll();
}

function stats_age_distribution(PDO $pdo): array
{
    $sql = "SELECT TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) AS age, sex, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active'
            GROUP BY age, sex";
    $rows = $pdo->query($sql)->fetchAll();

    $groups = [];
    foreach (AGE_GROUPS as $group) {
        $groups[$group['label']] = ['label' => $group['label'], 'male' => 0, 'female' => 0, 'total' => 0];
    }

    foreach ($rows as $row) {
        $label = age_group_label((int) $row['age']);
        if (!isset($groups[$label])) {
            $groups[$label] = ['label' => $label, 'male' => 0, 'female' => 0, 'total' => 0];
        }
        $count = (int) $row['total'];
        $groups[$label]['total'] += $count;
        if ($row['sex'] === 'Male') {
            $groups[$label]['male'] += $count;
        } else {
            $groups[$label]['female'] += $count;
        }
    }

    return array_values($groups);
}

function stats_top_occupations(PDO $pdo, int $limit = 10): array
{
    $sql = "SELECT occupation AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active' AND occupation IS NOT NULL AND occupation <> ''
            GROUP BY occupation
            ORDER BY total DESC, occupation ASC
            LIMIT :row_limit";
    $statement = $pdo->prepare($sql);
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function stats_youth_classification(PDO $pdo): array
{
    $sql = "SELECT youth_classification AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active' AND TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 13 AND 21
            GROUP BY youth_classification
            ORDER BY total DESC";
    return $pdo->query($sql)->fetchAll();
}

function stats_registration_trend(PDO $pdo, int $months = 12): array
{
    $sql = "SELECT DATE_FORMAT(date_registered, '%Y-%m') AS period, COUNT(*) AS total
            FROM residents
            WHERE date_registered >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
            GROUP BY period
            ORDER BY period ASC";
    $statement = $pdo->prepare($sql);
    $statement->bindValue(':months', $months, PDO::PARAM_INT);
    $statement->execute();

    $counts = [];
    foreach ($statement->fetchAll() as $row) {
        $counts[$row['period']] = (int) $row['total'];
    }

    $series = [];
    for ($step = $months - 1; $step >= 0; $step--) {
        $period = date('Y-m', strtotime('first day of -' . $step . ' month'));
        $series[] = [
            'period' => $period,
            'total'  => $counts[$period] ?? 0,
        ];
    }

    return $series;
}

function stats_household_size_distribution(PDO $pdo): array
{
    $sql = "SELECT member_count AS label, COUNT(*) AS total
            FROM (
                SELECT h.household_id, COUNT(r.resident_id) AS member_count
                FROM households h
                LEFT JOIN residents r ON r.household_id = h.household_id AND r.status = 'Active'
                GROUP BY h.household_id
            ) AS sizes
            GROUP BY member_count
            ORDER BY member_count ASC";
    return $pdo->query($sql)->fetchAll();
}

function stats_income_brackets(PDO $pdo): array
{
    $sql = "SELECT
                SUM(CASE WHEN monthly_income < 10000 THEN 1 ELSE 0 END) AS below_10k,
                SUM(CASE WHEN monthly_income >= 10000 AND monthly_income < 20000 THEN 1 ELSE 0 END) AS from_10k_to_20k,
                SUM(CASE WHEN monthly_income >= 20000 AND monthly_income < 40000 THEN 1 ELSE 0 END) AS from_20k_to_40k,
                SUM(CASE WHEN monthly_income >= 40000 THEN 1 ELSE 0 END) AS above_40k
            FROM households";
    return $pdo->query($sql)->fetch() ?: [];
}

function stats_special_sectors(PDO $pdo): array
{
    $sql = "SELECT
                SUM(CASE WHEN is_voter = 1 THEN 1 ELSE 0 END) AS voters,
                SUM(CASE WHEN is_pwd = 1 THEN 1 ELSE 0 END) AS pwd,
                SUM(CASE WHEN is_solo_parent = 1 THEN 1 ELSE 0 END) AS solo_parents,
                SUM(CASE WHEN is_fourps = 1 THEN 1 ELSE 0 END) AS fourps,
                SUM(CASE WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= 60 THEN 1 ELSE 0 END) AS seniors
            FROM residents
            WHERE status = 'Active'";
    return $pdo->query($sql)->fetch() ?: [];
}

function stats_school_enrollment(PDO $pdo): array
{
    $sql = "SELECT school_name AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active' AND school_name IS NOT NULL AND school_name <> ''
            GROUP BY school_name
            ORDER BY total DESC";
    return $pdo->query($sql)->fetchAll();
}

function stats_dependency_ratio(PDO $pdo): array
{
    $sql = "SELECT
                SUM(CASE WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) < 15 THEN 1 ELSE 0 END) AS young_dependents,
                SUM(CASE WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 15 AND 64 THEN 1 ELSE 0 END) AS working_age,
                SUM(CASE WHEN TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) > 64 THEN 1 ELSE 0 END) AS old_dependents
            FROM residents
            WHERE status = 'Active'";
    return $pdo->query($sql)->fetch() ?: [];
}

function stats_largest_clans(PDO $pdo, int $limit = 8): array
{
    $sql = "SELECT last_name AS label, COUNT(*) AS total
            FROM residents
            WHERE status = 'Active'
            GROUP BY last_name
            ORDER BY total DESC, last_name ASC
            LIMIT :row_limit";
    $statement = $pdo->prepare($sql);
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function stats_average_household_size(PDO $pdo): float
{
    $sql = "SELECT IFNULL(ROUND(AVG(member_count), 2), 0) AS average_size
            FROM (
                SELECT h.household_id, COUNT(r.resident_id) AS member_count
                FROM households h
                LEFT JOIN residents r ON r.household_id = h.household_id AND r.status = 'Active'
                GROUP BY h.household_id
            ) AS sizes";
    return (float) $pdo->query($sql)->fetchColumn();
}
