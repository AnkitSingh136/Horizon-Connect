<?php
// public/view_question.php
session_start();
require_once "../config/db.php"; // Assuming $pdo is available from this file

// Helper function to determine avatar path or generate a placeholder
// Now CORRECTED based on your file structure: "uploads/avatars/"
function get_avatar_path($avatar_filename, $username) {
    if ($avatar_filename) {
        // CORRECTED PATH: Relative to public/ directory itself
        return "uploads/avatars/" . htmlspecialchars($avatar_filename);
    }
    $initial = !empty($username) ? strtoupper(substr($username, 0, 1)) : 'U';
    return "https://via.placeholder.com/40/2e8b57/ffffff?text=" . $initial;
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

$question_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($question_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

$error_message = '';
$success_message = '';

// Fetch question details with avatar and image_path
try {
    $stmt = $pdo->prepare("
        SELECT
            q.id, q.title, q.content, q.created_at, q.image_path,
            u.username, u.avatar AS poster_avatar,
            (SELECT COUNT(*) FROM votes v WHERE v.target_type='question' AND v.target_id=q.id AND v.vote=1) AS upvotes,
            (SELECT COUNT(*) FROM votes v WHERE v.target_type='question' AND v.target_id=q.id AND v.vote=-1) AS downvotes,
            (SELECT v.vote FROM votes v WHERE v.target_type='question' AND v.target_id=q.id AND v.user_id=:user_id) AS user_vote_status
        FROM questions q
        JOIN users u ON q.user_id = u.id
        WHERE q.id = :question_id
    ");
    $stmt->execute([':question_id' => $question_id, ':user_id' => $user_id]);
    $question = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$question) {
        header("Location: dashboard.php"); // Question not found
        exit();
    }

    // Fetch answers for the question with avatar and vote status
    $stmtAnswers = $pdo->prepare("
        SELECT
            a.id, a.content, a.created_at, a.user_id,
            u.username, u.avatar AS answer_avatar,
            (SELECT COUNT(*) FROM votes v WHERE v.target_type='answer' AND v.target_id=a.id AND v.vote=1) AS upvotes,
            (SELECT COUNT(*) FROM votes v WHERE v.target_type='answer' AND v.target_id=a.id AND v.vote=-1) AS downvotes,
            (SELECT v.vote FROM votes v WHERE v.target_type='answer' AND v.target_id=a.id AND v.user_id=:user_id) AS user_vote_status
        FROM answers a
        JOIN users u ON a.user_id = u.id
        WHERE a.question_id = :question_id
        ORDER BY a.created_at ASC
    ");
    $stmtAnswers->execute([':question_id' => $question_id, ':user_id' => $user_id]);
    $answers = $stmtAnswers->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error fetching question/answers: " . $e->getMessage());
    $error_message = "An error occurred while loading the question.";
    $question = null;
    $answers = [];
}

// Handle new answer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_answer']) && $question) {
    $answer_content = trim($_POST['answer_content'] ?? '');

    if (empty($answer_content)) {
        $error_message = "Answer content cannot be empty.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO answers (question_id, user_id, content) VALUES (:question_id, :user_id, :content)");
            $stmt->execute([
                ':question_id' => $question_id,
                ':user_id' => $user_id,
                ':content' => $answer_content
            ]);
            $success_message = "Your answer has been posted!";
            // Redirect to prevent form resubmission and refresh answers
            header("Location: view_question.php?id=" . $question_id);
            exit();
        } catch (PDOException $e) {
            error_log("Answer submission error: " . $e->getMessage());
            $error_message = "Failed to post your answer.";
        }
    }
}

