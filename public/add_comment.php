<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$question_id = $_POST['question_id'] ?? 0;
$content = trim($_POST['content'] ?? '');

if ($content && $question_id) {
    $stmt = $pdo->prepare("INSERT INTO comments (question_id, user_id, content, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$question_id, $user_id, $content]);
}

header("Location: view_question.php?id=" . $question_id);
exit();
