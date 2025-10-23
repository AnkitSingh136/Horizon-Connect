<?php
session_start();

// If user already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome | TaskMaster</title>

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .welcome-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 500px;
        }

        h1 {
            font-weight: 700;
            margin-bottom: 15px;
        }

        p {
            font-size: 1.1rem;
            color: #eaeaea;
        }

        .btn-custom {
            width: 45%;
            font-weight: 600;
            border-radius: 50px;
            padding: 12px 0;
        }

        .btn-login {
            background-color: #fff;
            color: #764ba2;
            border: none;
        }

        .btn-register {
            background-color: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-login:hover {
            background-color: #f0f0f0;
        }

        .btn-register:hover {
            background-color: white;
            color: #764ba2;
        }

        footer {
            position: absolute;
            bottom: 20px;
            text-align: center;
            width: 100%;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.8);
        }
    </style>
</head>

<body>
    <div class="welcome-container animate__animated animate__fadeInDown">
        <h1>👋 Welcome to <span style="color:#ffdf5d;">TaskMaster</span></h1>
        <p>Organize your day, manage your goals, and track your progress — all in one simple dashboard.</p>

        <div class="mt-4 d-flex justify-content-around">
            <a href="login.php" class="btn btn-custom btn-login">Login</a>
            <a href="register.php" class="btn btn-custom btn-register">Register</a>
        </div>
    </div>

    <footer>
        © <?= date("Y") ?> TaskMaster | Built with ❤️ using PHP & Bootstrap
    </footer>
</body>
</html>
