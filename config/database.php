<?php

require_once __DIR__ . '/config.php';

$servername = "localhost";
$username   = "root";
$password   = "";
$db_name    = "Capstone";

define('DB_HOST', $servername);
define('DB_USER', $username);
define('DB_PASS', $password);
define('DB_NAME', $db_name);
define('DB_CHARSET', 'utf8mb4');

class Database
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];

        try {
            self::$connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $exception) {
            http_response_code(500);
            echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
            echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
            echo '<title>Database Connection Error</title>';
            echo '<link href="' . BASE_URL . 'assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">';
            echo '</head><body class="bg-light"><div class="container py-5"><div class="card shadow-sm">';
            echo '<div class="card-body p-4">';
            echo '<h1 class="h4 text-danger">Database Connection Failed</h1>';
            echo '<p class="text-muted mb-3">The system could not connect to the MySQL database.</p>';
            echo '<pre class="bg-dark text-white p-3 rounded small">' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>';
            echo '<ol class="small text-muted mb-0">';
            echo '<li>Start Apache and MySQL from the XAMPP Control Panel.</li>';
            echo '<li>Open phpMyAdmin and import <code>database/schema.sql</code> then <code>database/seed.sql</code>.</li>';
            echo '<li>Verify the credentials inside <code>config/database.php</code>.</li>';
            echo '</ol>';
            echo '</div></div></div></body></html>';
            exit;
        }

        return self::$connection;
    }
}

function db(): PDO
{
    return Database::connect();
}
