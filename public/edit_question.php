<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';
$question_id = $_GET['id'] ?? 0;

// Fetch question
$stmt = $pdo->prepare("SELECT * FROM questions WHERE id = ? AND user_id = ?");
$stmt->execute([$question_id, $user_id]);
$question = $stmt->fetch();

if (!$question) {
    die("Question not found or you don't have permission to edit it.");
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if (empty($title)) {
        $error = "Title is required!";
    } else {
        $stmt = $pdo->prepare("UPDATE questions SET title = ?, content = ?, created_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->execute([$title, $content, $question_id, $user_id]);
        $success = "Question updated successfully!";
        header("Location: dashboard.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Question</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { font-family: Arial, sans-serif; }
        .container { max-width: 700px; margin: 20px auto; }
        form input, form textarea { width: 100%; padding: 8px; margin-top: 5px; border-radius: 5px; border: 1px solid #ccc; }
        form button { margin-top: 10px; padding: 8px 15px; border-radius: 5px; background: #f0ad4e; color: #fff; border: none; }
        .success { color: green; }
        .error { color: red; }
        a.btn { display: inline-block; margin-bottom: 15px; padding: 8px 12px; background: #777; color: #fff; border-radius: 5px; text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <a href="dashboard.php" class="btn">⬅ Back to Dashboard</a>
    <h2>Edit Question</h2>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>
    <form method="POST">
        <label>Title:</label>
        <input type="text" name="title" value="<?= htmlspecialchars($question['title']) ?>" required>

        <label>Description:</label>
        <textarea name="content" rows="6"><?= htmlspecialchars($question['content']) ?></textarea>

        <button type="submit">Update Question</button>
    </form>
</div>
</body>
</html>
