<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../models/User.php';

session_start();

$userModel = new User($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // REGISTER
    if (isset($_POST['action']) && $_POST['action'] === 'register') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm = $_POST['confirm'];

        if ($password !== $confirm) {
            $_SESSION['error'] = "Passwords do not match.";
            header("Location: ../../public/register.php");
            exit;
        }

        $result = $userModel->register($username, $email, $password);
        if ($result === true) {
            $_SESSION['success'] = "Registration successful. Please login.";
            header("Location: ../../public/login.php");
        } else {
            $_SESSION['error'] = $result;
            header("Location: ../../public/register.php");
        }
        exit;
    }

    // LOGIN
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        $user = $userModel->login($email, $password);
        if ($user) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ];
            header("Location: ../../public/dashboard.php");
        } else {
            $_SESSION['error'] = "Invalid email or password.";
            header("Location: ../../public/login.php");
        }
        exit;
    }
}
?>
