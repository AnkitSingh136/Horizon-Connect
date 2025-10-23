<?php
session_start();
include('config.php');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Please login first."]);
    exit;
}

$user_id = $_SESSION['user_id'];
$question_id = intval($_POST['question_id']);
$vote_type = $_POST['vote_type'];

if (!in_array($vote_type, ['up', 'down'])) {
    echo json_encode(["success" => false, "message" => "Invalid vote type."]);
    exit;
}

// Check if user already voted
$check = $conn->prepare("SELECT * FROM votes WHERE question_id = ? AND user_id = ?");
$check->bind_param("ii", $question_id, $user_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    $vote = $result->fetch_assoc();
    if ($vote['vote_type'] == $vote_type) {
        // Same vote clicked again → remove vote
        $delete = $conn->prepare("DELETE FROM votes WHERE question_id = ? AND user_id = ?");
        $delete->bind_param("ii", $question_id, $user_id);
        $delete->execute();
    } else {
        // Switch vote type
        $update = $conn->prepare("UPDATE votes SET vote_type = ? WHERE question_id = ? AND user_id = ?");
        $update->bind_param("sii", $vote_type, $question_id, $user_id);
        $update->execute();
    }
} else {
    // New vote
    $insert = $conn->prepare("INSERT INTO votes (question_id, user_id, vote_type) VALUES (?, ?, ?)");
    $insert->bind_param("iis", $question_id, $user_id, $vote_type);
    $insert->execute();
}

// Return updated total votes
$total = $conn->prepare("
    SELECT IFNULL(SUM(CASE WHEN vote_type = 'up' THEN 1 WHEN vote_type = 'down' THEN -1 ELSE 0 END), 0) AS total_votes
    FROM votes WHERE question_id = ?
");
$total->bind_param("i", $question_id);
$total->execute();
$total_votes = $total->get_result()->fetch_assoc()['total_votes'];

echo json_encode(["success" => true, "votes" => $total_votes]);
?>
