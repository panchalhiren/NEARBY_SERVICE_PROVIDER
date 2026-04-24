<?php
ob_start();
require_once 'config.php';
session_start();
include 'database.php';

// 1. Auth Check: User logged in hai ya nahi
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id']; 
$update_msg = '';

// 2. Profile Update Logic
if(isset($_POST['update_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $location = trim($_POST['location']);
    
    // Validate inputs
    if(empty($name) || empty($email)) {
        $update_msg = "❌ Name and email are required!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $update_msg = "❌ Invalid email format!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, location=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $email, $phone, $location, $user_id);
        if($stmt->execute()) {
            // Refresh Session Name
            $_SESSION['user_name'] = $name; 
            $update_msg = "✅ Profile updated successfully!";
        } else {
            $update_msg = "❌ Update failed. Please try again.";
        }
    }
}

// 3. Fetch Fresh User Data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Agar user nahi milta toh session clear karo
if(!$user) {
    session_destroy();
    header("Location: login.php?error=invalid_session");
    exit();
}

// Update session name with fresh data from database
$_SESSION['user_name'] = $user['name'];

// 4. Fetch Stats for User
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$count_query = $stmt->get_result();
$count_data = $count_query->fetch_assoc();
$total_bookings = $count_data['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard | Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/theme.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #0f172a, #1e3a8a, #312e81, #1e1b4b);
            background-size: 400% 400%;
            animation: gradientMove 15s ease infinite;
            min-height: 100vh; color: white; margin: 0;
        }
        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .sidebar {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            min-height: 100vh; padding: 30px 15px;
        }
        @media (max-width: 768px) {
            .sidebar { min-height: auto; border-right: none; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        }
        .sidebar a {
            color: rgba(255,255,255,0.7); padding: 12px 20px;
            text-decoration: none; display: block; border-radius: 12px; margin-bottom: 10px; transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active { background: #38bdf8; color: #0f172a; }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px);
            border-radius: 25px; border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 30px; margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.2);
            border-radius: 20px; padding: 20px; text-align: center;
        }
        .btn-edit-glass {
            background: rgba(56, 189, 248, 0.2); color: #38bdf8;
            border: 1px solid #38bdf8; border-radius: 8px; padding: 5px 15px; font-size: 13px;
        }
        .form-control { background: #fff !important; color: #000 !important; border-radius: 10px; margin-bottom: 10px; }
    </style>
</head>
<body data-role="user">

<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar">
            <h4 class="text-center fw-bold mb-4" style="color:#38bdf8">FINDER</h4>
            
            <a href="user_dashboard.php" class="active"><i class="bi bi-person me-2"></i> User Info</a>
            <a href="my_bookings.php"><i class="bi bi-calendar-check me-2"></i> My Bookings</a>
            <a href="my_favorites.php"><i class="bi bi-heart me-2"></i> Favorites</a>
            <a href="search.php"><i class="bi bi-search me-2"></i> Find Services</a>
            <a href="logout.php" class="btn btn-danger w-100 mt-4 text-white" style="border-radius:12px;">Logout</a>
        </div>

        <div class="col-md-10 p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Welcome, <?= escape($user['name'] ?? 'User') ?>! 👋</h2>
                <div class="d-flex align-items-center gap-2">
                    <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">☀️</button>
                    <?php include 'notification_bell.php'; ?>
                </div>
            </div>

            <?php if(isset($_GET['review']) && $_GET['review'] == 'success'): ?>
                <div class="alert alert-success border-0 shadow-sm" style="border-radius:15px; background: rgba(16, 185, 129, 0.2); color: #10b981;">
                    <i class="bi bi-check-circle me-2"></i><strong>Thank you!</strong> Your review has been submitted successfully.
                </div>
            <?php endif; ?>

            <?php if($update_msg): ?>
                <div class="alert alert-info border-0 shadow-sm" style="border-radius:15px; background: rgba(56, 189, 248, 0.2); color: #fff;">
                    <?= $update_msg ?>
                </div>
            <?php endif; ?>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <h3 class="fw-bold text-info mb-0"><?= $total_bookings ?></h3>
                        <small class="text-secondary text-uppercase">Total Bookings</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <h3 class="fw-bold text-warning mb-0">Active</h3>
                        <small class="text-secondary text-uppercase">Account Status</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <h3 class="fw-bold text-success mb-0"><i class="bi bi-shield-check"></i></h3>
                        <small class="text-secondary text-uppercase">Verified User</small>
                    </div>
                </div>
            </div>

            <section class="glass-card">
                <div class="d-flex justify-content-between mb-4">
                    <h5 class="fw-bold m-0"><i class="bi bi-info-circle me-2 text-info"></i>Personal Details</h5>
                    <button class="btn-edit-glass" data-bs-toggle="modal" data-bs-target="#editUserModal">Edit Profile</button>
                </div>
                <div class="row g-4">
                    <div class="col-6 col-md-4">
                        <small class="text-secondary d-block">Full Name</small>
                        <h6 class="fw-bold"><?= escape($user['name']) ?></h6>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-secondary d-block">Email Address</small>
                        <h6 class="text-truncate fw-bold"><?= escape($user['email']) ?></h6>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-secondary d-block">Phone Number</small>
                        <h6 class="fw-bold"><?= escape($user['phone'] ?? 'Not Provided') ?></h6>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-secondary d-block">Primary Location</small>
                        <h6 class="fw-bold"><?= escape($user['location'] ?? 'Not Set') ?></h6>
                    </div>
                    <div class="col-6 col-md-4">
                        <small class="text-secondary d-block">Member Since</small>
                        <h6 class="fw-bold"><?= isset($user['created_at']) ? date('M Y', strtotime($user['created_at'])) : 'N/A' ?></h6>
                    </div>
                </div>
            </section>

            <div class="glass-card text-center py-4" style="background: rgba(56, 189, 248, 0.05);">
                <h5 class="fw-bold mb-2">Need a Service?</h5>
                <p class="text-secondary small">Dhoondho best providers apne area mein.</p>
                <a href="search.php" class="btn btn-info rounded-pill px-4 text-white shadow-sm">Explore Services</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark border-secondary">
      <form method="POST">
        <div class="modal-body p-4">
            <h5 class="text-white mb-4">Update Profile</h5>
            <input type="text" name="name" class="form-control" value="<?= escape($user['name']) ?>" placeholder="Full Name" required>
            <input type="email" name="email" class="form-control" value="<?= escape($user['email']) ?>" placeholder="Email" required>
            <input type="tel" name="phone" class="form-control" value="<?= escape($user['phone']) ?>" placeholder="Phone">
            <input type="text" name="location" class="form-control" value="<?= escape($user['location']) ?>" placeholder="Location">
            <button type="submit" name="update_user" class="btn btn-info w-100 mt-3 text-white fw-bold">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>