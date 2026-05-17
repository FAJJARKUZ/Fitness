<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && isset($_POST['post_id'])) {
    $post_id = intval($_POST['post_id']);
    $action = $_POST['action'];

    if ($action === 'like') {
        $stmt = $conn->prepare("INSERT IGNORE INTO post_likes (post_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $post_id, $user_id);
        $stmt->execute();
    }

    if ($action === 'share') {
        $stmt = $conn->prepare("INSERT IGNORE INTO post_shares (post_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $post_id, $user_id);
        $stmt->execute();
    }

    if ($action === 'comment' && !empty(trim($_POST['comment']))) {
        $comment = trim($_POST['comment']);
        $stmt = $conn->prepare("INSERT INTO post_comments (post_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $post_id, $user_id, $comment);
        $stmt->execute();
    }

    header('Location: newsfeed.php');
    exit();
}

if ($_SESSION['role'] === 'trainee') {
    $stmt = $conn->prepare(
        "SELECT p.*, u.username, u.profile_pic,
        (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
        (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id) AS comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE u.role = 'coach' AND p.user_id = (SELECT assigned_coach_id FROM users WHERE id = ?)
        ORDER BY p.created_at DESC"
    );
    $stmt->bind_param("i", $user_id);
} else {
    $stmt = $conn->prepare(
        "SELECT p.*, u.username, u.profile_pic,
        (SELECT COUNT(*) FROM post_likes l WHERE l.post_id = p.id) AS like_count,
        (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id) AS comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE u.role = 'coach'
        ORDER BY p.created_at DESC"
    );
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>News Feed - TrackMy Bite</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #e8f5e8;
            margin: 0;
            padding: 0;
        }
        .header {
            background-color: #4caf50;
            color: white;
            padding: 10px;
            text-align: center;
        }
        .nav {
            background-color: #4caf50;
            color: white;
            padding: 10px;
            text-align: center;
        }
        .nav a {
            color: white;
            text-decoration: none;
            margin: 0 10px;
        }
        .feed {
            margin: 20px;
        }
        .post {
            background-color: white;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .post-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            gap: 10px;
        }
        .post-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin: 10px 0;
        }
        .actions form {
            display: inline;
        }
        .actions button {
            background-color: #4caf50;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
        }
        .actions button:hover {
            background-color: #45a049;
        }
        .comment-list {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #eee;
        }
        .comment-item {
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f1f1f1;
        }
        .comment-item small {
            color: #555;
        }
        .comment-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            resize: vertical;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>News Feed</h1>
        <a href="logout.php">Logout</a>
    </div>
    <div class="nav">
        <a href="<?php echo $_SESSION['role'] === 'coach' ? 'dashboard.php' : 'trainee.php'; ?>">Home</a>
        <?php if ($_SESSION['role'] === 'coach'): ?>
            <a href="clients.php">Clients</a>
        <?php endif; ?>
        <a href="newsfeed.php">News Feed</a>
        <a href="meal_tracker.php">Meal Tracker</a>
    </div>
    <div class="feed">
        <h2>All Coach Posts</h2>
        <?php while ($post = $result->fetch_assoc()): ?>
            <div class="post">
                <div class="post-header">
                    <?php if ($post['profile_pic']): ?>
                        <img src="<?php echo htmlspecialchars($post['profile_pic']); ?>" alt="Profile">
                    <?php else: ?>
                        <div style="width: 40px; height: 40px; border-radius: 50%; background: #ddd; display: flex; align-items: center; justify-content: center;">👤</div>
                    <?php endif; ?>
                    <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                </div>
                <p><?php echo htmlspecialchars($post['content']); ?></p>
                <?php if ($post['file_path']): ?>
                    <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $post['file_path'])): ?>
                        <img src="<?php echo $post['file_path']; ?>" alt="Post image" style="max-width: 100%;">
                    <?php else: ?>
                        <a href="<?php echo $post['file_path']; ?>" download>Download File</a>
                    <?php endif; ?>
                <?php endif; ?>
                <small><?php echo $post['created_at']; ?></small>
                <div class="actions">
                    <form method="POST">
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        <input type="hidden" name="action" value="like">
                        <button type="submit">Like (<?php echo $post['like_count']; ?>)</button>
                    </form>
                </div>
                <div class="comment-list">
                    <strong>Comments (<?php echo $post['comment_count']; ?>)</strong>
                    <?php
                        $commentsStmt = $conn->prepare("SELECT c.comment, c.created_at, u.username FROM post_comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? ORDER BY c.created_at ASC");
                        $commentsStmt->bind_param("i", $post['id']);
                        $commentsStmt->execute();
                        $commentsResult = $commentsStmt->get_result();
                    ?>
                    <?php while ($comment = $commentsResult->fetch_assoc()): ?>
                        <div class="comment-item">
                            <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                            <p><?php echo htmlspecialchars($comment['comment']); ?></p>
                            <small><?php echo $comment['created_at']; ?></small>
                        </div>
                    <?php endwhile; ?>
                </div>
                <div class="comment-form">
                    <form method="POST">
                        <textarea name="comment" placeholder="Write a comment..." required></textarea>
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        <input type="hidden" name="action" value="comment">
                        <button type="submit">Comment</button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>