<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_GET['id'] ?? null;

if (!$user_id) {
    die("User not found.");
}

// Fetch user info
$stmt = $pdo->prepare("SELECT username, bio, avatar FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) die("User not found.");

$avatarPath = $user['avatar'] ? "../uploads/avatars/" . $user['avatar'] : "default_avatar.png";

// Fetch user questions
$stmtQ = $pdo->prepare("SELECT id, title, created_at FROM questions WHERE user_id=? ORDER BY created_at DESC");
$stmtQ->execute([$user_id]);
$questions = $stmtQ->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($user['username']) ?> | Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="p-4">
<div class="container">
    <a href="dashboard.php" class="btn btn-secondary mb-3">⬅ Back to Dashboard</a>
    <div class="row">
        <div class="col-md-4">
            <img src="<?= htmlspecialchars($avatarPath) ?>" class="img-fluid rounded-circle mb-2" style="border:2px solid #007bff;">
        </div>
        <div class="col-md-8">
            <h4><?= htmlspecialchars($user['username']) ?></h4>
            <p><?= nl2br(htmlspecialchars($user['bio'])) ?></p>
        </div>
    </div>

    <hr>
    <h4>Questions by <?= htmlspecialchars($user['username']) ?></h4>
    <?php if(count($questions) > 0): ?>
        <ul class="list-group">
            <?php foreach($questions as $q): ?>
                <li class="list-group-item">
                    <a href="view_question.php?id=<?= $q['id'] ?>"><?= htmlspecialchars($q['title']) ?></a>
                    <span class="text-muted float-end"><?= $q['created_at'] ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No questions posted yet.</p>
    <?php endif; ?>
</div>
</body>
</html>
