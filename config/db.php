<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

/**
 * Database connection settings for XAMPP MySQL.
 * Override via environment variables in production.
 */
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'royal_palace_queue';
const DB_USER = 'root';
const DB_PASS = '';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('RP_DB_HOST') ?: DB_HOST;
    $port = getenv('RP_DB_PORT') ?: DB_PORT;
    $name = getenv('RP_DB_NAME') ?: DB_NAME;
    $user = getenv('RP_DB_USER') ?: DB_USER;
    $pass = getenv('RP_DB_PASS');
    if ($pass === false) {
        $pass = DB_PASS;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
