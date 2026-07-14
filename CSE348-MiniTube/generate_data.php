<?php
/**
 * Nisa Off - CSE348 MiniTube
 * Reads text files from /data and writes seed.sql with INSERT statements.
 */

const USER_COUNT = 100;
const CHANNEL_COUNT = 50;
const VIDEO_COUNT = 200;
const SUBSCRIPTION_COUNT = 120;
const COMMENT_COUNT = 150;
const REPLY_COUNT = 25;

function read_lines(string $path): array
{
    if (!file_exists($path)) {
        die('Missing data file: ' . $path);
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_values(array_filter(array_map('trim', $lines)));
}

function pick(array $items, int $index): string
{
    return $items[$index % count($items)];
}

function sql_quote(?string $value): string
{
    if ($value === null) {
        return 'NULL';
    }
    return "'" . str_replace("'", "''", $value) . "'";
}

function random_date(int $yearStart, int $yearEnd): string
{
    $start = strtotime($yearStart . '-01-01');
    $end = strtotime($yearEnd . '-12-31');
    $ts = random_int($start, $end);
    return date('Y-m-d', $ts);
}

function random_datetime(int $daysBackMax = 800): string
{
    $ts = time() - random_int(0, $daysBackMax * 86400);
    return date('Y-m-d H:i:s', $ts);
}

function transliterate_turkish(string $text): string
{
    $map = [
        'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
    ];

    return strtr($text, $map);
}

function username_from_first(string $first, int $userId): string
{
    $asciiFirst = transliterate_turkish($first);
    $username = strtolower($asciiFirst);
    $username = preg_replace('/[^a-z0-9]/', '', $username);

    if ($username === '') {
        $username = 'user';
    }

    return $username . $userId;
}

$dataDir = __DIR__ . '/data';
$firstNames = read_lines($dataDir . '/first_names.txt');
$lastNames = read_lines($dataDir . '/last_names.txt');
$countries = read_lines($dataDir . '/countries.txt');
$categories = read_lines($dataDir . '/categories.txt');
$prefixes = read_lines($dataDir . '/channel_prefixes.txt');
$titles = read_lines($dataDir . '/video_titles.txt');
$bodies = read_lines($dataDir . '/comment_bodies.txt');
$youtubeUrls = read_lines($dataDir . '/youtube_urls.txt');

$lines = [];
$lines[] = '-- Nisa Off - MiniTube seed data';
$lines[] = 'SET NAMES utf8mb4;';
$lines[] = '';

for ($i = 1; $i <= USER_COUNT; $i++) {
    $first = pick($firstNames, $i - 1);
    $last = pick($lastNames, ($i - 1) * 3);

    $username = username_from_first($first, $i);
    $password = 'pass' . $i;
    $fullName = $first . ' ' . $last;
    $email = $username . '@minitube.edu';
    $country = pick($countries, $i * 2);
    $joinedOn = random_date(2018, 2025);
    $bio = 'MiniTube member #' . $i . ' from ' . $country . '.';
    $userImage = 'https://i.pravatar.cc/150?u=user' . $i;

    $lines[] = 'INSERT INTO users (user_id, username, password, user_image, full_name, email, country, joined_on, bio) VALUES ('
        . $i . ', '
        . sql_quote($username) . ', '
        . sql_quote($password) . ', '
        . sql_quote($userImage) . ', '
        . sql_quote($fullName) . ', '
        . sql_quote($email) . ', '
        . sql_quote($country) . ', '
        . sql_quote($joinedOn) . ', '
        . sql_quote($bio) . ');';
}

$lines[] = '';

for ($i = 1; $i <= CHANNEL_COUNT; $i++) {
    $ownerId = $i;
    $name = pick($prefixes, $i) . ' ' . pick($categories, $i * 5);
    $description = ($i % 7 === 0) ? null : 'Channel about ' . strtolower($name) . ' content.';
    $channelImage = 'https://picsum.photos/seed/channel' . $i . '/200/200';
    $createdOn = random_date(2019, 2025);
    $category = pick($categories, $i);

    $lines[] = 'INSERT INTO channels (channel_id, owner_id, channel_image, name, description, created_on, category) VALUES ('
        . $i . ', '
        . $ownerId . ', '
        . sql_quote($channelImage) . ', '
        . sql_quote($name) . ', '
        . ($description === null ? 'NULL' : sql_quote($description)) . ', '
        . sql_quote($createdOn) . ', '
        . sql_quote($category) . ');';
}

$lines[] = '';

for ($i = 1; $i <= VIDEO_COUNT; $i++) {
    $channelId = (($i - 1) % CHANNEL_COUNT) + 1;
    $title = pick($titles, $i) . ' #' . $i;
    $description = 'Description for video ' . $i . ' on channel ' . $channelId . '.';
    $url = pick($youtubeUrls, $i);
    $duration = random_int(45, 3600);
    $uploadedAt = random_datetime(500);
    $views = random_int(10, 5000);
    $likes = random_int(0, (int) ($views * 0.2));

    $lines[] = 'INSERT INTO videos (video_id, channel_id, title, description, url, duration_seconds, uploaded_at, view_count, like_count) VALUES ('
        . $i . ', '
        . $channelId . ', '
        . sql_quote($title) . ', '
        . sql_quote($description) . ', '
        . sql_quote($url) . ', '
        . $duration . ', '
        . sql_quote($uploadedAt) . ', '
        . $views . ', '
        . $likes . ');';
}

$lines[] = '';

$subscriptionPairs = [];
for ($i = 1; $i <= SUBSCRIPTION_COUNT; $i++) {
    do {
        $subscriberId = random_int(1, USER_COUNT);
        $channelId = random_int(1, CHANNEL_COUNT);
        $key = $subscriberId . '-' . $channelId;
    } while (isset($subscriptionPairs[$key]) || $subscriberId === $channelId);
    // channel_id equals owner_id in seed data, so this also blocks self-subscription.

    $subscriptionPairs[$key] = true;
    $subscribedAt = random_datetime(600);

    $lines[] = 'INSERT INTO subscriptions (subscription_id, subscriber_id, channel_id, subscribed_at) VALUES ('
        . $i . ', '
        . $subscriberId . ', '
        . $channelId . ', '
        . sql_quote($subscribedAt) . ');';
}

$lines[] = '';

$topLevelIds = [];
for ($i = 1; $i <= COMMENT_COUNT; $i++) {
    $videoId = random_int(1, VIDEO_COUNT);
    $userId = random_int(1, USER_COUNT);
    $parentId = null;

    if ($i > (COMMENT_COUNT - REPLY_COUNT)) {
        $parentId = $topLevelIds[array_rand($topLevelIds)];
    } else {
        $topLevelIds[] = $i;
    }

    $body = pick($bodies, $i);
    $postedAt = random_datetime(400);

    $lines[] = 'INSERT INTO comments (comment_id, video_id, user_id, parent_comment_id, body, posted_at) VALUES ('
        . $i . ', '
        . $videoId . ', '
        . $userId . ', '
        . ($parentId === null ? 'NULL' : (string) $parentId) . ', '
        . sql_quote($body) . ', '
        . sql_quote($postedAt) . ');';
}

$seedPath = __DIR__ . '/seed.sql';
file_put_contents($seedPath, implode(PHP_EOL, $lines) . PHP_EOL);

if (!defined('MINITUBE_SILENT_GENERATE')) {
    echo 'seed.sql generated successfully with ' . count($lines) . ' statements.';
}
