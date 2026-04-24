<?php
require_once 'config.php';
session_start();
include 'database.php';

$message = '';
$alert_class = '';

// Check if OTP was verified
if (!isset($_SESSION['otp_verified']) || !isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$user_type = $_SESSION['reset_user_type'] ?? 'user';

if (isset($_POST['update_password'])) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (strlen($password) < 6) {
        $message = "❌ Password must be at least 6 characters!";
        $alert_class = "alert-danger";
    } elseif ($password !== $confirm_password) {
        $message = "❌ Passwords do not match!";
        $alert_class = "alert-danger";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update password in correct table
        $table = ($user_type == 'user') ? 'users' : 'providers';
        $stmt = $conn->prepare("UPDATE $table SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);
        
        if ($stmt->execute()) {
            // Clear session variables
            unset($_SESSION['otp_verified']);
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_user_type']);
            
            $message = "✅ Password updated successfully! Redirecting to login...";
            $alert_class = "alert-success";
            header("refresh:2;url=login.php");
        } else {
            error_log("Password reset failed: " . $stmt->error);
            $message = "❌ Error updating password. Please try again.";
            $alert_class = "alert-danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | Finder</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            display: flex; justify-content: center; align-items: center;
            min-height: 100vh; font-family: 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #0f172a, #1e3a8a, #312e81, #1e1b4b);
            background-size: 400% 400%;
            animation: gradientMove 15s ease infinite;
            margin: 0;
        }

        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .reset-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(15px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 40px;
            width: 90%; max-width: 400px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }

        h2 { color: #fff; font-weight: 700; margin-bottom: 5px; }
        .user-email { color: rgba(255,255,255,0.8); font-size: 14px; margin-bottom: 25px; display: block; }

        /* 🔥 FIXED INPUTS 🔥 */
        .form-control {
            background: #ffffff !important; /* Pure White BG */
            color: #000000 !important;    /* Pure Black Text - Ab sab dikhega */
            border-radius: 12px;
            padding: 12px 15px;
            margin-bottom: 15px;
            border: none;
            font-weight: 500;
        }

        .form-control:focus {
            box-shadow: 0 0 10px rgba(56, 189, 248, 0.5);
            outline: none;
        }

        .btn-update {
            background: #38bdf8;
            color: #fff;
            padding: 12px;
            border-radius: 12px;
            font-weight: 700;
            border: none;
            width: 100%;
            transition: 0.3s;
            margin-top: 10px;
        }

        .btn-update:hover {
            background: #ffffff;
            color: #38bdf8;
            transform: translateY(-2px);
        }

        .alert { border-radius: 12px; font-size: 14px; }
    </style>
</head>
<body>

<div class="reset-box">
    <div class="icon-circle mb-3">
        <i class="bi bi-key-fill" style="font-size: 40px; color: #38bdf8;"></i>
    </div>
    <h2>Create New Password</h2>
    <span class="user-email">for <?= escape($email) ?></span>

    <?php if ($message): ?>
        <div class="alert <?= $alert_class ?>"><?= escape($message) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
        <input type="password" name="password" class="form-control" placeholder="New Password (min 6 characters)" required minlength="6">
        <input type="password" name="confirm_password" class="form-control" placeholder="Confirm New Password" required>
        <button type="submit" name="update_password" class="btn btn-update">Reset Password</button>
    </form>
    
    <a href="login.php" class="btn btn-link text-white text-decoration-none mt-3" style="font-size: 14px;">← Back to Login</a>
</div>

</body>
</html>