<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: dashboard.php");
    exit();
}

// Fetch task
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $status = $_POST['status'];

    $update = $pdo->prepare("UPDATE tasks SET title=?, description=?, status=? WHERE id=? AND user_id=?");
    $update->execute([$title, $description, $status, $id, $_SESSION['user_id']]);
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Task</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>Edit Task</h2>

    <form method="POST">
        <label>Title:</label><br>
        <input type="text" name="title" value="<?= htmlspecialchars($task['title']) ?>" required><br><br>

        <label>Description:</label><br>
        <textarea name="description" rows="4"><?= htmlspecialchars($task['description']) ?></textarea><br><br>

        <label>Status:</label><br>
        <select name="status">
            <option value="pending" <?= $task['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="in-progress" <?= $task['status'] == 'in-progress' ? 'selected' : '' ?>>In Progress</option>
            <option value="completed" <?= $task['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
        </select><br><br>

        <button type="submit" class="btn">Update Task</button>
    </form>

    <br>
    <a href="dashboard.php" class="btn">⬅ Back to Dashboard</a>
</body>
</html>
