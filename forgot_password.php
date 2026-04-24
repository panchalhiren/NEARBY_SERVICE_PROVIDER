<?php
session_start();
include 'database.php';
include 'email_helper_google_api.php'; // Using Google Cloud API

$message = '';
$alert_class = '';
$step = 1; // Step 1: Enter Email, Step 2: Enter OTP

// Clear any old session data
if (!isset($_POST['send_otp']) && !isset($_POST['verify_otp']) && !isset($_POST['resend_otp'])) {
    unset($_SESSION['reset_email']);
    unset($_SESSION['reset_user_type']);
    unset($_SESSION['test_otp']);
    $step = 1;
}

if (isset($_POST['send_otp'])) {
    $email = trim($_POST['email']);
    
    // Check in users table
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_type = 'user';
    
    if ($result->num_rows === 0) {
        // Check in providers table
        $stmt = $conn->prepare("SELECT id, name FROM providers WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_type = 'provider';
    }

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Generate OTP
        $otp = generateOTP();
        
        // Save OTP to database
        if (saveOTP($conn, $email, $otp, $user_type)) {
            // Send OTP via email
            if (sendOTPEmail($email, $otp, $user['name'])) {
                $_SESSION['reset_email'] = $email;
                $_SESSION['reset_user_type'] = $user_type;
                $step = 2;
                $message = "✅ OTP sent to your email! Check your inbox.";
                $alert_class = "alert-success";
            } else {
                $message = "❌ Failed to send email. Please try again.";
                $alert_class = "alert-danger";
            }
        } else {
            $message = "❌ System error. Please try again.";
            $alert_class = "alert-danger";
        }
    } else {
        $message = "❌ No account found with that email.";
        $alert_class = "alert-danger";
    }
}

if (isset($_POST['verify_otp'])) {
    $email = $_SESSION['reset_email'] ?? '';
    $user_type = $_SESSION['reset_user_type'] ?? 'user';
    $otp = trim($_POST['otp']);
    
    if (verifyOTP($conn, $email, $otp, $user_type)) {
        // OTP verified, redirect to reset password page
        $_SESSION['otp_verified'] = true;
        header("Location: reset_password.php");
        exit();
    } else {
        $step = 2;
        $message = "❌ Invalid or expired OTP. Please try again.";
        $alert_class = "alert-danger";
    }
}

