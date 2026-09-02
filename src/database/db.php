<?php
/**
 * TrainLink database connection.
 *
 * Credentials are NOT stored in this file. Provide them in ONE of two ways:
 *
 *   1. Create `db.local.php` next to this file (git-ignored) that sets
 *      $host, $db, $user, $pass  — see db.local.example.php.
 *   2. Or set the TRAINLINK_DB_HOST / _NAME / _USER / _PASS environment
 *      variables on the server.
 *
 * The defaults below match a typical local stack (XAMPP / Laragon:
 * root user, no password) so the project still runs out of the box locally.
 */

$host    = getenv('TRAINLINK_DB_HOST') ?: 'localhost';
$db      = getenv('TRAINLINK_DB_NAME') ?: 'trainlink_db';
$user    = getenv('TRAINLINK_DB_USER') ?: 'root';
$pass    = getenv('TRAINLINK_DB_PASS') ?: '';
$charset = 'utf8mb4';

// Local / production overrides (never committed).
if (is_file(__DIR__ . '/db.local.php')) {
    require __DIR__ . '/db.local.php';
}

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
