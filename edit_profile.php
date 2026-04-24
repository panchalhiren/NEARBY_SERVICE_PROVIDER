<?php
require_once 'config.php';
session_start();
include 'database.php';

// Auth Check
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit(0);
}

$user_id = (int)$_SESSION['user_id'];

// 1. Current data fetch using prepared statement
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$success_msg = '';
$error_msg = '';

// 2. Update Logic
if(isset($_POST['update_profile'])){
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die("Invalid request.");
    }

    $name     = trim($_POST['name']);
    $phone    = trim($_POST['phone']);
    $location = trim($_POST['location']);

    if (empty($name) || empty($phone)) {
        $error_msg = "Name and phone are required.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET name=?, phone=?, location=? WHERE id=?");
        $stmt->bind_param("sssi", $name, $phone, $location, $user_id);
        if($stmt->execute()){
            $success_msg = "Profile Updated Successfully!";
            // Refresh user data
            $stmt2 = $conn->prepare("SELECT * FROM users WHERE id = ?");
            $stmt2->bind_param("i", $user_id);
            $stmt2->execute();
            $user = $stmt2->get_result()->fetch_assoc();
        } else {
            error_log("Profile update error: " . $stmt->error);
            $error_msg = "Update failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    
    <style>
        body {
            background-color: #0b1120;
            color: white;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .edit-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        .form-control {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: white !important;
            border-radius: 15px;
            padding: 12px 15px;
            margin-bottom: 20px;
            transition: 0.3s;
        }

        .form-control:focus {
            border-color: #38bdf8 !important;
            box-shadow: 0 0 15px rgba(56, 189, 248, 0.2);
        }

        .label-tag {
            font-size: 0.75rem;
            font-weight: 700;
            color: #38bdf8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            display: block;
        }

        .btn-save {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #000;
            font-weight: 800;
            border: none;
            border-radius: 15px;
            padding: 15px;
            width: 100%;
            margin-top: 10px;
            transition: 0.3s;
        }

        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(245, 158, 11, 0.3);
            filter: brightness(1.1);
        }

        .back-btn {
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            margin-bottom: 25px;
            transition: 0.3s;
        }

        .back-btn:hover { color: white; }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <a href="user_dashboard.php" class="back-btn">
                <i class="bi bi-arrow-left me-2"></i> Back to Profile
            </a>
            
            <div class="edit-card animate__animated animate__fadeIn">
                <h3 class="fw-bold mb-4">Edit Profile</h3>

                <?php if($success_msg): ?>
                    <div class="alert alert-success rounded-3"><?= escape($success_msg) ?></div>
                <?php endif; ?>
                <?php if($error_msg): ?>
                    <div class="alert alert-danger rounded-3"><?= escape($error_msg) ?></div>
                <?php endif; ?>
                
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <label class="label-tag">Full Name</label>
                    <input type="text" name="name" class="form-control" 
                           value="<?php echo htmlspecialchars($user['name']); ?>" required>

                    <label class="label-tag">Phone Number</label>
                    <input type="text" name="phone" class="form-control" 
                           value="<?php echo htmlspecialchars($user['phone']); ?>" required>

                    <label class="label-tag">City / Location</label>
                    <input type="text" name="location" class="form-control" 
                           value="<?php echo htmlspecialchars($user['location']); ?>" 
                           placeholder="e.g. Mulund, Thane" required>

                    <button type="submit" name="update_profile" class="btn-save">
                        SAVE UPDATED DETAILS
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>