<?php
/**
 * Nisa Off - CSE348 MiniTube
 * Video page with SQL badge, view increment, threaded comments and posting.
 */

require_once __DIR__ . '/config.php';

$userId = require_user_id();
$videoId = isset($_GET['video_id']) && ctype_digit((string) $_GET['video_id'])
    ? (int) $_GET['video_id']
    : 0;

if ($videoId <= 0) {
    die('Invalid video_id.');
}

$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = trim($_POST['body'] ?? '');
    if ($body !== '') {
        $maxIdResult = $conn->query('SELECT COALESCE(MAX(comment_id), 0) + 1 AS next_id FROM comments');
        $nextId = (int) $maxIdResult->fetch_assoc()['next_id'];
        $insert = $conn->prepare('INSERT INTO comments (comment_id, video_id, user_id, parent_comment_id, body, posted_at) VALUES (?, ?, ?, NULL, ?, NOW())');
        $insert->bind_param('iiis', $nextId, $videoId, $userId, $body);
        $insert->execute();
        $insert->close();
    }

    header('Location: watch.php?' . user_param($userId) . '&video_id=' . $videoId);
    exit;
}

$updateViews = $conn->prepare('UPDATE videos SET view_count = view_count + 1 WHERE video_id = ?');
$updateViews->bind_param('i', $videoId);
$updateViews->execute();
$updateViews->close();

$videoSql = "
    SELECT v.video_id, v.title, v.url, v.uploaded_at, v.view_count, v.duration_seconds,
           c.channel_id, c.name AS channel_name,
           u.country AS uploader_country,
           CASE
               WHEN v.view_count >= 1000 THEN 'Popular'
               WHEN v.view_count >= 100 THEN 'Trending'
               ELSE 'New'
           END AS popularity_badge
    FROM videos v
    INNER JOIN channels c ON c.channel_id = v.channel_id
    INNER JOIN users u ON u.user_id = c.owner_id
    WHERE v.video_id = ?
";
$videoStmt = $conn->prepare($videoSql);
$videoStmt->bind_param('i', $videoId);
$videoStmt->execute();
$video = $videoStmt->get_result()->fetch_assoc();
$videoStmt->close();

if (!$video) {
    die('Video not found.');
}

$commentsSql = "
    SELECT c.comment_id, c.body, c.posted_at, c.parent_comment_id,
           u.full_name, u.user_image
    FROM comments c
    INNER JOIN users u ON u.user_id = c.user_id
    LEFT JOIN comments parent ON parent.comment_id = c.parent_comment_id
    WHERE c.video_id = ?
    ORDER BY
        CASE WHEN c.parent_comment_id IS NULL THEN c.posted_at END DESC,
        COALESCE(c.parent_comment_id, c.comment_id),
        c.posted_at ASC
";
$commentsStmt = $conn->prepare($commentsSql);
$commentsStmt->bind_param('i', $videoId);
$commentsStmt->execute();
$comments = $commentsStmt->get_result();
$commentsStmt->close();

function format_duration(int $seconds): string
{
    $minutes = intdiv($seconds, 60);
    $remaining = $seconds % 60;
    return $minutes . ':' . str_pad((string) $remaining, 2, '0', STR_PAD_LEFT);
}

function badge_class(string $badge): string
{
    return match ($badge) {
        'Popular' => 'badge-popular',
        'Trending' => 'badge-trending',
        default => 'badge-new',
    };
}

$param = user_param($userId);
$embedUrl = preg_replace('~watch\?v=~', 'embed/', $video['url']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($video['title']) ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .video-frame { width: 100%; aspect-ratio: 16 / 9; border: none; border-radius: 12px; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-nav">
        <a href="feed.php?<?= $param ?>">Home</a>
        <a href="channel.php?<?= $param ?>&channel_id=<?= (int) $video['channel_id'] ?>">Channel</a>
        <a href="sql.php?<?= $param ?>">SQL Console</a>
    </div>

    <section class="card">
        <iframe class="video-frame" src="<?= h($embedUrl) ?>" allowfullscreen title="Video player"></iframe>
        <h1><?= h($video['title']) ?></h1>
        <p>
            <a href="channel.php?<?= $param ?>&channel_id=<?= (int) $video['channel_id'] ?>">
                <?= h($video['channel_name']) ?>
            </a>
            · <?= h($video['uploader_country']) ?>
            · <?= h(format_duration((int) $video['duration_seconds'])) ?>
            · uploaded <?= h($video['uploaded_at']) ?>
            · <?= (int) $video['view_count'] ?> views
        </p>
        <span class="badge <?= badge_class($video['popularity_badge']) ?>">
            <?= h($video['popularity_badge']) ?>
        </span>
        <p class="meta" style="margin-top: 10px;">
            <a href="<?= h($video['url']) ?>" target="_blank" rel="noopener">Open on YouTube</a>
        </p>
    </section>

    <section class="card" style="margin-top: 20px;">
        <h2>Comments</h2>
        <?php while ($comment = $comments->fetch_assoc()): ?>
            <div class="comment <?= $comment['parent_comment_id'] ? 'reply' : '' ?>">
                <strong><?= h($comment['full_name']) ?></strong>
                <span class="meta"> · <?= h($comment['posted_at']) ?></span>
                <p><?= h($comment['body']) ?></p>
            </div>
        <?php endwhile; ?>
    </section>

    <section class="card" style="margin-top: 20px;">
        <h2>Add Comment</h2>
        <form method="post">
            <label for="body">Your comment</label>
            <textarea id="body" name="body" rows="4" required></textarea>
            <button class="btn" type="submit" style="margin-top: 12px;">Post Comment</button>
        </form>
    </section>
</div>
</body>
</html>
<?php $conn->close(); ?>
