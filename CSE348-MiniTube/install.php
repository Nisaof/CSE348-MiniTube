<?php
/**
 * Nisa Off - CSE348 MiniTube
 * Creates database, tables, generates seed data and inserts rows.
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');

$servername = DB_HOST;
$username = DB_USER;
$password = DB_PASS;

$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$sql = 'CREATE DATABASE IF NOT EXISTS ' . DB_NAME . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
if ($conn->query($sql) === false) {
    die('Error creating database: ' . $conn->error);
}

if (!$conn->select_db(DB_NAME)) {
    die('Error selecting database: ' . $conn->error);
}

$dropOrder = ['comments', 'subscriptions', 'videos', 'channels', 'users'];
foreach ($dropOrder as $table) {
    $conn->query('DROP TABLE IF EXISTS ' . $table);
}

$createUsers = <<<SQL
CREATE TABLE users (
    user_id INT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    user_image VARCHAR(500) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL,
    country VARCHAR(80) NOT NULL,
    joined_on DATE NOT NULL,
    bio TEXT NOT NULL
)
SQL;

$createChannels = <<<SQL
CREATE TABLE channels (
    channel_id INT PRIMARY KEY,
    owner_id INT NOT NULL UNIQUE,
    channel_image VARCHAR(500) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    created_on DATE NOT NULL,
    category VARCHAR(80) NOT NULL,
    CONSTRAINT fk_channel_owner FOREIGN KEY (owner_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
)
SQL;

$createVideos = <<<SQL
CREATE TABLE videos (
    video_id INT PRIMARY KEY,
    channel_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    url VARCHAR(500) NOT NULL,
    duration_seconds INT NOT NULL,
    uploaded_at DATETIME NOT NULL,
    view_count INT NOT NULL DEFAULT 0,
    like_count INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_video_channel FOREIGN KEY (channel_id) REFERENCES channels(channel_id)
        ON DELETE CASCADE ON UPDATE CASCADE
)
SQL;

$createSubscriptions = <<<SQL
CREATE TABLE subscriptions (
    subscription_id INT PRIMARY KEY,
    subscriber_id INT NOT NULL,
    channel_id INT NOT NULL,
    subscribed_at DATETIME NOT NULL,
    UNIQUE KEY uq_subscriber_channel (subscriber_id, channel_id),
    CONSTRAINT fk_subscription_user FOREIGN KEY (subscriber_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_subscription_channel FOREIGN KEY (channel_id) REFERENCES channels(channel_id)
        ON DELETE CASCADE ON UPDATE CASCADE
)
SQL;

$createComments = <<<SQL
CREATE TABLE comments (
    comment_id INT PRIMARY KEY,
    video_id INT NOT NULL,
    user_id INT NOT NULL,
    parent_comment_id INT NULL,
    body TEXT NOT NULL,
    posted_at DATETIME NOT NULL,
    CONSTRAINT fk_comment_video FOREIGN KEY (video_id) REFERENCES videos(video_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comment_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comment_parent FOREIGN KEY (parent_comment_id) REFERENCES comments(comment_id)
        ON DELETE CASCADE ON UPDATE CASCADE
)
SQL;

$tables = [$createUsers, $createChannels, $createVideos, $createSubscriptions, $createComments];
foreach ($tables as $sql) {
    if ($conn->query($sql) === false) {
        die('Error creating table: ' . $conn->error);
    }
}

define('MINITUBE_SILENT_GENERATE', true);
require_once __DIR__ . '/generate_data.php';

$seedPath = __DIR__ . '/seed.sql';
if (!file_exists($seedPath)) {
    die('seed.sql was not generated.');
}

$seedSql = file_get_contents($seedPath);
$statements = array_filter(array_map('trim', explode(';', $seedSql)));

foreach ($statements as $statement) {
    if ($statement === '' || str_starts_with($statement, '--') || str_starts_with($statement, 'SET ')) {
        if (str_starts_with($statement, 'SET ')) {
            $conn->query($statement);
        }
        continue;
    }

    if ($conn->query($statement) === false) {
        die('Error executing seed statement: ' . $conn->error . '<br><pre>' . htmlspecialchars($statement) . '</pre>');
    }
}

$conn->close();
header('Location: login.html');
exit;
