<?php
/**
 * Nisa Off - CSE348 MiniTube
 * Channel details, videos list and subscribe / unsubscribe actions.
 */

require_once __DIR__ . '/config.php';

$userId = require_user_id();
$channelId = isset($_GET['channel_id']) && ctype_digit((string) $_GET['channel_id'])
    ? (int) $_GET['channel_id']
    : 0;

if ($channelId <= 0) {
    die('Invalid channel_id.');
}

$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'subscribe') {
        $check = $conn->prepare('SELECT subscription_id FROM subscriptions WHERE subscriber_id = ? AND channel_id = ?');
        $check->bind_param('ii', $userId, $channelId);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$exists) {
            $maxIdResult = $conn->query('SELECT COALESCE(MAX(subscription_id), 0) + 1 AS next_id FROM subscriptions');
            $nextId = (int) $maxIdResult->fetch_assoc()['next_id'];
            $insert = $conn->prepare('INSERT INTO subscriptions (subscription_id, subscriber_id, channel_id, subscribed_at) VALUES (?, ?, ?, NOW())');
            $insert->bind_param('iii', $nextId, $userId, $channelId);
            $insert->execute();
            $insert->close();
        }
    } elseif ($action === 'unsubscribe') {
        $delete = $conn->prepare('DELETE FROM subscriptions WHERE subscriber_id = ? AND channel_id = ?');
        $delete->bind_param('ii', $userId, $channelId);
        $delete->execute();
        $delete->close();
    }

    header('Location: channel.php?' . user_param($userId) . '&channel_id=' . $channelId);
    exit;
}

$channelSql = "
    SELECT c.channel_id, c.name, c.channel_image, c.category, c.description, c.created_on,
           u.full_name AS owner_name, u.country AS owner_country,
           (SELECT COUNT(*) FROM subscriptions s WHERE s.channel_id = c.channel_id) AS subscriber_count
    FROM channels c
    INNER JOIN users u ON u.user_id = c.owner_id
    WHERE c.channel_id = ?
";
$channelStmt = $conn->prepare($channelSql);
$channelStmt->bind_param('i', $channelId);
$channelStmt->execute();
$channel = $channelStmt->get_result()->fetch_assoc();
$channelStmt->close();

if (!$channel) {
    die('Channel not found.');
}

$subscribedStmt = $conn->prepare('SELECT subscription_id FROM subscriptions WHERE subscriber_id = ? AND channel_id = ?');
$subscribedStmt->bind_param('ii', $userId, $channelId);
$subscribedStmt->execute();
$isSubscribed = (bool) $subscribedStmt->get_result()->fetch_assoc();
$subscribedStmt->close();

$videosStmt = $conn->prepare('SELECT video_id, title, duration_seconds, uploaded_at, view_count FROM videos WHERE channel_id = ? ORDER BY uploaded_at DESC');
$videosStmt->bind_param('i', $channelId);
$videosStmt->execute();
$videos = $videosStmt->get_result();
$videosStmt->close();

$description = trim((string) ($channel['description'] ?? ''));
if ($description === '') {
    $description = '(no description)';
}

function format_duration(int $seconds): string
{
    $minutes = intdiv($seconds, 60);
    $remaining = $seconds % 60;
    return $minutes . ':' . str_pad((string) $remaining, 2, '0', STR_PAD_LEFT);
}

$param = user_param($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($channel['name']) ?> - Channel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="top-nav">
        <a href="feed.php?<?= $param ?>">Home</a>
        <a href="sql.php?<?= $param ?>">SQL Console</a>
    </div>

    <section class="card">
        <form method="post" style="margin-bottom: 16px;">
            <?php if ($isSubscribed): ?>
                <button class="btn btn-secondary" name="action" value="unsubscribe" type="submit">Unsubscribe</button>
            <?php else: ?>
                <button class="btn" name="action" value="subscribe" type="submit">Subscribe</button>
            <?php endif; ?>
        </form>

        <div class="channel-hero">
            <img src="<?= h($channel['channel_image']) ?>" alt="Channel image">
            <div>
                <h1><?= h($channel['name']) ?></h1>
                <p class="meta"><?= h($channel['category']) ?> · <?= (int) $channel['subscriber_count'] ?> subscribers</p>
                <p>Owner: <?= h($channel['owner_name']) ?> (<?= h($channel['owner_country']) ?>)</p>
                <p>Created on: <?= h($channel['created_on']) ?></p>
                <p><?= h($description) ?></p>
            </div>
        </div>
    </section>

    <section class="card" style="margin-top: 20px;">
        <h2>Channel Videos</h2>
        <table>
            <thead>
            <tr>
                <th>Title</th>
                <th>Duration</th>
                <th>Uploaded</th>
                <th>Views</th>
            </tr>
            </thead>
            <tbody>
            <?php while ($video = $videos->fetch_assoc()): ?>
                <tr>
                    <td>
                        <a href="watch.php?<?= $param ?>&video_id=<?= (int) $video['video_id'] ?>">
                            <?= h($video['title']) ?>
                        </a>
                    </td>
                    <td><?= h(format_duration((int) $video['duration_seconds'])) ?></td>
                    <td><?= h($video['uploaded_at']) ?></td>
                    <td><?= (int) $video['view_count'] ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>
</body>
</html>
<?php $conn->close(); ?>
