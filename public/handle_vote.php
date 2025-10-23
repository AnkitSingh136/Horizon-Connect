<?php
session_start();
require_once "../config/db.php"; // Make sure this path is correct

// Redirect to login if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if it's a POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $vote_type = $_POST['vote_type'] ?? '';
    $id = $_POST['id'] ?? 0;

    if (!filter_var($id, FILTER_VALIDATE_INT) || $id <= 0) {
        die("Invalid ID.");
    }

    $table_name = '';
    $column_name = '';

    if ($vote_type == 'question') {
        $table_name = 'question_votes';
        $column_name = 'question_id';
    } elseif ($vote_type == 'answer') {
        $table_name = 'answer_votes';
        $column_name = 'answer_id';
    } else {
        die("Invalid vote type.");
    }

    try {
        // 1. Check if the user has already voted
        $stmt = $pdo->prepare("SELECT * FROM $table_name WHERE user_id = ? AND $column_name = ?");
        $stmt->execute([$user_id, $id]);
        $existing_vote = $stmt->fetch();

        if ($existing_vote) {
            // 2. If they have, remove the vote (toggle off)
            $stmt = $pdo->prepare("DELETE FROM $table_name WHERE user_id = ? AND $column_name = ?");
            $stmt->execute([$user_id, $id]);
        } else {
            // 3. If they haven't, add the vote (toggle on)
            $stmt = $pdo->prepare("INSERT INTO $table_name (user_id, $column_name) VALUES (?, ?)");
            $stmt->execute([$user_id, $id]);
        }

    } catch (PDOException $e) {
        // Handle database error
        die("Database error: " . $e->getMessage());
    }
}

// 4. Redirect back to the page they came from
$redirect_url = "view_question_styled.php?id=" . ($vote_type == 'question' ? $id : $_POST['question_id']);
header("Location: " . $redirect_url);
exit();