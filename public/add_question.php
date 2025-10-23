<?php
// public/add_question.php

// --- DEBUGGING ONLY: REMOVE OR COMMENT OUT IN PRODUCTION ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// --- END DEBUGGING CODE ---

session_start();
require_once "../config/db.php"; // For $pdo connection

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$error_message = '';
$success_message = '';

// Helper function to determine avatar path or generate a placeholder
// This path is CORRECTED based on your file structure: public/uploads/avatars/
function get_avatar_path($avatar_filename, $username) {
    if ($avatar_filename) {
        // Path relative to the public/ directory itself
        return "uploads/avatars/" . htmlspecialchars($avatar_filename);
    }
    // Placeholder avatar if no avatar is uploaded or if filename is null
    $initial = !empty($username) ? strtoupper(substr($username, 0, 1)) : 'U';
    return "https://via.placeholder.com/40/2e8b57/ffffff?text=" . $initial;
}

// Function to generate a URL-friendly slug
function generate_slug($text) {
    // Replace non-alphanumeric characters (except dashes) with a dash
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    // Transliterate to ASCII
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    // Remove characters not suitable for a URL
    $text = preg_replace('~[^-\w]+~', '', $text);
    // Trim dashes from start and end
    $text = trim($text, '-');
    // Convert to lowercase
    $text = strtolower($text);
    // Remove duplicate dashes
    $text = preg_replace('~-+~', '-', $text);

    if (empty($text)) {
        return 'n-a'; // Fallback if title is empty or becomes empty after slugification
    }
    return $text;
}


