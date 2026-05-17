<?php
include 'config.php';

// Check if logged in and trainee
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'trainee') {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$username = '';

$userStmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
if ($userResult->num_rows === 1) {
    $userData = $userResult->fetch_assoc();
    $username = $userData['username'];
}

// Get trainee info
$infoStmt = $conn->prepare("SELECT * FROM trainee_info WHERE user_id = ?");
$infoStmt->bind_param("i", $user_id);
$infoStmt->execute();
$infoResult = $infoStmt->get_result();
$traineeInfo = $infoResult->fetch_assoc();

// Get goals
$goalsStmt = $conn->prepare("SELECT * FROM trainee_goals WHERE user_id = ? ORDER BY created_at DESC");
$goalsStmt->bind_param("i", $user_id);
$goalsStmt->execute();
$goalsResult = $goalsStmt->get_result();
$goals = [];
while ($row = $goalsResult->fetch_assoc()) {
    $goals[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_info'])) {
        $name = $_POST['name'] ?? '';
        $age = !empty($_POST['age']) ? intval($_POST['age']) : null;
        $sex = $_POST['sex'] ?? null;
        $starting_weight = !empty($_POST['starting_weight']) ? floatval($_POST['starting_weight']) : null;
        $height = !empty($_POST['height']) ? floatval($_POST['height']) : null;
        $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $availability = $_POST['availability'] ?? '';
        $meal_type_preference = $_POST['meal_type_preference'] ?? '';

        if ($traineeInfo) {
            $updateStmt = $conn->prepare(
                "UPDATE trainee_info SET name = ?, age = ?, sex = ?, starting_weight = ?, height = ?, start_date = ?, end_date = ?, availability = ?, meal_type_preference = ? WHERE user_id = ?"
            );
            $updateStmt->bind_param(
                "sisddsssi",
                $name, $age, $sex, $starting_weight, $height, $start_date, $end_date, $availability, $meal_type_preference, $user_id
            );
        } else {
            $insertStmt = $conn->prepare(
                "INSERT INTO trainee_info (user_id, name, age, sex, starting_weight, height, start_date, end_date, availability, meal_type_preference) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $insertStmt->bind_param(
                "isisddssss",
                $user_id, $name, $age, $sex, $starting_weight, $height, $start_date, $end_date, $availability, $meal_type_preference
            );
            $insertStmt->execute();
            header('Location: trainee_profile.php');
            exit();
        }
        $updateStmt->execute();
        $message = "Profile updated successfully!";
        header('Location: trainee_profile.php');
        exit();
    }

    if (isset($_POST['add_goal']) && !empty($_POST['goal'])) {
        $goal = trim($_POST['goal']);
        $goalStmt = $conn->prepare("INSERT INTO trainee_goals (user_id, goal) VALUES (?, ?)");
        $goalStmt->bind_param("is", $user_id, $goal);
        $goalStmt->execute();
        header('Location: trainee_profile.php');
        exit();
    }

    if (isset($_POST['delete_goal'])) {
        $goal_id = intval($_POST['goal_id']);
        $deleteStmt = $conn->prepare("DELETE FROM trainee_goals WHERE id = ? AND user_id = ?");
        $deleteStmt->bind_param("ii", $goal_id, $user_id);
        $deleteStmt->execute();
        header('Location: trainee_profile.php');
        exit();
    }
}

$bmi = null;
if ($traineeInfo && $traineeInfo['starting_weight'] && $traineeInfo['height']) {
    $height_m = $traineeInfo['height'] / 100;
    $bmi = round($traineeInfo['starting_weight'] / ($height_m * $height_m), 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - TrackMy Bite</title>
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
        .container {
            margin: 20px;
            max-width: 600px;
        }
        .card {
            background-color: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        button {
            background-color: #4caf50;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #45a049;
        }
        .goal-item {
            background-color: #f0f0f0;
            padding: 10px;
            margin: 5px 0;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .bmi-display {
            font-size: 1.2rem;
            font-weight: bold;
            color: #4caf50;
        }
        .message {
            color: green;
            padding: 10px;
            background-color: #dcedc8;
            border-radius: 4px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>My Profile</h1>
        <a href="logout.php">Logout</a>
    </div>
    <div class="nav">
        <a href="trainee.php">Home</a>
        <a href="newsfeed.php">News Feed</a>
        <a href="trainee_profile.php">My Profile</a>
        <a href="meal_tracker.php">Meal Tracker</a>
    </div>
    <div class="container">
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>Personal Information</h2>
            <form method="POST">
                <input type="text" name="name" placeholder="Full Name" value="<?php echo htmlspecialchars($traineeInfo['name'] ?? ''); ?>" required>
                <input type="number" name="age" placeholder="Age" value="<?php echo $traineeInfo['age'] ?? ''; ?>">
                <select name="sex">
                    <option value="">Select Sex</option>
                    <option value="Male" <?php echo ($traineeInfo['sex'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($traineeInfo['sex'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo ($traineeInfo['sex'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
                <label>Starting Weight (kg)</label>
                <input type="number" step="0.01" name="starting_weight" placeholder="Weight in kg" value="<?php echo $traineeInfo['starting_weight'] ?? ''; ?>">
                <label>Height (cm)</label>
                <input type="number" step="0.01" name="height" placeholder="Height in cm" value="<?php echo $traineeInfo['height'] ?? ''; ?>">
                <?php if ($bmi): ?>
                    <label>Your BMI: <span class="bmi-display"><?php echo $bmi; ?></span></label>
                <?php endif; ?>
                <label>Start Date</label>
                <input type="date" name="start_date" value="<?php echo $traineeInfo['start_date'] ?? ''; ?>">
                <label>End Date</label>
                <input type="date" name="end_date" value="<?php echo $traineeInfo['end_date'] ?? ''; ?>">
                <textarea name="availability" placeholder="Your Availability" rows="3"><?php echo htmlspecialchars($traineeInfo['availability'] ?? ''); ?></textarea>
                <select name="meal_type_preference">
                    <option value="">Select Meal Type Preference</option>
                    <option value="Vegan" <?php echo ($traineeInfo['meal_type_preference'] ?? '') === 'Vegan' ? 'selected' : ''; ?>>Vegan</option>
                    <option value="Vegetarian" <?php echo ($traineeInfo['meal_type_preference'] ?? '') === 'Vegetarian' ? 'selected' : ''; ?>>Vegetarian</option>
                    <option value="Non-Veg" <?php echo ($traineeInfo['meal_type_preference'] ?? '') === 'Non-Veg' ? 'selected' : ''; ?>>Non-Veg</option>
                    <option value="No Preference" <?php echo ($traineeInfo['meal_type_preference'] ?? '') === 'No Preference' ? 'selected' : ''; ?>>No Preference</option>
                </select>
                <button type="submit" name="update_info">Update Profile</button>
            </form>
        </div>

        <div class="card">
            <h2>Goals</h2>
            <?php if (count($goals) > 0): ?>
                <div>
                    <?php foreach ($goals as $goal): ?>
                        <div class="goal-item">
                            <span><?php echo htmlspecialchars($goal['goal']); ?></span>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="goal_id" value="<?php echo $goal['id']; ?>">
                                <button type="submit" name="delete_goal" style="padding: 5px 10px; font-size: 0.9rem;">Delete</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No goals added yet.</p>
            <?php endif; ?>
            <form method="POST">
                <input type="text" name="goal" placeholder="Add a new goal" required>
                <button type="submit" name="add_goal">Add Goal</button>
            </form>
        </div>
    </div>
</body>
</html>