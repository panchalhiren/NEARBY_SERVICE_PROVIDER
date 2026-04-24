<?php
require_once 'config.php';
session_start();
include 'database.php'; 

$message = '';
$alert_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die("Invalid request. Please try again.");
    }
    $name              = trim($_POST['name']);
    $email             = trim($_POST['email']);
    $phone             = trim($_POST['phone']);
    $password          = $_POST['password'];
    $cpassword         = $_POST['confirm_password'];
    $business_name     = trim($_POST['business_name']);
    $service_category  = $_POST['service_category'];
    $location          = trim($_POST['location']);

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($business_name)) {
        $message = "Please fill in all the required details to proceed.";
        $alert_class = "alert-danger";
    } elseif ($password !== $cpassword) {
        $message = "Confirm password does not match. Please try again.";
        $alert_class = "alert-danger";
    } else {
        // Checking for existing email
        $check = $conn->prepare("SELECT id FROM providers WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $message = "This email is already registered as a service provider.";
            $alert_class = "alert-danger";
        } else {
            // Password hashing
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Database Insertion
            $stmt = $conn->prepare("INSERT INTO providers (name, email, phone, password, business_name, service_category, location) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $name, $email, $phone, $hashedPassword, $business_name, $service_category, $location);

            if ($stmt->execute()) {
                session_unset(); 
                session_destroy();
                header("Location: login.php?success=provider_registered");
                exit();
            } else {
                $message = "An error occurred during registration. Please try again later.";
                $alert_class = "alert-danger";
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
    <title>Service Provider Registration | Nearby Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-blue: #2563eb;
            --brand-yellow: #facc15;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 80px 20px;
            position: relative;
        }

        .brand-nav {
            position: absolute;
            top: 0;
            width: 100%;
            background: rgba(15, 23, 42, 0.9);
            padding: 15px;
            text-align: center;
            color: white;
            font-weight: 700;
            border-bottom: 2px solid var(--brand-blue);
            z-index: 10;
        }
        .brand-nav span { color: var(--brand-yellow); }

        .auth-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 28px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.4);
        }

        h2 {
            font-weight: 800;
            text-align: center;
            color: white;
            font-size: 1.8rem;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        h2 span { color: var(--brand-yellow); }

        .subtitle {
            text-align: center;
            color: #94a3b8;
            font-size: 0.9rem;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            color: #e2e8f0;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 8px;
            display: block;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.95) !important;
            border: none;
            border-radius: 12px;
            padding: 12px 18px;
            color: #0f172a !important;
            font-weight: 500;
        }

        .btn-provider {
            background: var(--brand-blue);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 16px;
            font-weight: 700;
            width: 100%;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 15px;
            transition: 0.3s;
        }

        .btn-provider:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #94a3b8;
            font-size: 0.85rem;
        }

        .login-link a {
            color: var(--brand-yellow);
            text-decoration: none;
            font-weight: 700;
        }

        .alert {
            border-radius: 12px;
            font-size: 0.85rem;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="brand-nav">
        Nearby Services <span>Finder</span>
    </div>

    <div class="auth-card">
        <h2>PARTNER <span>REGISTRATION</span></h2>
        <p class="subtitle">Join our network and grow your professional reach</p>

        <?php if($message): ?>
            <div class="alert <?= $alert_class ?> alert-dismissible fade show">
                <?= escape($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="Enter your name" required>
            </div>

            <div class="form-group">
                <label class="form-label">Contact Number</label>
                <input type="text" name="phone" class="form-control" placeholder="Phone/Mobile number" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="official@business.com" required>
            </div>

            <div class="form-group">
                <label class="form-label">Business Name</label>
                <input type="text" name="business_name" class="form-control" placeholder="e.g., Professional Services Ltd." required>
            </div>

            <div class="form-group">
                <label class="form-label">Service Category</label>
                <select name="service_category" class="form-select" required>
                    <option value="">Choose your specialization</option>
                    <option value="Plumber">Plumber</option>
                    <option value="Electrician">Electrician</option>
                    <option value="Carpenter">Carpenter</option>
                    <option value="Cleaning">Cleaning</option>
                    <option value="Painter">Painter</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Operating Location</label>
                <input type="text" name="location" class="form-control" placeholder="City or Service Area" required>
            </div>

            <div class="form-group">
                <label class="form-label">Set Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>

            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-provider">Complete Registration</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Log In Here</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>