// Fetch user avatar for the logged-in user (for the navbar)
try {
    $stmtAvatar = $pdo->prepare("SELECT avatar FROM users WHERE id=?");
    $stmtAvatar->execute([$user_id]);
    $userAvatarFilename = $stmtAvatar->fetchColumn();
    // Pass the fetched filename and username to the helper
    $userAvatarPath = get_avatar_path($userAvatarFilename, $username);
} catch (PDOException $e) {
    error_log("Error fetching user avatar for navbar: " . $e->getMessage());
    $userAvatarPath = get_avatar_path(null, $username); // Fallback to placeholder
    // If you're still debugging, uncomment this line temporarily for more info on avatar fetch error:
    // $error_message .= " (Avatar fetch error: " . $e->getMessage() . ")";
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $image_path = null; // Default to no image
    $slug = ''; // Initialize slug

    // Input validation
    if (empty($title)) {
        $error_message .= "Question title is required.<br>";
    } else {
        // --- NEW: Generate slug from the title ---
        $slug = generate_slug($title);
        // Ensure slug is unique (important if multiple questions could have same title)
        // This is a basic check. For high-traffic sites, you might need a more robust approach (e.g., adding a counter).
        $original_slug = $slug;
        $counter = 1;
        while (true) {
            $stmtCheckSlug = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE slug = ?");
            $stmtCheckSlug->execute([$slug]);
            if ($stmtCheckSlug->fetchColumn() == 0) {
                break; // Slug is unique, break the loop
            }
            $slug = $original_slug . '-' . $counter++; // Append counter if not unique
        }
    }

    if (empty($content)) {
        $error_message .= "Question details are required.<br>";
    }

    // Process image upload only if there are no validation errors so far
    if (empty($error_message)) {
        if (isset($_FILES['question_image']) && $_FILES['question_image']['error'] === UPLOAD_ERR_OK) {
            // Define the target directory for question images within the public folder
            // __DIR__ is the directory of the current script (public/), so this resolves to public/uploads/questions/
            $target_dir = __DIR__ . "/uploads/questions/";

            // Ensure the directory exists and is writable
            if (!is_dir($target_dir)) {
                // If directory doesn't exist, try to create it with write permissions
                // 0775 is generally good (owner and group can write, others can read+execute)
                // If you still have issues, try 0777 temporarily, but it's less secure
                if (!mkdir($target_dir, 0775, true)) {
                    $error_message .= "Failed to create upload directory. Check permissions for " . htmlspecialchars($target_dir) . "<br>";
                }
            }

            if (empty($error_message)) { // Proceed with file operations only if directory is confirmed good
                $image_file_type = strtolower(pathinfo($_FILES['question_image']['name'], PATHINFO_EXTENSION));
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                $max_file_size = 5 * 1024 * 1024; // 5 MB

                if (!in_array($image_file_type, $allowed_types)) {
                    $error_message .= "Only JPG, JPEG, PNG & GIF files are allowed for question images.<br>";
                }
                if ($_FILES['question_image']['size'] > $max_file_size) {
                    $error_message .= "Question image file is too large, max 5MB allowed.<br>";
                }

                if (empty($error_message)) {
                    // Generate a unique filename to prevent conflicts
                    $new_file_name = uniqid('question_') . '.' . $image_file_type;
                    $target_file = $target_dir . $new_file_name;

                    if (move_uploaded_file($_FILES['question_image']['tmp_name'], $target_file)) {
                        // Store the path relative to the 'public' directory in the database
                        $image_path = 'uploads/questions/' . $new_file_name;
                    } else {
                        $error_message .= "Sorry, there was an error uploading your question image. (Upload Error Code: " . $_FILES['question_image']['error'] . ")<br>";
                        // For more detailed upload errors:
                        // error_log("File upload failed for " . $_FILES['question_image']['name'] . ": Code " . $_FILES['question_image']['error']);
                    }
                }
            }
        } elseif (isset($_FILES['question_image']) && $_FILES['question_image']['error'] !== UPLOAD_ERR_NO_FILE) {
             // Handle other upload errors like UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE etc.
             // UPLOAD_ERR_NO_FILE means no file was selected, which is not an error here as it's optional.
             $error_message .= "An upload error occurred: Code " . $_FILES['question_image']['error'] . ". Please try again.<br>";
             // Reference for error codes: https://www.php.net/manual/en/features.file-upload.errors.php
        }
    }

    // If no errors from input validation or file upload, attempt database insertion
    if (empty($error_message)) {
        try {
            // --- UPDATED: Included 'slug' in the INSERT statement ---
            $stmt = $pdo->prepare("INSERT INTO questions (user_id, title, content, slug, image_path) VALUES (:user_id, :title, :content, :slug, :image_path)");
            $stmt->execute([
                ':user_id' => $user_id,
                ':title' => $title,
                ':content' => $content,
                ':slug' => $slug, // --- NEW: Pass the generated slug ---
                ':image_path' => $image_path // This will be NULL if no image was uploaded, which is acceptable
            ]);
            $success_message = "Your question has been posted successfully!";
            // Redirect to the newly created question's view page
            header("Location: view_question.php?id=" . $pdo->lastInsertId());
            exit();
        } catch (PDOException $e) {
            // Log the full database error for server-side debugging
            error_log("Question post database error: " . $e->getMessage());

            // --- IMPORTANT: FOR DEBUGGING, DISPLAY THE ACTUAL DB ERROR ---
            $error_message = "Database Error: " . $e->getMessage();
            // --- IN PRODUCTION, YOU WOULD USE A MORE GENERIC MESSAGE LIKE THIS: ---
            // $error_message = "An unexpected database error occurred while posting your question. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ask Question | Horizon Connect Forum</title>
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
        /* Form specific styles */
        .form-label {
            color: var(--accent-color);
            font-weight: 600;
            margin-bottom: 8px;
        }
        .form-control, .form-control:focus {
            background-color: var(--input-bg);
            color: var(--text-color);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(139, 233, 253, 0.3);
            border-color: var(--accent-color);
        }
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        .btn-submit-question {
            background: var(--btn-accent-bg);
            border: none;
            color: var(--text-color);
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
            margin-top: 20px;
        }
        .btn-submit-question:hover {
            background: var(--btn-accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
        }
        .alert-error {
            background-color: rgba(255, 85, 85, 0.1);
            color: var(--vote-down-color);
            border: 1px solid var(--vote-down-color);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: rgba(80, 250, 123, 0.1);
            color: var(--vote-up-color);
            border: 1px solid var(--vote-up-color);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
        /* Footer (Optional, but good practice) */
        .footer { background-color: var(--secondary-bg); color: var(--soft-text-color); text-align: center; padding: 20px 0; margin-top: 40px; border-top: 1px solid var(--border-color); }
        .footer a { color: var(--accent-color); text-decoration: none; }
        .footer a:hover { text-decoration: underline; }

        /* Media Queries */
        @media (max-width: 768px) {
            .navbar .container { flex-wrap: wrap; justify-content: center; }
            .navbar-brand, .ms-auto { width: 100%; justify-content: center; margin-bottom: 10px; }
            .ms-auto .btn { margin-bottom: 5px; }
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
    <h3>Ask a New Question</h3>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-error" role="alert">
            <?= $error_message ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success" role="alert">
            <?= $success_message ?>
        </div>
    <?php endif; ?>

    <form action="add_question.php" method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="title" class="form-label">Question Title</label>
            <input type="text" class="form-control" id="title" name="title" required placeholder="Enter a concise title for your question" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label for="content" class="form-label">Question Details</label>
            <textarea class="form-control" id="content" name="content" rows="8" required placeholder="Provide details, context, and any relevant information."><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label for="question_image" class="form-label">Upload an Image (Optional)</label>
            <input type="file" class="form-control" id="question_image" name="question_image" accept="image/png, image/jpeg, image/gif">
            <div class="form-text text-muted">Max 5MB. JPG, JPEG, PNG, GIF formats only.</div>
        </div>
        <button type="submit" class="btn btn-submit-question">Post Question</button>
    </form>

    <p class="mt-4"><a href="dashboard.php" class="btn btn-link" style="color: var(--soft-text-color);">← Back to Dashboard</a></p>
</div>

<footer class="footer mt-auto">
    <div class="container">
        &copy; <?= date('Y') ?> Horizon Connect. All rights reserved.
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>