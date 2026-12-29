<?php
/**
 * @file config/db.php
 * @part MySQL connection settings and the shared PDO connection.
 *
 * config/db.php
 * ---------------------------------------------------------------------------
 * The only place in the project that knows how to talk to MySQL.
 *
 * Every page calls db() and gets the same PDO connection back (the static
 * variable keeps it cached for the rest of the request).
 *
 * SETUP: with XAMPP the defaults below are already correct. With docker
 * compose the values arrive as environment variables instead.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

// ---- 1. Connection settings -----------------------------------------------
// The defaults match a default XAMPP install, so the file works as it is.
// docker-compose passes the same names as environment variables, which is how
// the same code runs in both places without editing anything.
define('DB_HOST',    getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT',    (int) (getenv('DB_PORT') ?: 3306));
define('DB_NAME',    getenv('DB_NAME') ?: 'northbridge_talent');
define('DB_USER',    getenv('DB_USER') ?: 'root');
define('DB_PASS',    getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');       // full Unicode, needed for Arabic names

// Set to false before publishing the project to a real server.
const APP_DEBUG  = true;

/**
 * Return a shared PDO connection to the project database.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            // Throw an exception instead of silently returning false.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // fetch() returns associative arrays: $row['full_name'].
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real MySQL prepared statements, not PHP-side string building.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        $detail = APP_DEBUG ? '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>' : '';
        exit(
            '<h1>Database connection failed</h1>'
            . '<p>Start MySQL in the XAMPP control panel, import <code>sql/schema.sql</code>, '
            . 'then check the constants in <code>config/db.php</code>.</p>'
            . $detail
        );
    }

    return $pdo;
}
