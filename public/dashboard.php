<?php
session_start();
require_once "../config/db.php"; // Assuming this file sets up and provides $pdo

// Helper function to determine avatar path or generate a placeholder
// Now CORRECTED based on your file structure: "uploads/avatars/"
function get_avatar_path($avatar_filename, $username) {
    if ($avatar_filename) {
        // CORRECTED PATH: Relative to public/ directory itself
        return "uploads/avatars/" . htmlspecialchars($avatar_filename);
    }
    // Placeholder avatar if no avatar is uploaded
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

// Search functionality
$search = trim($_GET['search'] ?? "");

// Fetch questions with votes, current user's vote status, POSTER'S AVATAR, AND QUESTION IMAGE
$query = "
    SELECT
        q.id,
        q.title,
        q.content,
        q.created_at,
        q.image_path,
        u.username,
        u.avatar,
        (SELECT COUNT(*) FROM votes v
         WHERE v.target_type='question'
         AND v.target_id=q.id
         AND v.vote=1) AS upvotes,
        (SELECT COUNT(*) FROM votes v
         WHERE v.target_type='question'
         AND v.target_id=q.id
         AND v.vote=-1) AS downvotes,
        (SELECT v.vote FROM votes v
         WHERE v.target_type='question'
         AND v.target_id=q.id
         AND v.user_id=:user_id) AS user_vote_status
    FROM questions q
    JOIN users u ON q.user_id = u.id
";

if ($search !== "") {
    $query .= " WHERE q.title LIKE :search OR q.content LIKE :search";
}

$query .= " ORDER BY q.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->bindValue(":user_id", $user_id, PDO::PARAM_INT); // Bind user_id for vote status
if ($search !== "") {
    $stmt->bindValue(":search", "%$search%");
}
$stmt->execute();
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user avatar for the logged-in user (for the navbar)
try {
    $stmtAvatar = $pdo->prepare("SELECT avatar FROM users WHERE id=?");
    $stmtAvatar->execute([$user_id]);
    $userAvatarFilename = $stmtAvatar->fetchColumn();
    $userAvatarPath = get_avatar_path($userAvatarFilename, $username); // Use the helper function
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
    <title>Dashboard | Horizon Connect Forum</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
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

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--primary-bg);
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Custom Scrollbar for better aesthetics */
        body::-webkit-scrollbar {
            width: 8px;
        }
        body::-webkit-scrollbar-track {
            background: var(--primary-bg);
        }
        body::-webkit-scrollbar-thumb {
            background-color: var(--highlight-color);
            border-radius: 4px;
            border: 2px solid var(--primary-bg);
        }
        body::-webkit-scrollbar-thumb:hover {
            background-color: var(--accent-color);
        }


        .navbar {
            background-color: var(--secondary-bg);
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            padding: 1rem 0;
        }
        .navbar-brand {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            color: var(--text-color) !important;
            display: flex;
            align-items: center;
        }
        .navbar-brand .logo-icon {
            font-size: 1.5rem;
            color: var(--accent-color);
            margin-right: 8px;
            transition: transform 0.3s ease;
        }
        .navbar-brand:hover .logo-icon {
            transform: rotate(15deg) scale(1.1);
        }
        .navbar-brand .logo-text {
            color: var(--highlight-color);
            font-size: 1.25rem;
        }

        .nav-link {
            color: var(--text-color) !important;
            transition: color 0.3s ease;
        }
        .nav-link:hover {
            color: var(--accent-color) !important;
        }

        .btn-navbar-action {
            background: var(--btn-primary-bg);
            color: var(--text-color);
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }
        .btn-navbar-action:hover {
            background: var(--btn-primary-hover);
            color: var(--accent-color);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
        }

        .btn-logout {
            background: var(--vote-down-color);
            color: var(--text-color);
        }
        .btn-logout:hover {
            background: #e04b4b;
            color: var(--text-color);
        }

        .profile-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--accent-color);
            transition: transform 0.3s ease, border-color 0.3s ease;
            box-shadow: 0 0 8px rgba(139, 233, 253, 0.5);
        }
        .profile-avatar:hover {
            transform: scale(1.05);
            border-color: var(--highlight-color);
            box-shadow: 0 0 12px rgba(255, 121, 198, 0.7);
        }

        .container.mt-4 {
            flex: 1; /* Allows content to grow */
        }

        h3 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 600;
            color: var(--highlight-color);
            margin-bottom: 25px;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
        }

        /* Search Form Styling */
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
        }
        .search-input {
            flex-grow: 1;
            padding: 12px 18px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background-color: var(--input-bg);
            color: var(--text-color);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .search-input::placeholder {
            color: var(--soft-text-color);
        }
        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(139, 233, 253, 0.3);
            background-color: rgba(255, 255, 255, 0.08);
        }
        .search-button {
            background: var(--btn-accent-bg);
            border: none;
            color: var(--text-color);
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }
        .search-button:hover {
            background: var(--btn-accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
        }

        /* Question Card Styling */
        .question-card {
            background-color: var(--secondary-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--card-shadow);
            margin-bottom: 25px;
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            border: 1px solid var(--border-color);
        }
        .question-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }
        .card-title {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 10px;
            font-size: 1.5rem;
        }
        .card-text {
            color: var(--text-color);
            line-height: 1.6;
            margin-bottom: 15px;
        }
        .question-meta {
            font-size: 0.85rem;
            color: var(--soft-text-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .question-meta strong {
            color: var(--highlight-color);
            font-weight: 500;
        }
        .question-meta .fa-user, .question-meta .fa-clock {
            color: var(--accent-color);
        }

        .question-image-container {
            margin-top: 15px;
            margin-bottom: 15px;
            text-align: center; /* Center the image */
        }
        .question-image-container img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }


        .vote-section {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .vote-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.5rem;
            transition: color 0.2s ease, transform 0.2s ease;
            color: var(--soft-text-color); /* Default neutral color */
            padding: 5px 8px; /* Added padding to make click area larger */
            border-radius: 5px; /* So it looks like a button */
        }
        .vote-btn:hover {
            transform: scale(1.1);
            background-color: rgba(255, 255, 255, 0.05);
        }

        .vote-up.active { color: var(--vote-up-color); }
        .vote-down.active { color: var(--vote-down-color); }
        .vote-up:hover { color: var(--vote-up-color); }
        .vote-down:hover { color: var(--vote-down-color); }

        .vote-count {
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--text-color);
            min-width: 30px; /* Ensure consistent spacing */
            text-align: center;
        }

        .btn-view-question {
            background: var(--btn-accent-bg);
            border: none;
            color: var(--text-color);
            padding: 8px 18px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
            margin-left: auto; /* Push to the right */
        }
        .btn-view-question:hover {
            background: var(--btn-accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
        }

        .alert-info {
            background-color: rgba(139, 233, 253, 0.1);
            color: var(--accent-color);
            border: 1px solid var(--accent-color);
            border-radius: 10px;
            padding: 15px;
            font-size: 1.1rem;
            text-align: center;
        }

        /* Avatar in question meta */
        .question-poster-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--accent-color);
            margin-right: 8px;
            box-shadow: 0 0 5px rgba(139, 233, 253, 0.3);
        }

        /* Footer (Optional, but good practice) */
        .footer {
            background-color: var(--secondary-bg);
            color: var(--soft-text-color);
            text-align: center;
            padding: 20px 0;
            margin-top: 40px;
            border-top: 1px solid var(--border-color);
        }
        .footer a {
            color: var(--accent-color);
            text-decoration: none;
        }
        .footer a:hover {
            text-decoration: underline;
        }

        /* Media Queries for Responsiveness */
        @media (max-width: 768px) {
            .navbar .container {
                flex-wrap: wrap;
                justify-content: center;
            }
            .navbar-brand, .ms-auto {
                width: 100%;
                justify-content: center;
                margin-bottom: 10px;
            }
            .ms-auto .btn {
                margin-bottom: 5px;
            }
            .search-form {
                flex-direction: column;
            }
            .search-input, .search-button {
                width: 100%;
            }
            .question-card {
                padding: 15px;
            }
            .card-title {
                font-size: 1.25rem;
            }
            .question-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            .vote-section {
                justify-content: center;
            }
            .btn-view-question {
                margin-left: 0; /* Align with other content */
                width: 100%;
                margin-top: 15px;
            }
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
    <h3>Hello, <?= htmlspecialchars($username) ?>! What's on your mind today?</h3>

    <form method="GET" class="search-form">
        <input type="text" name="search" class="search-input" placeholder="🔍 Search questions by title or content..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn search-button">Search</button>
    </form>

    <?php if (count($questions) > 0): ?>
        <?php foreach ($questions as $q):
            $score = $q['upvotes'] - $q['downvotes'];
            $user_vote_class_up = '';
            $user_vote_class_down = '';

            // Apply 'active' class based on user's current vote
            if ($q['user_vote_status'] == '1') {
                $user_vote_class_up = 'active';
            } elseif ($q['user_vote_status'] == '-1') {
                $user_vote_class_down = 'active';
            }
        ?>
            <div class="question-card">
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($q['title']) ?></h5>
                    <div class="question-meta mb-2">
                        <img src="<?= get_avatar_path($q['avatar'], $q['username']) ?>" alt="User Avatar" class="question-poster-avatar">
                        Posted by <strong><?= htmlspecialchars($q['username']) ?></strong> • <?= date('F j, Y, g:i a', strtotime($q['created_at'])) ?>
                    </div>
                    <?php if (!empty($q['image_path'])): ?>
                        <div class="question-image-container">
                            <img src="<?= htmlspecialchars($q['image_path']) ?>" alt="Question Image">
                        </div>
                    <?php endif; ?>
                    <p class="card-text"><?= nl2br(htmlspecialchars($q['content'])) ?></p>
                    
                    <div class="d-flex align-items-center">
                        <button class="vote-btn vote-up <?= $user_vote_class_up ?>" data-id="<?= $q['id'] ?>" data-vote="1">👍</button>
                        <span class="vote-count text-primary" id="vote-count-question-<?= $q['id'] ?>"><?= $score ?></span>
                        <button class="vote-btn vote-down <?= $user_vote_class_down ?>" data-id="<?= $q['id'] ?>" data-vote="-1">👎</button>
                        <a href="view_question.php?id=<?= $q['id'] ?>" class="btn btn-view-question">
                            <i class="fas fa-comments me-1"></i> View Question
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info">No questions found. Be the first to <a href="add_question.php" class="alert-link">ask a question</a>!</div>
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
        const questionId = button.getAttribute('data-id');
        const voteValue = button.getAttribute('data-vote');
        const targetType = 'question';

        try {
            const response = await fetch('vote_action.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `target_type=${targetType}&target_id=${questionId}&vote=${voteValue}`
            });
            const data = await response.json();

            if (data.success) {
                document.getElementById(`vote-count-question-${questionId}`).innerText = data.new_score;

                const upBtn = document.querySelector(`.vote-up[data-id="${questionId}"]`);
                const downBtn = document.querySelector(`.vote-down[data-id="${questionId}"]`);

                upBtn.classList.remove("active");
                downBtn.classList.remove("active");

                if (data.user_vote === 1) upBtn.classList.add("active");
                if (data.user_vote === -1) downBtn.classList.add("active");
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