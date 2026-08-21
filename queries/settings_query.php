<?php

function settings_get_all(PDO $pdo): array
{
    $rows = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function settings_get(PDO $pdo, string $key, string $default = ''): string
{
    $statement = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = :key LIMIT 1");
    $statement->execute([':key' => $key]);
    $value = $statement->fetchColumn();
    return $value === false ? $default : (string) $value;
}

function settings_save(PDO $pdo, string $key, string $value): bool
{
    $sql = "INSERT INTO system_settings (setting_key, setting_value)
            VALUES (:key, :value)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
    $statement = $pdo->prepare($sql);
    return $statement->execute([':key' => $key, ':value' => $value]);
}
