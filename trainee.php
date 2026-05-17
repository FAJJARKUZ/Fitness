<?php
include 'config.php';

// Check if logged in and trainee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'trainee') {
    header('Location: index.php');
    exit();
}

// Get posts only from assigned coach
$stmt = $conn->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE u.role = 'coach' AND u.id = (SELECT assigned_coach_id FROM users WHERE id = ?) ORDER BY p.created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainee View - TrackMy Bite</title>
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
    </style>
</head>
<body>
    <div class="header">
        <h1>Coach Posts</h1>
        <a href="logout.php" style="color: white;">Logout</a>
    </div>
    <div class="nav">
        <a href="trainee.php">Home</a>
        <a href="newsfeed.php">News Feed</a>
        <a href="trainee_profile.php">My Profile</a>
        <a href="meal_tracker.php">Meal Tracker</a>
    </div>
    <div class="feed">
        <?php while ($post = $result->fetch_assoc()): ?>
            <div class="post">
                <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                <p><?php echo htmlspecialchars($post['content']); ?></p>
                <?php if ($post['file_path']): ?>
                    <?php if (preg_match('/\.(jpg|jpeg|png|gif)$/i', $post['file_path'])): ?>
                        <img src="<?php echo $post['file_path']; ?>" alt="Post image" style="max-width: 100%;">
                    <?php else: ?>
                        <a href="<?php echo $post['file_path']; ?>" download>Download File</a>
                    <?php endif; ?>
                <?php endif; ?>
                <small><?php echo $post['created_at']; ?></small>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>