<?php
/**
 * Nisa Off - CSE348 MiniTube
 * Arbitrary SQL query page for SELECT / INSERT / UPDATE / DELETE.
 */

require_once __DIR__ . '/config.php';

$userId = require_user_id();
$conn = db_connect();

$queryText = trim($_POST['sql_query'] ?? '');
$resultHtml = '';
$executedQuery = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $executedQuery = $queryText;

    if ($queryText === '') {
        $errorMessage = 'Please enter an SQL query.';
    } else {
        $isSelect = (bool) preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $queryText);

        if ($isSelect) {
            $limitedQuery = $queryText;
            if (!preg_match('/\bLIMIT\b/i', $queryText)) {
                $limitedQuery = rtrim($queryText, ';') . ' LIMIT 10';
            }

            $result = $conn->query($limitedQuery);
            if ($result === false) {
                $errorMessage = $conn->error;
            } else {
                $executedQuery = $limitedQuery;
                if ($result->num_rows === 0) {
                    $resultHtml = '<p class="meta">Query returned no rows.</p>';
                } else {
                    $resultHtml .= '<table><thead><tr>';
                    $fields = $result->fetch_fields();
                    foreach ($fields as $field) {
                        $resultHtml .= '<th>' . h($field->name) . '</th>';
                    }
                    $resultHtml .= '</tr></thead><tbody>';
                    while ($row = $result->fetch_assoc()) {
                        $resultHtml .= '<tr>';
                        foreach ($row as $value) {
                            $resultHtml .= '<td>' . h((string) $value) . '</td>';
                        }
                        $resultHtml .= '</tr>';
                    }
                    $resultHtml .= '</tbody></table>';
                }
                $result->free();
            }
        } else {
            if ($conn->query($queryText) === false) {
                $errorMessage = $conn->error;
            } else {
                $resultHtml = '<p class="success">Query executed. Affected rows: ' . $conn->affected_rows . '</p>';
            }
        }
    }
}

$param = user_param($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SQL Console</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="top-nav">
        <a href="feed.php?<?= $param ?>">Home</a>
        <a href="sql.php?<?= $param ?>">SQL Console</a>
    </div>

    <section class="card">
        <h1>SQL Console</h1>
        <p class="meta">SELECT queries are limited to 10 rows when no LIMIT is provided.</p>

        <form method="post">
            <label for="sql_query">SQL Query</label>
            <textarea id="sql_query" name="sql_query" rows="8" required><?= h($queryText) ?></textarea>
            <button class="btn" type="submit" style="margin-top: 12px;">Execute Query</button>
        </form>
    </section>

    <?php if ($executedQuery !== '' || $errorMessage !== ''): ?>
        <section class="card" style="margin-top: 20px;">
            <h2>Executed Query</h2>
            <div class="query-block"><?= h($executedQuery) ?></div>

            <?php if ($errorMessage !== ''): ?>
                <p class="error"><?= h($errorMessage) ?></p>
            <?php else: ?>
                <?= $resultHtml ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
</body>
</html>
<?php $conn->close(); ?>
