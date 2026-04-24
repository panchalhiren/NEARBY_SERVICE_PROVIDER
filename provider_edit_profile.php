<?php
require_once 'config.php';
session_start();
include 'database.php';

// Check login
if(!isset($_SESSION['provider_id'])){
    header("Location: login.php");
    exit(0);
}

$provider_id = (int)$_SESSION['provider_id'];
$success_msg = '';
$error_msg = '';

// Fetch provider data using prepared statement
$stmt = $conn->prepare("SELECT * FROM providers WHERE id = ?");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if(isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $service_name = trim($_POST['service_name']);
    $service_category = trim($_POST['service_category']);
    $price = trim($_POST['price']); 
    $phone = trim($_POST['phone']);
    $location = trim($_POST['location']);
    $upi_id = trim($_POST['upi_id']);
    $description = trim($_POST['description']);

    // Validation
    if(strlen($name) < 3) {
        $error_msg = "Name must be at least 3 characters long!";
    } elseif(!is_numeric($price) || $price < 0) {
        $error_msg = "Please enter a valid price!";
    } elseif(strlen($phone) != 10 || !is_numeric($phone)) {
        $error_msg = "Please enter a valid 10-digit phone number!";
    } elseif(empty($upi_id)) {
        $error_msg = "UPI ID is required!";
    } else {
        // Update using prepared statement
        $stmt = $conn->prepare("UPDATE providers SET 
                  name = ?, 
                  business_name = ?,
                  service_category = ?,
                  service_price = ?, 
                  phone = ?,
                  location = ?,
                  upi_id = ?, 
                  description = ? 
                  WHERE id = ?");
        $stmt->bind_param("ssssssssi", $name, $service_name, $service_category, $price, $phone, $location, $upi_id, $description, $provider_id);

        if($stmt->execute()) {
            $success_msg = "Profile updated successfully!";
            // Refresh data
            $stmt = $conn->prepare("SELECT * FROM providers WHERE id = ?");
            $stmt->bind_param("i", $provider_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = $result->fetch_assoc();
        } else {
            error_log("Profile update error: " . $stmt->error);
            $error_msg = "Error updating profile. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile | Provider Dashboard</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root { 
            --navy-dark: #0f172a; 
            --navy-deep: #0b1120; 
            --navy-light: #1e293b;
            --accent: #38bdf8;
            --accent-hover: #0ea5e9;
        }
        
        body { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            color: white; 
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            padding: 20px;
        }
        
        .animated-bg {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -1;
            overflow: hidden;
        }

        .glow-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.2;
            animation: float 20s infinite ease-in-out;
        }

        .orb-1 { width: 300px; height: 300px; background: #38bdf8; top: -100px; right: -100px; }
        .orb-2 { width: 250px; height: 250px; background: #818cf8; bottom: -50px; left: -50px; animation-delay: 5s; }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(50px, -50px); }
        }
        
        .edit-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .edit-card { 
            background: rgba(30, 41, 59, 0.6); 
            backdrop-filter: blur(20px);
            border-radius: 30px; 
            padding: 40px; 
            border: 1px solid rgba(255,255,255,0.1); 
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
            margin-top: 20px;
        }
        
        .header-section {
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .form-label { 
            color: #94a3b8; 
            font-size: 0.85rem; 
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select { 
            background: rgba(15, 23, 42, 0.8); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            color: white; 
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus { 
            background: rgba(15, 23, 42, 0.95); 
            color: white; 
            border-color: var(--accent); 
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.1);
        }
        
        .form-control::placeholder {
            color: #64748b;
        }
        
        .input-group-text {
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: var(--accent);
            border-radius: 12px 0 0 12px;
        }
        
        .btn-save { 
            background: linear-gradient(135deg, var(--accent), #0ea5e9);
            border: none; 
            color: #000; 
            font-weight: 700;
            padding: 14px 40px;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(56, 189, 248, 0.3);
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(56, 189, 248, 0.4);
            color: #000;
        }
        
        .btn-cancel {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 14px 30px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .alert-custom {
            border-radius: 15px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 25px;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border-left: 4px solid #10b981;
        }
        
        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border-left: 4px solid #ef4444;
        }
        
        .section-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            margin: 30px 0;
        }
        
        .info-badge {
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            color: var(--accent);
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .edit-card { padding: 25px 20px; }
            body { padding: 10px; }
        }
    </style>
</head>
<body>

<!-- Animated Background -->
<div class="animated-bg">
    <div class="glow-orb orb-1"></div>
    <div class="glow-orb orb-2"></div>
</div>

<div class="edit-container">
    <!-- Header Section -->
    <div class="header-section">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <a href="provider_dashboard.php" class="text-white me-3 fs-4" style="text-decoration: none;">
                    <i class="bi bi-arrow-left-circle-fill"></i>
                </a>
                <div>
                    <h3 class="fw-bold text-white m-0">Edit Your Profile</h3>
                    <p class="text-secondary small mb-0">Update your service details and information</p>
                </div>
            </div>
            <a href="provider_profile_preview.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
                <i class="bi bi-eye me-2"></i>Preview
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if($success_msg): ?>
        <div class="alert alert-success alert-custom">
            <i class="bi bi-check-circle-fill me-2"></i><?= $success_msg ?>
        </div>
    <?php endif; ?>
    
    <?php if($error_msg): ?>
        <div class="alert alert-danger alert-custom">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error_msg ?>
        </div>
    <?php endif; ?>

    <!-- Edit Form -->
    <div class="edit-card">
        <form method="POST">
            <!-- Personal Information -->
            <div class="mb-4">
                <span class="info-badge">
                    <i class="bi bi-person-circle me-2"></i>Personal Information
                </span>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="Enter your full name" value="<?= escape($data['name'] ?? '') ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Phone Number *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                        <input type="tel" name="phone" class="form-control" placeholder="10-digit number" value="<?= escape($data['phone'] ?? '') ?>" maxlength="10" required>
                    </div>
                </div>
            </div>

            <div class="section-divider"></div>

            <!-- Business Information -->
            <div class="mb-4">
                <span class="info-badge">
                    <i class="bi bi-briefcase me-2"></i>Business Information
                </span>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Business/Service Name *</label>
                    <input type="text" name="service_name" class="form-control" placeholder="e.g., ABC Plumbing Services" value="<?= escape($data['business_name'] ?? '') ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Service Category *</label>
                    <select name="service_category" class="form-select" required>
                        <option value="">Select Category</option>
                        <option value="Plumber" <?= ($data['service_category'] ?? '') == 'Plumber' ? 'selected' : '' ?>>Plumber</option>
                        <option value="Electrician" <?= ($data['service_category'] ?? '') == 'Electrician' ? 'selected' : '' ?>>Electrician</option>
                        <option value="Carpenter" <?= ($data['service_category'] ?? '') == 'Carpenter' ? 'selected' : '' ?>>Carpenter</option>
                        <option value="Painter" <?= ($data['service_category'] ?? '') == 'Painter' ? 'selected' : '' ?>>Painter</option>
                        <option value="AC Repair" <?= ($data['service_category'] ?? '') == 'AC Repair' ? 'selected' : '' ?>>AC Repair</option>
                        <option value="Cleaning" <?= ($data['service_category'] ?? '') == 'Cleaning' ? 'selected' : '' ?>>Cleaning</option>
                        <option value="Salon" <?= ($data['service_category'] ?? '') == 'Salon' ? 'selected' : '' ?>>Salon</option>
                        <option value="Other" <?= ($data['service_category'] ?? '') == 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Service Location/Area *</label>
                <input type="text" name="location" class="form-control" placeholder="e.g., Thane West, Mumbai" value="<?= escape($data['location'] ?? '') ?>" required>
            </div>

            <div class="section-divider"></div>

            <!-- Pricing & Payment -->
            <div class="mb-4">
                <span class="info-badge">
                    <i class="bi bi-currency-rupee me-2"></i>Pricing & Payment
                </span>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Base Price (₹) *</label>
                    <div class="input-group">
                        <span class="input-group-text">₹</span>
                        <input type="number" name="price" class="form-control" placeholder="499" value="<?= escape($data['service_price'] ?? '') ?>" min="0" required>
                    </div>
                    <small class="text-secondary">Starting price for your service</small>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">UPI ID *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-wallet2"></i></span>
                        <input type="text" name="upi_id" class="form-control" placeholder="yourname@upi" value="<?= escape($data['upi_id'] ?? '') ?>" required>
                    </div>
                    <small class="text-secondary">For receiving payments via QR code</small>
                </div>
            </div>

            <div class="section-divider"></div>

            <!-- Service Description -->
            <div class="mb-4">
                <span class="info-badge">
                    <i class="bi bi-card-text me-2"></i>Service Description
                </span>
            </div>
            
            <div class="mb-4">
                <label class="form-label">About Your Service</label>
                <textarea name="description" class="form-control" rows="5" placeholder="Describe your services, experience, and what makes you unique..."><?= escape($data['description'] ?? '') ?></textarea>
                <small class="text-secondary">This will be shown to customers on your profile</small>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex gap-3 justify-content-end mt-4">
                <a href="provider_dashboard.php" class="btn btn-cancel">
                    <i class="bi bi-x-circle me-2"></i>Cancel
                </a>
                <button type="submit" name="update_profile" class="btn btn-save">
                    <i class="bi bi-check-circle me-2"></i>Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Phone number validation
document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
    this.value = this.value.replace(/[^0-9]/g, '');
});

// Price validation
document.querySelector('input[name="price"]').addEventListener('input', function(e) {
    if(this.value < 0) this.value = 0;
});
</script>

</body>
</html>