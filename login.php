<?php
require_once 'config.php';
session_start();
include 'database.php';

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limiting check
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_attempt_time'] = time();
    }
    
    if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
        $time_diff = time() - $_SESSION['last_attempt_time'];
        if ($time_diff < 900) { // 15 minutes lockout
            $remaining = 900 - $time_diff;
            $error_msg = "Too many failed attempts. Please try again in " . ceil($remaining/60) . " minutes.";
        } else {
            $_SESSION['login_attempts'] = 0;
        }
    }
    
    if (empty($error_msg)) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        // 1. Check in USERS table
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Reset login attempts
                $_SESSION['login_attempts'] = 0;
                
                // Regenerate session ID
                session_regenerate_id(true);
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                $_SESSION['last_activity'] = time();
                
                $current_role = strtolower($user['role']); 
                $_SESSION['role'] = $current_role;

                if ($current_role == 'admin') {
                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    header("Location: main.php");
                    exit();
                }
            } else {
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
                $error_msg = "Invalid password! Please try again.";
            }
        } else {
            // 2. Check in PROVIDERS table
            $stmt = $conn->prepare("SELECT * FROM providers WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $p_result = $stmt->get_result();

            if ($p_result && $p_result->num_rows > 0) {
                $provider = $p_result->fetch_assoc();
                
                if (password_verify($password, $provider['password'])) {
                    
                    if (isset($provider['is_approved']) && $provider['is_approved'] == 0) {
                        $error_msg = "Your account is pending admin approval!";
                    } else {
                        // Reset login attempts
                        $_SESSION['login_attempts'] = 0;
                        
                        // Regenerate session ID
                        session_regenerate_id(true);
                        
                        $_SESSION['provider_id'] = $provider['id'];
                        $_SESSION['user_name'] = $provider['name'];
                        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                        $_SESSION['last_activity'] = time();
                        
                        header("Location: provider_dashboard.php");
                        exit();
                    }
                    
                } else {
                    $_SESSION['login_attempts']++;
                    $_SESSION['last_attempt_time'] = time();
                    $error_msg = "Invalid provider password!";
                }
            } else {
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
                $error_msg = "Email not found in our system!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Service Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #38bdf8;
            --bg-gradient: linear-gradient(-45deg, #0f172a, #1e293b, #0b1120, #1d2671);
        }

        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-gradient);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .login-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 40px;
            border-radius: 24px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            transform: translateY(0);
            transition: all 0.3s ease;
        }

        .login-card:hover {
            transform: translateY(-5px);
            border-color: rgba(56, 189, 248, 0.4);
        }

        .login-header h3 {
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 10px;
        }

        .form-control {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 12px 16px;
            color: white;
            transition: 0.3s;
        }

        .form-control:focus {
            background: rgba(15, 23, 42, 0.8);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.1);
            color: white;
        }

        .btn-login {
            background: var(--primary);
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-weight: 700;
            color: #0f172a;
            transition: 0.3s;
            margin-top: 10px;
        }

        .btn-login:hover {
            background: #7dd3fc;
            transform: scale(1.02);
        }

        .error-banner {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            padding: 12px;
            border-radius: 10px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            text-align: center;
        }

        .footer-links {
            text-align: center;
            margin-top: 25px;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .footer-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .forgot-link {
            display: block;
            text-align: right;
            font-size: 0.8rem;
            margin-top: -10px;
            margin-bottom: 20px;
            color: #94a3b8;
            text-decoration: none;
            transition: 0.3s;
        }
        .forgot-link:hover {
            color: var(--primary);
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header text-center">
            <h3>Welcome Back</h3>
            <p class="text-secondary small mb-4">Login to access your dashboard</p>
        </div>

        <?php if($error_msg): ?>
            <div class="error-banner">
                <i class="bi bi-exclamation-circle me-2"></i> <?php echo escape($error_msg); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="name@company.com" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            
            <a href="forgot_password.php" class="forgot-link">Forgot Password?</a>

            <button type="submit" class="btn btn-login w-100">Sign In</button>
        </form>

        <div class="footer-links">
            Don't have an account? <a href="register.php">Create one</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>