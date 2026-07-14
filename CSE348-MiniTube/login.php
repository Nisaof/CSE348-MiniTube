<?php
/**
 * Nisa Off - CSE348 MiniTube
 * Authenticates users and redirects to the feed page.
 */

require_once __DIR__ . '/config.php';

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    header('Location: login.html?error=missing');
    exit;
}

$conn = db_connect();
$stmt = $conn->prepare('SELECT user_id, full_name FROM users WHERE username = ? AND password = ? LIMIT 1');
$stmt->bind_param('ss', $username, $password);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$user) {
    header('Location: login.html?error=invalid');
    exit;
}

header('Location: feed.php?user_id=' . (int) $user['user_id']);
exit;
