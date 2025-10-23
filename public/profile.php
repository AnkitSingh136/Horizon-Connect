<?php
session_start();
require_once "../config/db.php"; // Ensure this path is correct

// Helper function to determine avatar path or generate a placeholder
// This function needs to be available wherever avatars are displayed.
// For consistency, I'm including it directly here again, or you could
// put it in a common 'helpers.php' file and include that in all pages.
function get_avatar_path($avatar_filename, $username) {
    // If a filename is provided, assume it's in the uploads/avatars directory
    if ($avatar_filename) {
        // Path from `public` directory to `uploads/avatars`
        // We'll adjust the upload_dir in the POST handler to use 'uploads/avatars/'
        return "uploads/avatars/" . htmlspecialchars($avatar_filename);
    }

    // If no avatar filename, generate a placeholder with the first initial
    $initial = !empty($username) ? strtoupper(substr($username, 0, 1)) : 'U'; // 'U' for Unknown if username is empty

    // Using a simple placeholder with initial. Customize colors to match your theme.
    // The background color #2e8b57 is a dark green, #ffffff is white text.
    return "https://via.placeholder.com/100/2e8b57/ffffff?text=" . $initial;
    // Note: Used 100x100 for a larger placeholder on the profile page itself.
}


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch user data *before* handling POST to check against old username
try {
    $stmt = $pdo->prepare("SELECT id, username, email, bio, avatar FROM users WHERE id = ?"); // Ensure avatar is selected
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) {
        die("User not found.");
    }
    // Update session username just in case it was changed (important for navbar)
    $_SESSION['username'] = $user['username'];
} catch (PDOException $e) {
    die("Database error fetching user: " . $e->getMessage());
}


// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_username = trim($_POST['username']);
    $new_bio = trim($_POST['bio']);
    
    $sql_parts = [];
    $params = [];

    // --- 1. Validate Username ---
    if (empty($new_username)) {
        $error = "Username cannot be empty.";
    } elseif ($new_username !== $user['username']) {
        // Username has changed, check if it's taken
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$new_username, $user_id]);
        if ($stmt->fetch()) {
            $error = "Username is already taken. Please choose another.";
        }
    }

    // --- 2. Handle Avatar Upload (if no username error) ---
    // Make sure to create the public/uploads/avatars directory and ensure it's writable
    $upload_dir = "uploads/avatars/";
    if (empty($error)) {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif']; // Added GIF for more flexibility
            $filename = $_FILES['avatar']['name'];
            $file_tmp = $_FILES['avatar']['tmp_name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (in_array($ext, $allowed)) {
                if (!is_dir($upload_dir)) {
                    // 0777 grants full permissions, consider more restrictive (e.g., 0755) in production
                    // Ensure the parent 'uploads' directory exists as well or create it.
                    mkdir($upload_dir, 0777, true);
                }
                
                $new_filename = uniqid('avatar_') . "." . $ext; // Add a prefix for clarity

                if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
                    $sql_parts[] = "avatar = ?";
                    $params[] = $new_filename;
                    
                    // Optionally delete old avatar file
                    if (!empty($user['avatar']) && file_exists($upload_dir . $user['avatar'])) {
                        unlink($upload_dir . $user['avatar']);
                    }
                } else {
                    $error = "Failed to move uploaded file. Check directory permissions (".$upload_dir.").";
                }
            } else {
                $error = "Only JPG, JPEG, PNG, or GIF files are allowed for avatars.";
            }
        }
    }

    // --- 3. Update Database (if no errors) ---
    if (empty($error)) {
        // Add username and bio to update query if they've changed
        if ($new_username !== $user['username']) {
            $sql_parts[] = "username = ?";
            $params[] = $new_username;
        }
        
        if ($new_bio !== $user['bio']) {
            $sql_parts[] = "bio = ?";
            $params[] = $new_bio;
        }

        if (!empty($sql_parts)) {
            $params[] = $user_id; // Add user_id for WHERE clause
            
            try {
                $stmt = $pdo->prepare("UPDATE users SET " . implode(", ", $sql_parts) . " WHERE id = ?");
                $stmt->execute($params);
                $success = "Profile updated successfully!";

                // Re-fetch user data to display updated info immediately
                $stmt = $pdo->prepare("SELECT id, username, email, bio, avatar FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                // Update session username in case it changed
                $_SESSION['username'] = $user['username'];

            } catch (PDOException $e) {
                $error = "Database error updating profile: " . $e->getMessage();
            }
        } else {
            // Nothing to update (e.g., just clicked submit with no changes)
            $success = "No changes were detected.";
        }
    }
}

