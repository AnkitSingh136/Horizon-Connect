<?php
// public/vote_action.php
session_start();
header('Content-Type: application/json'); // Respond with JSON

require_once "../config/db.php"; // Assuming $pdo is available from this file

$response = ['success' => false, 'message' => ''];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'You must be logged in to vote.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $target_type = $_POST['target_type'] ?? ''; // e.g., 'question', 'answer'
    $target_id = $_POST['target_id'] ?? 0;
    $vote_value = $_POST['vote'] ?? 0; // 1 for upvote, -1 for downvote

    $target_id = (int)$target_id;
    $vote_value = (int)$vote_value;

    if (!in_array($target_type, ['question', 'answer']) || $target_id <= 0 || !in_array($vote_value, [1, -1])) {
        $response['message'] = 'Invalid vote parameters.';
        echo json_encode($response);
        exit();
    }

    try {
        // Check if user has already voted on this target
        $stmt = $pdo->prepare("SELECT vote FROM votes WHERE user_id = :user_id AND target_type = :target_type AND target_id = :target_id");
        $stmt->execute([
            ':user_id' => $user_id,
            ':target_type' => $target_type,
            ':target_id' => $target_id
        ]);
        $current_vote = $stmt->fetchColumn();

        if ($current_vote !== false) {
            // User has voted before
            if ((int)$current_vote === $vote_value) {
                // Clicking the same vote again: remove vote
                $stmt = $pdo->prepare("DELETE FROM votes WHERE user_id = :user_id AND target_type = :target_type AND target_id = :target_id");
                $stmt->execute([
                    ':user_id' => $user_id,
                    ':target_type' => $target_type,
                    ':target_id' => $target_id
                ]);
                $response['message'] = 'Vote removed.';
                $response['user_vote'] = 0; // No active vote
            } else {
                // Clicking opposite vote: change vote
                $stmt = $pdo->prepare("UPDATE votes SET vote = :vote_value WHERE user_id = :user_id AND target_type = :target_type AND target_id = :target_id");
                $stmt->execute([
                    ':vote_value' => $vote_value,
                    ':user_id' => $user_id,
                    ':target_type' => $target_type,
                    ':target_id' => $target_id
                ]);
                $response['message'] = 'Vote changed.';
                $response['user_vote'] = $vote_value;
            }
        } else {
            // New vote
            $stmt = $pdo->prepare("INSERT INTO votes (user_id, target_type, target_id, vote) VALUES (:user_id, :target_type, :target_id, :vote_value)");
            $stmt->execute([
                ':user_id' => $user_id,
                ':target_type' => $target_type,
                ':target_id' => $target_id,
                ':vote_value' => $vote_value
            ]);
            $response['message'] = 'Vote recorded.';
            $response['user_vote'] = $vote_value;
        }

        // Recalculate total score
        $stmt = $pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM votes WHERE target_type = :target_type AND target_id = :target_id AND vote = 1) -
                (SELECT COUNT(*) FROM votes WHERE target_type = :target_type AND target_id = :target_id AND vote = -1) AS new_score
        ");
        $stmt->execute([
            ':target_type' => $target_type,
            ':target_id' => $target_id
        ]);
        $response['new_score'] = $stmt->fetchColumn();
        $response['success'] = true;

    } catch (PDOException $e) {
        error_log("Voting error: " . $e->getMessage());
        $response['message'] = 'Database error during voting.';
    }
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
exit();
?>