// Fetch user avatar for the logged-in user (for the navbar)
try {
    $stmtUserAvatar = $pdo->prepare("SELECT avatar FROM users WHERE id=?");
    $stmtUserAvatar->execute([$user_id]);
    $userAvatarFilename = $stmtUserAvatar->fetchColumn();
    $userAvatarPath = get_avatar_path($userAvatarFilename, $username);
} catch (PDOException $e) {
    error_log("Error fetching user avatar for navbar: " . $e->getMessage());
    $userAvatarPath = get_avatar_path(null, $username); // Fallback
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($question['title'] ?? 'Question') ?> | Horizon Connect Forum</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* Your existing CSS variables and styles from dashboard.php */
        :root {
            --primary-bg: #1e1e2e; /* Darker blue/purple */
            --secondary-bg: #282a36; /* Slightly lighter for cards */
            --accent-color: #8be9fd; /* Light blue */
            --highlight-color: #ff79c6; /* Pink */
            --text-color: #f8f8f2; /* Off-white */
            --soft-text-color: #bd93f9; /* Light purple for meta */
            --border-color: rgba(255, 255, 255, 0.1);
            --card-shadow: 0 4px 15px rgba(0,0,0,0.2);
            --input-bg: rgba(255, 255, 255, 0.05);
            --btn-primary-bg: linear-gradient(90deg, #6272a4, #44475a); /* Grayish blue gradient */
            --btn-primary-hover: linear-gradient(90deg, #44475a, #6272a4);
            --btn-accent-bg: linear-gradient(90deg, #50fa7b, #8be9fd); /* Green-blue gradient */
            --btn-accent-hover: linear-gradient(90deg, #8be9fd, #50fa7b);
            --vote-up-color: #50fa7b; /* Green */
            --vote-down-color: #ff5555; /* Red */
        }
        body { font-family: 'Poppins', sans-serif; background-color: var(--primary-bg); color: var(--text-color); min-height: 100vh; display: flex; flex-direction: column; }
        body::-webkit-scrollbar { width: 8px; } body::-webkit-scrollbar-track { background: var(--primary-bg); } body::-webkit-scrollbar-thumb { background-color: var(--highlight-color); border-radius: 4px; border: 2px solid var(--primary-bg); } body::-webkit-scrollbar-thumb:hover { background-color: var(--accent-color); }
        .navbar { background-color: var(--secondary-bg); border-bottom: 1px solid var(--border-color); box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2); padding: 1rem 0; }
        .navbar-brand { font-family: 'Montserrat', sans-serif; font-weight: 700; color: var(--text-color) !important; display: flex; align-items: center; }
        .navbar-brand .logo-icon { font-size: 1.5rem; color: var(--accent-color); margin-right: 8px; transition: transform 0.3s ease; }
        .navbar-brand:hover .logo-icon { transform: rotate(15deg) scale(1.1); }
        .navbar-brand .logo-text { color: var(--highlight-color); font-size: 1.25rem; }
        .nav-link { color: var(--text-color) !important; transition: color 0.3s ease; }
        .nav-link:hover { color: var(--accent-color) !important; }
        .btn-navbar-action { background: var(--btn-primary-bg); color: var(--text-color); border: none; padding: 8px 15px; border-radius: 8px; font-weight: 500; transition: all 0.3s ease; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3); }
        .btn-navbar-action:hover { background: var(--btn-primary-hover); color: var(--accent-color); transform: translateY(-1px); box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4); }
        .btn-logout { background: var(--vote-down-color); color: var(--text-color); }
        .btn-logout:hover { background: #e04b4b; color: var(--text-color); }
        .profile-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid var(--accent-color); transition: transform 0.3s ease, border-color 0.3s ease; box-shadow: 0 0 8px rgba(139, 233, 253, 0.5); }
        .profile-avatar:hover { transform: scale(1.05); border-color: var(--highlight-color); box-shadow: 0 0 12px rgba(255, 121, 198, 0.7); }
        .container.mt-4 { flex: 1; }
        h3 { font-family: 'Montserrat', sans-serif; font-weight: 600; color: var(--highlight-color); margin-bottom: 25px; border-bottom: 2px solid var(--border-color); padding-bottom: 15px; }
        /* Specific to view_question */
        .question-detail-card, .answer-card {
            background-color: var(--secondary-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 25px;
            border: 1px solid var(--border-color);
        }
        .question-detail-card .card-title, .answer-card .card-title {
            font-size: 1.8rem;
            color: var(--highlight-color);
            margin-bottom: 15px;
        }
        .question-detail-card .card-text, .answer-card .card-text {
            color: var(--text-color);
            line-height: 1.7;
        }
        .question-meta, .answer-meta {
            font-size: 0.9rem;
            color: var(--soft-text-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .question-poster-avatar, .answer-poster-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--accent-color);
            box-shadow: 0 0 5px rgba(139, 233, 253, 0.3);
        }
        .vote-section {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }
        .vote-btn {
            background: none; border: none; cursor: pointer; font-size: 1.5rem; transition: color 0.2s ease, transform 0.2s ease;
            color: var(--soft-text-color); padding: 5px 8px; border-radius: 5px;
        }
        .vote-btn:hover { transform: scale(1.1); background-color: rgba(255, 255, 255, 0.05); }
        .vote-up.active { color: var(--vote-up-color); }
        .vote-down.active { color: var(--vote-down-color); }
        .vote-up:hover { color: var(--vote-up-color); }
        .vote-down:hover { color: var(--vote-down-color); }
        .vote-count { font-weight: 700; font-size: 1.2rem; color: var(--text-color); min-width: 30px; text-align: center; }

        .form-answer textarea {
            background-color: var(--input-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 15px;
            min-height: 120px;
            resize: vertical;
        }
        .form-answer textarea:focus {
            box-shadow: 0 0 0 3px rgba(139, 233, 253, 0.3);
            border-color: var(--accent-color);
            outline: none;
        }
        .btn-post-answer {
            background: var(--btn-accent-bg);
            border: none;
            color: var(--text-color);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }
        .btn-post-answer:hover {
            background: var(--btn-accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
        }
        .no-answers-message {
            background-color: rgba(139, 233, 253, 0.1);
            color: var(--accent-color);
            border: 1px solid var(--accent-color);
            border-radius: 10px;
            padding: 15px;
            font-size: 1.1rem;
            text-align: center;
            margin-bottom: 25px;
        }
        .alert-error, .alert-success {
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .alert-error {
            background-color: rgba(255, 85, 85, 0.1);
            color: var(--vote-down-color);
            border: 1px solid var(--vote-down-color);
        }
        .alert-success {
            background-color: rgba(80, 250, 123, 0.1);
            color: var(--vote-up-color);
            border: 1px solid var(--vote-up-color);
        }
        .question-image-container {
            margin-top: 15px;
            margin-bottom: 15px;
            text-align: center;
        }
        .question-image-container img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        /* Footer */
        .footer { background-color: var(--secondary-bg); color: var(--soft-text-color); text-align: center; padding: 20px 0; margin-top: 40px; border-top: 1px solid var(--border-color); }
        .footer a { color: var(--accent-color); text-decoration: none; }
        .footer a:hover { text-decoration: underline; }

        /* Media Queries */
        @media (max-width: 768px) {
            .navbar .container { flex-wrap: wrap; justify-content: center; }
            .navbar-brand, .ms-auto { width: 100%; justify-content: center; margin-bottom: 10px; }
            .ms-auto .btn { margin-bottom: 5px; }
            .question-detail-card, .answer-card { padding: 15px; }
            .question-detail-card .card-title { font-size: 1.5rem; }
            .question-meta, .answer-meta { flex-direction: column; align-items: flex-start; gap: 5px; }
            .vote-section { justify-content: center; }
        }

    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-satellite-dish logo-icon"></i>
            Horizon <span class="logo-text">Connect</span>
        </a>
        <div class="ms-auto d-flex align-items-center">
            <a href="add_question.php" class="btn btn-navbar-action me-3">
                <i class="fas fa-plus me-1"></i> Ask Question
            </a>

            <a href="profile.php" class="me-3">
                <img src="<?= $userAvatarPath ?>" alt="Profile" class="profile-avatar">
            </a>

            <a href="logout.php" class="btn btn-navbar-action btn-logout">
                <i class="fas fa-sign-out-alt me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>

<div class="container mt-5">
    <?php if ($question): ?>
        <div class="question-detail-card">
            <h1 class="card-title"><?= htmlspecialchars($question['title']) ?></h1>
            <div class="question-meta">
                <img src="<?= get_avatar_path($question['poster_avatar'], $question['username']) ?>" alt="User Avatar" class="question-poster-avatar">
                Posted by <strong><?= htmlspecialchars($question['username']) ?></strong> • <?= date('F j, Y, g:i a', strtotime($question['created_at'])) ?>
            </div>

            <?php if (!empty($question['image_path'])): ?>
                <div class="question-image-container">
                    <img src="<?= htmlspecialchars($question['image_path']) ?>" alt="Question Image">
                </div>
            <?php endif; ?>

            <p class="card-text"><?= nl2br(htmlspecialchars($question['content'])) ?></p>

            <?php
            $q_score = $question['upvotes'] - $question['downvotes'];
            $q_user_vote_class_up = ($question['user_vote_status'] == '1') ? 'active' : '';
            $q_user_vote_class_down = ($question['user_vote_status'] == '-1') ? 'active' : '';
            ?>
            <div class="d-flex align-items-center mt-3">
                <button class="vote-btn vote-up <?= $q_user_vote_class_up ?>" data-id="<?= $question['id'] ?>" data-type="question" data-vote="1">👍</button>
                <span class="vote-count text-primary" id="vote-count-question-<?= $question['id'] ?>"><?= $q_score ?></span>
                <button class="vote-btn vote-down <?= $q_user_vote_class_down ?>" data-id="<?= $question['id'] ?>" data-type="question" data-vote="-1">👎</button>
            </div>
        </div>

        <h3 class="mt-5">Answers (<?= count($answers) ?>)</h3>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error" role="alert"><?= $error_message ?></div>
        <?php endif; ?>
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert"><?= $success_message ?></div>
        <?php endif; ?>

        <?php if (count($answers) > 0): ?>
            <?php foreach ($answers as $answer):
                $a_score = $answer['upvotes'] - $answer['downvotes'];
                $a_user_vote_class_up = ($answer['user_vote_status'] == '1') ? 'active' : '';
                $a_user_vote_class_down = ($answer['user_vote_status'] == '-1') ? 'active' : '';
            ?>
                <div class="answer-card">
                    <div class="answer-meta">
                        <img src="<?= get_avatar_path($answer['answer_avatar'], $answer['username']) ?>" alt="User Avatar" class="answer-poster-avatar">
                        Answered by <strong><?= htmlspecialchars($answer['username']) ?></strong> • <?= date('F j, Y, g:i a', strtotime($answer['created_at'])) ?>
                    </div>
                    <p class="card-text"><?= nl2br(htmlspecialchars($answer['content'])) ?></p>
                    <div class="d-flex align-items-center mt-2">
                        <button class="vote-btn vote-up <?= $a_user_vote_class_up ?>" data-id="<?= $answer['id'] ?>" data-type="answer" data-vote="1">👍</button>
                        <span class="vote-count text-primary" id="vote-count-answer-<?= $answer['id'] ?>"><?= $a_score ?></span>
                        <button class="vote-btn vote-down <?= $a_user_vote_class_down ?>" data-id="<?= $answer['id'] ?>" data-type="answer" data-vote="-1">👎</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-answers-message">No answers yet. Be the first to respond!</div>
        <?php endif; ?>

        <h3 class="mt-5">Your Answer</h3>
        <form action="view_question.php?id=<?= $question_id ?>" method="POST" class="form-answer">
            <textarea name="answer_content" class="form-control mb-3" placeholder="Type your answer here..." required></textarea>
            <button type="submit" name="submit_answer" class="btn btn-post-answer">Post Your Answer</button>
        </form>

        <p class="mt-4"><a href="dashboard.php" class="btn btn-link" style="color: var(--soft-text-color);">← Back to Dashboard</a></p>

    <?php else: // If question is null due to error ?>
        <div class="alert alert-error" role="alert">
            <?= $error_message ?: "Sorry, the question you are looking for could not be found or an error occurred." ?>
        </div>
        <p class="mt-4"><a href="dashboard.php" class="btn btn-link" style="color: var(--soft-text-color);">← Back to Dashboard</a></p>
    <?php endif; ?>
</div>

<footer class="footer mt-auto">
    <div class="container">
        &copy; <?= date('Y') ?> Horizon Connect. All rights reserved.
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.vote-btn').forEach(button => {
    button.addEventListener('click', async () => {
        const targetId = button.getAttribute('data-id');
        const voteValue = button.getAttribute('data-vote');
        const targetType = button.getAttribute('data-type'); // 'question' or 'answer'

        try {
            const response = await fetch('vote_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `target_type=${targetType}&target_id=${targetId}&vote=${voteValue}`
            });
            const data = await response.json();

            if (data.success) {
                document.getElementById(`vote-count-${targetType}-${targetId}`).innerText = data.new_score;

                // Update active classes for all buttons related to this target
                const allButtonsForTarget = document.querySelectorAll(`.vote-btn[data-id="${targetId}"][data-type="${targetType}"]`);
                allButtonsForTarget.forEach(btn => btn.classList.remove("active"));

                if (data.user_vote === 1) {
                    document.querySelector(`.vote-up[data-id="${targetId}"][data-type="${targetType}"]`).classList.add("active");
                } else if (data.user_vote === -1) {
                    document.querySelector(`.vote-down[data-id="${targetId}"][data-type="${targetType}"]`).classList.add("active");
                }
            } else {
                alert(data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            alert('An error occurred while voting. Please try again.');
        }
    });
});
</script>

</body>
</html>