// Fetch user's questions
try {
    $stmt = $pdo->prepare("SELECT id, title, created_at FROM questions WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $questions = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error fetching questions: " . $e->getMessage());
}

// Get the current user's avatar path for display in the header and form
$currentUserAvatarPath = get_avatar_path($user['avatar'], $user['username']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Horizon Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <style>
        /* Define your dark theme variables, consistent with dashboard/view_question */
        :root {
            --primary-bg: #1a1a2e; /* Deep purple-blue */
            --secondary-bg: #202030; /* Slightly lighter for cards */
            --accent-color: #007bff; /* Bright blue for links/highlights */
            --highlight-color: #6a0572; /* Darker purple for headings */
            --text-color: #e0e0e0; /* Off-white for general text */
            --soft-text-color: #b0b0b0; /* Lighter gray for meta info */
            --border-color: rgba(255, 255, 255, 0.1);
            --card-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            --input-bg: rgba(255, 255, 255, 0.08);
            --btn-primary-bg: #007bff;
            --btn-primary-hover: #0056b3;
            --btn-accent-bg: #28a745; /* Green for submit */
            --btn-accent-hover: #218838;
            --vote-up-color: #28a745; /* Green */
            --vote-down-color: #dc3545; /* Red */
        }

        body {
            background-color: var(--primary-bg);
            color: var(--text-color);
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
        }

        .container {
            max-width: 960px;
        }

        .card {
            background-color: var(--secondary-bg);
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border-color);
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }

        h2, h3 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            color: var(--accent-color);
        }

        .profile-avatar-lg {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--accent-color);
            box-shadow: 0 0 15px rgba(0, 123, 255, 0.5);
            transition: all 0.3s ease;
        }
        .profile-avatar-lg:hover {
            transform: scale(1.05);
            border-color: var(--highlight-color);
            box-shadow: 0 0 20px rgba(106, 5, 114, 0.7);
        }

        .text-gray-900 { color: var(--text-color); } /* Override tailwind default */
        .text-gray-600 { color: var(--soft-text-color); }
        .text-gray-500 { color: var(--soft-text-color); }
        .border-gray-200 { border-color: var(--border-color); }
        .bg-gray-100 { background-color: var(--primary-bg); } /* Overridden for body, but keep for other elements if needed */
        .bg-gray-50 { background-color: var(--input-bg); } /* Table header background */


        input[type="text"], textarea {
            background-color: var(--input-bg);
            color: var(--text-color);
            border-color: var(--border-color);
        }
        input[type="text"]::placeholder, textarea::placeholder {
            color: var(--soft-text-color);
        }
        input[type="text"]:focus, textarea:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.3);
            outline: none;
        }

        /* File input styling */
        input[type="file"]::file-selector-button {
            background-color: var(--btn-primary-bg);
            color: var(--text-color);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        input[type="file"]::file-selector-button:hover {
            background-color: var(--btn-primary-hover);
        }

        .btn-update-profile {
            background-color: var(--btn-primary-bg);
            color: var(--text-color);
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
            border: none;
        }
        .btn-update-profile:hover {
            background-color: var(--btn-primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.4);
        }
        .btn-update-profile:focus {
            outline: none;
            box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.4);
        }

        .btn-link-action {
            color: var(--accent-color);
            transition: color 0.2s ease;
        }
        .btn-link-action:hover {
            color: var(--highlight-color);
            text-decoration: underline;
        }

        /* Table styling */
        table {
            color: var(--text-color);
        }
        th {
            color: var(--soft-text-color);
            background-color: var(--input-bg);
        }
        td {
            color: var(--text-color);
        }
        .divide-gray-200 > * + * {
            border-color: var(--border-color);
        }
        .text-blue-600 { color: var(--accent-color); }
        .hover\:text-blue-800:hover { color: var(--btn-primary-hover); }
        .text-indigo-600 { color: var(--highlight-color); }
        .hover\:text-indigo-900:hover { color: #8a0094; } /* Darker highlight */
        .text-red-600 { color: var(--vote-down-color); }
        .hover\:text-red-900:hover { color: #b30000; } /* Darker red */
        
        /* Message boxes */
        .bg-green-100 { background-color: rgba(40, 167, 69, 0.2); border-color: rgba(40, 167, 69, 0.5); }
        .text-green-700 { color: var(--vote-up-color); }
        .bg-red-100 { background-color: rgba(220, 53, 69, 0.2); border-color: rgba(220, 53, 69, 0.5); }
        .text-red-700 { color: var(--vote-down-color); }

        /* Responsive */
        @media (max-width: 640px) {
            .profile-avatar-lg {
                width: 100px;
                height: 100px;
            }
            .flex-col-sm {
                flex-direction: column;
                align-items: center;
            }
            .text-center-sm {
                text-align: center;
            }
        }

    </style>
</head>
<body class="font-sans antialiased">

    <div class="container mx-auto p-4 sm:p-6 lg:p-8">

        <a href="dashboard.php" class="inline-flex items-center btn-link-action mb-6 group">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1 transition-transform group-hover:-translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Back to Dashboard
        </a>

        <div class="card p-6 sm:p-8 mb-6">
            <div class="flex flex-col sm:flex-row items-center sm:items-start sm:gap-6 flex-col-sm">
                <img class="profile-avatar-lg mb-4 sm:mb-0" 
                     src="<?= $currentUserAvatarPath ?>" 
                     alt="Avatar">
                <div class="text-center sm:text-left text-center-sm">
                    <h2 class="text-3xl font-bold"><?= htmlspecialchars($user['username']) ?></h2>
                    <p class="text-lg text-soft-text-color"><?= htmlspecialchars($user['email']) ?></p>
                    <p class="text-md text-soft-text-color mt-2"><?= nl2br(htmlspecialchars($user['bio'])) ?: 'No bio provided.' ?></p>
                </div>
            </div>
        </div>

        <div class="card p-6 sm:p-8 mb-6">
            <h3 class="text-2xl font-semibold text-highlight-color mb-6 pb-4 border-b border-border-color">Update Profile</h3>

            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
                    <span class="block sm:inline"><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
                    <span class="block sm:inline"><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label for="username" class="block text-sm font-medium text-text-color mb-1">Username</label>
                    <input 
                        type="text" 
                        name="username" 
                        id="username"
                        class="w-full p-3 border rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                        value="<?= htmlspecialchars($user['username']) ?>" 
                        required>
                </div>

                <div>
                    <label for="bio" class="block text-sm font-medium text-text-color mb-1">Bio / Description</label>
                    <textarea 
                        name="bio" 
                        id="bio"
                        rows="4"
                        class="w-full p-3 border rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition duration-200"
                        placeholder="Tell us a little about yourself..."><?= htmlspecialchars($user['bio']) ?></textarea>
                </div>
                
                <div>
                    <label for="avatar" class="block text-sm font-medium text-text-color mb-1">Change Avatar</label>
                    <input 
                        type="file" 
                        name="avatar" 
                        id="avatar"
                        accept="image/jpeg, image/png, image/gif"
                        class="w-full text-sm text-soft-text-color file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-xs text-soft-text-color mt-1">Only JPG, JPEG, PNG, or GIF files allowed.</p>
                </div>

                <div>
                    <button 
                        type="submit"
                        class="w-full sm:w-auto btn-update-profile inline-flex items-center justify-center"
                    >
                        <i class="fas fa-save mr-2"></i> Update Profile
                    </button>
                </div>
            </form>
        </div>

        <div class="card overflow-hidden">
            <h3 class="text-2xl font-semibold text-highlight-color p-6 sm:p-8 border-b border-border-color">My Questions</h3>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border-color">
                    <thead class="bg-input-bg">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-soft-text-color uppercase tracking-wider">Title</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-soft-text-color uppercase tracking-wider">Created At</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-soft-text-color uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-color">
                        <?php if ($questions): ?>
                            <?php foreach ($questions as $q): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <a href="view_question.php?id=<?= $q['id'] ?>" class="text-sm font-medium text-accent-color hover:underline truncate" title="<?= htmlspecialchars($q['title']) ?>">
                                            <?= htmlspecialchars($q['title']) ?>
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-soft-text-color">
                                        <?= date("F j, Y", strtotime($q['created_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <a href="edit_question.php?id=<?= $q['id'] ?>" class="text-highlight-color hover:text-purple-700 btn-link-action">Edit</a>
                                        <a href="delete_question.php?id=<?= $q['id'] ?>" class="text-vote-down-color hover:text-red-700 btn-link-action" onclick="return confirm('Are you sure you want to delete this question?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-center text-sm text-soft-text-color">
                                    You haven't posted any questions yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div> </body>
</html>