if (isset($_POST['resend_otp'])) {
    $email = $_SESSION['reset_email'] ?? '';
    $user_type = $_SESSION['reset_user_type'] ?? 'user';
    
    if (!empty($email)) {
        // Get user name
        $table = ($user_type == 'user') ? 'users' : 'providers';
        $stmt = $conn->prepare("SELECT name FROM $table WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        $otp = generateOTP();
        saveOTP($conn, $email, $otp, $user_type);
        sendOTPEmail($email, $otp, $user['name']);
        
        $step = 2;
        $message = "✅ New OTP sent to your email!";
        $alert_class = "alert-success";
    }
}

// Check if already on step 2
if (isset($_SESSION['reset_email']) && !isset($_POST['send_otp']) && (isset($_POST['verify_otp']) || isset($_POST['resend_otp']))) {
    $step = 2;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Recover Account | Finder</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* 🌈 ANIMATED MESH GRADIENT BG 🌈 */
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #0f172a, #1e3a8a, #312e81, #1e1b4b);
            background-size: 400% 400%;
            animation: gradientMove 15s ease infinite;
            overflow: hidden;
        }

        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* ✨ GLASSMORPHISM BOX ✨ */
        .reset-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 45px 35px;
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
            width: 90%;
            max-width: 420px;
            text-align: center;
            animation: boxFadeIn 0.8s ease-out;
        }

        @keyframes boxFadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h3 {
            color: #fff;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: -1px;
        }

        p.instruction {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
            margin-bottom: 30px;
        }

        /* 🔥 FIXED INPUT - VISIBLE TEXT 🔥 */
        .form-control {
            background: #ffffff !important; /* Solid White */
            color: #000000 !important;    /* Solid Black Text */
            border: none;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .form-control::placeholder {
            color: #6c757d !important;
        }

        /* 🚀 RESET BUTTON 🚀 */
        .btn-reset {
            background: #38bdf8;
            color: #0f172a;
            padding: 14px;
            border-radius: 15px;
            font-weight: 700;
            border: none;
            transition: 0.3s;
            box-shadow: 0 10px 20px rgba(56, 189, 248, 0.2);
        }

        .btn-reset:hover {
            background: #fff;
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(255, 255, 255, 0.1);
        }

        .alert {
            border-radius: 15px;
            font-size: 14px;
            border: none;
            background: rgba(220, 53, 69, 0.2);
            color: #ff8e97;
        }

        .back-link {
            margin-top: 20px;
            display: block;
            text-decoration: none;
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
            transition: 0.3s;
        }

        .back-link:hover {
            color: #38bdf8;
        }
    </style>
</head>
<body>

    <div class="reset-box">
        <?php if ($step == 1): ?>
        <!-- STEP 1: Enter Email -->
        <div class="icon-circle mb-3">
            <i class="bi bi-envelope-fill" style="font-size: 40px; color: #38bdf8;"></i>
        </div>
        <h3 class="fw-bold">Forgot Password?</h3>
        <p class="instruction">Enter your registered email to receive OTP</p>
        
        <?php if ($message): ?>
            <div class="alert <?= $alert_class ?>"><?= escape($message) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="email" name="email" class="form-control shadow-sm" placeholder="Enter your email" required>
            <button type="submit" name="send_otp" class="btn btn-reset w-100">Send OTP</button>
        </form>
        
        <?php else: ?>
        <!-- STEP 2: Enter OTP -->
        <div class="icon-circle mb-3">
            <i class="bi bi-shield-lock-fill" style="font-size: 40px; color: #38bdf8;"></i>
        </div>
        <h3 class="fw-bold">Enter OTP</h3>
        <p class="instruction">We sent a 6-digit code to<br><strong><?= htmlspecialchars($_SESSION['reset_email'] ?? '') ?></strong></p>
        
        <?php if (isset($_SESSION['test_otp'])): ?>
            <!-- 🧪 TESTING MODE - OTP Display -->
            <div class="alert" style="background: rgba(251, 191, 36, 0.2); border: 2px solid #fbbf24; color: #fbbf24; font-weight: bold; margin-bottom: 20px;">
                <i class="bi bi-info-circle-fill"></i> TESTING MODE<br>
                <span style="font-size: 28px; letter-spacing: 8px;"><?= $_SESSION['test_otp'] ?></span><br>
                <small>Copy this OTP and paste below</small>
            </div>
            <?php unset($_SESSION['test_otp']); ?>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="alert <?= $alert_class ?>"><?= escape($message) ?></div>
        <?php endif; ?>

        <!-- ⏱ OTP TIMER -->
        <div id="timerBox" style="margin-bottom: 20px;">
            <div style="background: rgba(56,189,248,0.1); border: 1px solid rgba(56,189,248,0.3); border-radius: 12px; padding: 12px 16px; display: flex; align-items: center; justify-content: center; gap: 10px;">
                <i class="bi bi-clock" style="color: #38bdf8; font-size: 18px;"></i>
                <span style="color: #fff; font-size: 14px;">OTP expires in</span>
                <span id="countdown" style="color: #38bdf8; font-weight: 700; font-size: 20px; letter-spacing: 2px; min-width: 48px;">05:00</span>
            </div>
            <div id="expiredMsg" style="display:none; background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.4); border-radius: 12px; padding: 10px; color: #ff8e97; font-size: 13px; margin-top: 8px;">
                ⚠️ OTP expired! Please request a new one.
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="text" name="otp" id="otpInput" class="form-control shadow-sm text-center" placeholder="Enter 6-digit OTP" maxlength="6" pattern="[0-9]{6}" required style="font-size: 24px; letter-spacing: 8px; font-weight: bold;">
            <button type="submit" name="verify_otp" id="verifyBtn" class="btn btn-reset w-100">Verify OTP</button>
        </form>
        
        <form method="POST" class="mt-3">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <button type="submit" name="resend_otp" id="resendBtn" class="btn btn-link text-decoration-none" style="font-size: 14px; color: rgba(255,255,255,0.4);" disabled>
                Didn't receive? <strong>Resend OTP</strong>
            </button>
        </form>
        <?php endif; ?>

        <script>
        (function() {
            const TOTAL = 3 * 60; // 3 minutes in seconds
            let remaining = TOTAL;

            const countdownEl = document.getElementById('countdown');
            const expiredMsg  = document.getElementById('expiredMsg');
            const timerBox    = document.getElementById('timerBox');
            const resendBtn   = document.getElementById('resendBtn');
            const verifyBtn   = document.getElementById('verifyBtn');
            const otpInput    = document.getElementById('otpInput');

            function pad(n) { return n < 10 ? '0' + n : n; }

            const timer = setInterval(function() {
                remaining--;

                const mins = Math.floor(remaining / 60);
                const secs = remaining % 60;
                countdownEl.textContent = pad(mins) + ':' + pad(secs);

                // Turn red when under 1 minute
                if (remaining <= 60) {
                    countdownEl.style.color = '#ef4444';
                }

                // Timer expired
                if (remaining <= 0) {
                    clearInterval(timer);
                    countdownEl.textContent = '00:00';
                    expiredMsg.style.display  = 'block';
                    verifyBtn.disabled        = true;
                    verifyBtn.style.opacity   = '0.4';
                    otpInput.disabled         = true;
                    otpInput.style.opacity    = '0.4';
                    // Enable resend
                    resendBtn.disabled        = false;
                    resendBtn.style.color     = '#38bdf8';
                }
            }, 1000);

            // Enable resend after 30 seconds
            setTimeout(function() {
                if (remaining > 0) {
                    resendBtn.disabled    = false;
                    resendBtn.style.color = 'rgba(255,255,255,0.7)';
                }
            }, 30000);
        })();
        </script>
        
        <a href="login.php" class="back-link">← Back to Login</a>
    </div>

</body>
</html>