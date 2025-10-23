<?php
session_start();
require_once "../config/db.php";

$error = '';

// Redirect if no email is in session (meaning user didn't come from forgot_password.php properly)
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email_for_reset = $_SESSION['reset_email'];

if (!isset($pdo)) {
    $error = "Database connection not established. Please check db.php.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($pdo)) {
    $otp_entered = trim($_POST['otp']);

    if (empty($otp_entered)) {
        $error = "Please enter the OTP.";
    } elseif (!preg_match("/^\d{6}$/", $otp_entered)) { // Basic validation for 6 digits
        $error = "OTP must be a 6-digit number.";
    } else {
        try {
            // Check OTP against database
            // Ensure the email matches the session variable
            $stmt = $pdo->prepare("SELECT user_id, expires_at FROM password_resets WHERE email=? AND otp=?");
            $stmt->execute([$email_for_reset, $otp_entered]);
            $reset_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($reset_data) {
                if (strtotime($reset_data['expires_at']) > time()) {
                    // OTP is valid and not expired
                    $_SESSION['user_id_for_reset'] = $reset_data['user_id']; // Store user ID for final password reset
                    unset($_SESSION['reset_email']); // Clear this specific session variable as we're moving to next step
                    
                    // Immediately delete the used OTP to prevent replay attacks and ensure one-time use
                    $delete_stmt = $pdo->prepare("DELETE FROM password_resets WHERE email=?");
                    $delete_stmt->execute([$email_for_reset]);

                    header("Location: reset_password.php");
                    exit();
                } else {
                    $error = "OTP has expired. Please request a new one.";
                    // Optionally delete the expired OTP here to keep table clean
                    $delete_stmt = $pdo->prepare("DELETE FROM password_resets WHERE email=?");
                    $delete_stmt->execute([$email_for_reset]);
                }
            } else {
                $error = "Invalid OTP. Please try again.";
            }

        } catch (PDOException $e) {
            $error = "Database error. Please try again later. (" . $e->getMessage() . ")";
            // error_log("OTP verification DB error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | Horizon Connect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        :root {
            --primary-gradient: linear-gradient(135deg, #6a82fb, #fc5c7d);
            --secondary-gradient: linear-gradient(135deg, #56ab2f, #a8e063);
            --card-bg: rgba(255, 255, 255, 0.1);
            --card-border: rgba(255, 255, 255, 0.2);
            --text-color: #e0e0e0;
            --input-bg: rgba(255, 255, 255, 0.08);
            --input-border: rgba(255, 255, 255, 0.15);
            --button-gradient: linear-gradient(90deg, #00c6ff, #0072ff);
            --link-color: #92e3a9;
            --error-color: #ff6b6b;
            --glow-color: rgba(255, 255, 255, 0.3);
            --placeholder-color: rgba(255, 255, 255, 0.5);
            --success-color: #4CAF50;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            background-size: 400% 400%;
            animation: gradientAnimation 15s ease infinite;
            overflow: hidden;
            color: var(--text-color);
            position: relative;
        }

        @keyframes gradientAnimation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }
        .particle {
            position: absolute;
            background: var(--glow-color);
            border-radius: 50%;
            animation: moveParticles 20s infinite ease-in-out;
            opacity: 0;
        }

        @keyframes moveParticles {
            0% { transform: translate(0, 0); opacity: 0; }
            20% { opacity: 1; }
            80% { opacity: 1; }
            100% { transform: translate(var(--x), var(--y)); opacity: 0; }
        }

        .otp-card {
            background: var(--card-bg);
            backdrop-filter: blur(15px);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
            text-align: center;
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 1;
            transition: all 0.3s ease;
            transform: scale(0.95);
        }

        .otp-card:hover {
            transform: scale(1);
            box-shadow: 0 12px 40px 0 rgba(0, 0, 0, 0.45);
        }

        .logo-container {
            margin-bottom: 25px;
        }

        .logo {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 0 15px rgba(0, 198, 255, 0.5);
        }
        .logo svg {
            width: 50px;
            height: 50px;
            fill: url(#logoGradient);
            stroke: none;
        }
        .logo-text {
            font-size: 1.1em;
            font-weight: 600;
            color: var(--text-color);
            margin-top: 10px;
            letter-spacing: 0.5px;
            text-shadow: 0 0 5px rgba(0, 198, 255, 0.3);
        }

        h3 {
            font-weight: 600;
            margin-bottom: 30px;
            color: #fff;
            text-shadow: 0 0 10px rgba(0, 198, 255, 0.2);
        }

        .form-control {
            background-color: var(--input-bg);
            border: 1px solid var(--input-border);
            color: #333;
            padding: 12px 18px;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .form-control::placeholder {
            color: var(--placeholder-color);
            opacity: 1;
        }

        .form-control:focus {
            background-color: rgba(255, 255, 255, 0.12);
            border-color: rgba(0, 198, 255, 0.5);
            box-shadow: 0 0 0 0.25rem rgba(0, 198, 255, 0.25), inset 0 1px 3px rgba(0, 0, 0, 0.2);
            color: #333;
        }

        .mb-3 {
            position: relative;
        }

        label {
            display: none;
        }

        .form-label-floating {
            position: absolute;
            top: 12px;
            left: 18px;
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9em;
            pointer-events: none;
            transition: all 0.2s ease-out;
            transform-origin: left top;
            padding: 0 5px;
            background-color: transparent;
            z-index: 2;
        }

        .form-control.with-icon {
            padding-left: 45px;
        }

        .form-label-floating.with-icon-label {
            left: 45px;
        }

        .form-control:focus + .form-label-floating,
        .form-control:not(:placeholder-shown) + .form-label-floating {
            top: -10px;
            left: 15px;
            font-size: 0.75em;
            color: #333;
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 5px;
            transform: scale(0.9);
            box-shadow: 0 0 5px rgba(0, 198, 255, 0.1);
        }
        .form-control.with-icon:focus + .form-label-floating.with-icon-label,
        .form-control.with-icon:not(:placeholder-shown) + .form-label-floating.with-icon-label {
            left: 40px;
        }

        .btn-custom-gradient {
            background: var(--button-gradient);
            border: none;
            color: #fff;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.1em;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 114, 255, 0.4);
            position: relative;
            overflow: hidden;
            z-index: 1;
            width: 100%;
        }

        .btn-custom-gradient:hover {
            box-shadow: 0 7px 20px rgba(0, 114, 255, 0.6);
            transform: translateY(-2px);
            background: linear-gradient(90deg, #0072ff, #00c6ff);
        }

        .btn-custom-gradient:active {
            transform: translateY(0);
            box-shadow: 0 3px 10px rgba(0, 114, 255, 0.3);
        }

        .btn-custom-gradient::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            transform: skewX(-30deg);
            transition: all 0.7s;
            z-index: -1;
        }
        .btn-custom-gradient:hover::before {
            left: 100%;
        }

        .alert-danger {
            background-color: rgba(255, 107, 107, 0.2);
            border: 1px solid var(--error-color);
            color: var(--error-color);
            border-radius: 8px;
            padding: 10px 15px;
            margin-bottom: 25px;
            font-size: 0.9em;
            text-align: center;
            box-shadow: 0 0 10px rgba(255, 107, 107, 0.3);
        }

        .bottom-links {
            text-align: center;
            margin-top: 25px;
            font-size: 0.9em;
        }
        .bottom-links a {
            color: var(--link-color);
            transition: color 0.3s ease;
            font-weight: 500;
        }
        .bottom-links a:hover {
            color: #fff;
            text-decoration: none;
        }
        .bottom-links span {
            color: var(--text-color);
        }
        .bottom-links div:first-child {
            margin-bottom: 8px;
        }

    </style>
</head>
<body>

    <svg width="0" height="0" style="position:absolute;">
        <defs>
            <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" style="stop-color:#00c6ff;stop-opacity:1" />
                <stop offset="100%" style="stop-color:#0072ff;stop-opacity:1" />
            </linearGradient>
        </defs>
    </svg>

    <div class="particles"></div>

    <div class="otp-card">
        <div class="logo-container">
            <div class="logo">
                <svg viewBox="0 0 24 24">
                    <path d="M12 2L2 22h20L12 2zM12 6.1L18.4 19H5.6L12 6.1zM11 10h2v5h-2V10zm0 6h2v2h-2v-2z"></path>
                </svg>
            </div>
            <div class="logo-text">Horizon Connect</div>
        </div>

        <h3 class="text-center mb-4">Verify OTP</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <p class="text-center text-white-50 mb-4">An OTP has been sent to **<?= htmlspecialchars($email_for_reset) ?>**. Please enter it below.</p>

        <form method="POST">
            <div class="mb-3 input-icon-container">
                <i class="fas fa-key input-icon"></i>
                <input type="text" name="otp" class="form-control with-icon" id="otp" placeholder="Enter OTP (6 digits)" required pattern="\d{6}" title="Please enter a 6-digit OTP">
                <label for="otp" class="form-label-floating with-icon-label">OTP</label>
            </div>
            
            <button type="submit" class="btn btn-custom-gradient mb-3">Verify OTP</button>
        </form>

        <div class="bottom-links">
            <div>
                <a href="forgot_password.php">Request New OTP</a>
            </div>
            <div>
                <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const particlesContainer = document.querySelector('.particles');
        const numParticles = 30;

        for (let i = 0; i < numParticles; i++) {
            const particle = document.createElement('div');
            particle.classList.add('particle');
            const size = Math.random() * 8 + 3 + 'px';
            particle.style.width = size;
            particle.style.height = size;
            particle.style.left = Math.random() * 100 + 'vw';
            particle.style.top = Math.random() * 100 + 'vh';
            particle.style.animationDelay = Math.random() * -20 + 's';
            particle.style.animationDuration = Math.random() * 10 + 15 + 's';
            particle.style.setProperty('--x', (Math.random() - 0.5) * 100 + 'px');
            particle.style.setProperty('--y', (Math.random() - 0.5) * 100 + 'px');
            particlesContainer.appendChild(particle);
        }
    </script>
</body>
</html>