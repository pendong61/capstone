<?php

function backup_table_list(PDO $pdo): array
{
    return $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
}

function backup_generate_sql(PDO $pdo): string
{
    $output = "-- " . APP_NAME . " database backup\n";
    $output .= "-- Generated on " . date('Y-m-d H:i:s') . "\n\n";
    $output .= "SET FOREIGN_KEY_CHECKS = 0;\n";
    $output .= "SET NAMES utf8mb4;\n\n";

    foreach (backup_table_list($pdo) as $table) {
        $createStatement = $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_NUM);
        $output .= "DROP TABLE IF EXISTS `" . $table . "`;\n";
        $output .= $createStatement[1] . ";\n\n";

        $rows = $pdo->query('SELECT * FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $columns = array_map(static fn($column) => '`' . $column . '`', array_keys($row));
            $values = array_map(static function ($value) use ($pdo) {
                if ($value === null) {
                    return 'NULL';
                }
                return $pdo->quote((string) $value);
            }, array_values($row));

            $output .= 'INSERT INTO `' . $table . '` (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ");\n";
        }

        if (!empty($rows)) {
            $output .= "\n";
        }
    }

    $output .= "SET FOREIGN_KEY_CHECKS = 1;\n";

    return $output;
}

function backup_table_summary(PDO $pdo): array
{
    $summary = [];
    foreach (backup_table_list($pdo) as $table) {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
        $summary[] = ['table' => $table, 'rows' => $count];
    }
    return $summary;
}
