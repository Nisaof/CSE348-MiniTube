<?php
/**
 * Nisa Of - CSE348 MiniTube
 * Shared database configuration.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'mysql');
define('DB_NAME', 'nisa_off');

function db_connect(): mysqli
{
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

function require_user_id(): int
{
    if (!isset($_GET['user_id']) || !ctype_digit((string) $_GET['user_id'])) {
        die('Missing or invalid user_id. Please log in again.');
    }
    return (int) $_GET['user_id'];
}

function esc(mysqli $conn, string $value): string
{
    return htmlspecialchars($conn->real_escape_string($value), ENT_QUOTES, 'UTF-8');
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function user_param(int $userId): string
{
    return 'user_id=' . $userId;
}
