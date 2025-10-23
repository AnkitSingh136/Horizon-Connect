<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$question_id = $_GET['id'] ?? 0;

// Delete only if the question belongs to the user
$stmt = $pdo->prepare("DELETE FROM questions WHERE id = ? AND user_id = ?");
$stmt->execute([$question_id, $user_id]);

header("Location: dashboard.php");
exit();
?>