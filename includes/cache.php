<?php

function cache_directory(): string
{
    static $directory = null;

    if ($directory !== null) {
        return $directory;
    }

    $candidate = APP_ROOT . '/cache';

    if (!is_dir($candidate)) {
        @mkdir($candidate, 0755, true);
    }

    if (is_dir($candidate) && is_writable($candidate)) {
        $directory = $candidate;
        return $directory;
    }

    $directory = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bdps-cache';

    if (!is_dir($directory)) {
        @mkdir($directory, 0700, true);
    }

    return $directory;
}

function cache_is_usable(): bool
{
    static $usable = null;

    if ($usable !== null) {
        return $usable;
    }

    $directory = cache_directory();
    $usable = is_dir($directory) && is_writable($directory);

    return $usable;
}

function cache_data_version(PDO $pdo): string
{
    static $version = null;

    if ($version !== null) {
        return $version;
    }

    $sql = "SELECT CONCAT_WS('-',
                (SELECT COUNT(*) FROM residents),
                (SELECT COALESCE(MAX(UNIX_TIMESTAMP(updated_at)), 0) FROM residents),
                (SELECT COUNT(*) FROM households),
                (SELECT COALESCE(MAX(UNIX_TIMESTAMP(updated_at)), 0) FROM households),
                (SELECT COUNT(*) FROM relationships),
                (SELECT COALESCE(MAX(UNIX_TIMESTAMP(created_at)), 0) FROM relationships),
                (SELECT COUNT(*) FROM puroks)
            ) AS stamp";

    try {
        $version = (string) $pdo->query($sql)->fetchColumn();
    } catch (PDOException $exception) {
        $version = 'nocache-' . time();
    }

    return $version;
}

function cache_remember(PDO $pdo, string $key, callable $producer)
{
    if (!cache_is_usable()) {
        return $producer();
    }

    $version = cache_data_version($pdo);

    if (str_starts_with($version, 'nocache-')) {
        return $producer();
    }

    $file = cache_directory() . DIRECTORY_SEPARATOR . 'v' . md5($version . '|' . $key) . '.cache';

    if (is_file($file)) {
        $payload = @file_get_contents($file);
        if ($payload !== false) {
            $value = @unserialize($payload);
            if ($value !== false || $payload === serialize(false)) {
                return $value;
            }
        }
    }

    $value = $producer();

    $temporary = $file . '.' . getmypid() . '.tmp';
    if (@file_put_contents($temporary, serialize($value)) !== false) {
        @rename($temporary, $file);
    }

    cache_prune();

    return $value;
}

function cache_prune(int $keep = 120): void
{
    static $pruned = false;

    if ($pruned) {
        return;
    }

    $pruned = true;

    $files = @glob(cache_directory() . DIRECTORY_SEPARATOR . '*.cache');

    if ($files === false || count($files) <= $keep) {
        return;
    }

    usort($files, static fn ($a, $b) => filemtime($a) <=> filemtime($b));

    foreach (array_slice($files, 0, count($files) - $keep) as $stale) {
        @unlink($stale);
    }
}

function clan_lead_map(PDO $pdo, array $clans): array
{
    $labels = [];
    foreach ($clans as $clan) {
        $label = (string) ($clan['label'] ?? '');
        if ($label !== '') {
            $labels[] = $label;
        }
    }

    if (empty($labels)) {
        return [];
    }

    $placeholders = [];
    $parameters = [];
    foreach (array_values($labels) as $index => $label) {
        $name = ':clan_' . $index;
        $placeholders[] = $name;
        $parameters[$name] = $label;
    }

    $sql = "SELECT last_name, MIN(resident_id) AS resident_id
            FROM residents
            WHERE status = 'Active' AND last_name IN (" . implode(', ', $placeholders) . ")
            GROUP BY last_name";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    $map = [];
    foreach ($statement->fetchAll() as $row) {
        $map[$row['last_name']] = (int) $row['resident_id'];
    }

    return $map;
}
