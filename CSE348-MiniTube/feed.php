<?php
/**
 * Nisa Off - CSE348 MiniTube
 * Homepage: subscribed feed, top channels and user profile.
 */

require_once __DIR__ . '/config.php';

$userId = require_user_id();
$conn = db_connect();

$userStmt = $conn->prepare('SELECT full_name, country, joined_on, bio, user_image, email FROM users WHERE user_id = ?');
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$user) {
    die('User not found.');
}

$feedSql = "
    SELECT v.video_id, v.title, v.uploaded_at, c.channel_id, c.name AS channel_name, c.channel_image,
           u.country AS uploader_country,
           DATEDIFF(NOW(), v.uploaded_at) AS days_ago
    FROM videos v
    INNER JOIN channels c ON c.channel_id = v.channel_id
    INNER JOIN users u ON u.user_id = c.owner_id
    INNER JOIN subscriptions s ON s.channel_id = c.channel_id
    WHERE s.subscriber_id = ?
    ORDER BY v.uploaded_at DESC
    LIMIT 30
";
$feedStmt = $conn->prepare($feedSql);
$feedStmt->bind_param('i', $userId);
$feedStmt->execute();
$feedVideos = $feedStmt->get_result();
$feedStmt->close();

$topChannelsSql = "
    SELECT c.channel_id, c.name, c.channel_image, COUNT(s.subscription_id) AS subscriber_count
    FROM channels c
    LEFT JOIN subscriptions s ON s.channel_id = c.channel_id
    GROUP BY c.channel_id, c.name, c.channel_image
    ORDER BY subscriber_count DESC, c.name ASC
    LIMIT 5
";
$topChannels = $conn->query($topChannelsSql);

$param = user_param($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hello, <?= h(explode(' ', $user['full_name'])[0]) ?>!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="top-nav">
        <a href="feed.php?<?= $param ?>">Home</a>
        <a href="sql.php?<?= $param ?>">SQL Console</a>
        <a href="login.html">Logout</a>
    </div>

    <h1>Hello, <?= h($user['full_name']) ?>!</h1>

    <div class="layout-two-col">
        <section class="card">
            <h2>Latest from your subscriptions</h2>
            <?php if ($feedVideos->num_rows === 0): ?>
                <p class="meta">You are not subscribed to any channels yet. Visit a channel page and subscribe.</p>
            <?php else: ?>
                <?php while ($video = $feedVideos->fetch_assoc()): ?>
                    <div class="list-item">
                        <img class="thumb" src="<?= h($video['channel_image']) ?>" alt="Channel image">
                        <div>
                            <a href="watch.php?<?= $param ?>&video_id=<?= (int) $video['video_id'] ?>">
                                <strong><?= h($video['title']) ?></strong>
                            </a>
                            <div class="meta">
                                <a href="channel.php?<?= $param ?>&channel_id=<?= (int) $video['channel_id'] ?>">
                                    <?= h($video['channel_name']) ?>
                                </a>
                                · <?= h($video['uploader_country']) ?>
                                · <?= (int) $video['days_ago'] ?> day(s) ago
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </section>

        <aside>
            <section class="card" style="margin-bottom: 20px;">
                <h2>Top 5 Channels</h2>
                <?php while ($channel = $topChannels->fetch_assoc()): ?>
                    <div class="list-item">
                        <a href="channel.php?<?= $param ?>&channel_id=<?= (int) $channel['channel_id'] ?>">
                            <img class="thumb" src="<?= h($channel['channel_image']) ?>" alt="Channel">
                        </a>
                        <div>
                            <a href="channel.php?<?= $param ?>&channel_id=<?= (int) $channel['channel_id'] ?>">
                                <strong><?= h($channel['name']) ?></strong>
                            </a>
                            <div class="meta"><?= (int) $channel['subscriber_count'] ?> subscribers</div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </section>

            <section class="card profile-box">
                <h2>Your Profile</h2>
                <img src="<?= h($user['user_image']) ?>" alt="Profile image">
                <p><strong><?= h($user['full_name']) ?></strong></p>
                <p class="meta"><?= h($user['country']) ?> · joined <?= h($user['joined_on']) ?></p>
                <p><?= h($user['bio']) ?></p>
                <p class="meta"><?= h($user['email']) ?></p>
            </section>
        </aside>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>
