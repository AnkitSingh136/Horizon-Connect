<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $question_id = $_POST['question_id'];
    $answer_text = trim($_POST['answer_text']);
    $user_id = $_SESSION['user_id'];

    if (!empty($answer_text)) {
        $stmt = $pdo->prepare("INSERT INTO answers (question_id, user_id, answer_text) VALUES (?, ?, ?)");
        $stmt->execute([$question_id, $user_id, $answer_text]);
    }
}

header("Location: view_question.php?id=$question_id");
exit();
