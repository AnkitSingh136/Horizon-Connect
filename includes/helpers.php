<?php
// includes/functions.php

// Function to check if a user is logged in
function isLoggedIn() {
    // Make sure session is started before checking
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user_id']);
}

// Function to redirect to another page
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// You can add more general helper functions here for validation, sanitization, etc.
// For example:
function sanitizeInput($data) {
    // Remove whitespace from the beginning and end of string
    $data = trim($data);
    // Remove backslashes
    $data = stripslashes($data);
    // Convert special characters to HTML entities
    $data = htmlspecialchars($data);
    return $data;
}

?>