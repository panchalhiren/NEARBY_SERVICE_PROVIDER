<?php
session_start();
include 'database.php';

// Check if provider is logged in
if (!isset($_SESSION['provider_id'])) {
    header("Location: login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

// Create services table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    provider_id INT,
    title VARCHAR(255),
    description TEXT,
    price DECIMAL(10,2),
    area VARCHAR(255),
    photos TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Handle new service submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_service'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $area = $_POST['area'];

    // Handle multiple photo uploads
    $photo_paths = [];
    if(isset($_FILES['photos'])){
        $target_dir = "uploads/service_photos/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        foreach($_FILES['photos']['tmp_name'] as $key => $tmp_name){
            $file_name = time().'_'.$key.'_'.basename($_FILES['photos']['name'][$key]);
            move_uploaded_file($tmp_name, $target_dir.$file_name);
            $photo_paths[] = $target_dir.$file_name;
        }
    }
    $photos = implode(',', $photo_paths);

    $stmt = $conn->prepare("INSERT INTO services (provider_id, title, description, price, area, photos) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issdss", $provider_id, $title, $description, $price, $area, $photos);
    $stmt->execute();

    header("Location: provider_services.php?added=1");
    exit();
}

// Fetch provider's services
$stmt = $conn->prepare("SELECT * FROM services WHERE provider_id = ?");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$services_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Services - Provider Panel</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { 
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); 
    color: white; 
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
    min-height: 100vh;
    position: relative;
}
.orb { position: fixed; border-radius: 50%; filter: blur(80px); opacity: 0.2; animation: float 20s infinite; z-index: 0; }
.orb1 { width: 400px; height: 400px; background: #38bdf8; top: -100px; right: -100px; }
.orb2 { width: 350px; height: 350px; background: #a855f7; bottom: -100px; left: -100px; animation-delay: 7s; }
@keyframes float { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(30px, -30px); } }

.content-wrapper { position: relative; z-index: 10; max-width: 1000px; margin: 0 auto; padding: 30px 20px 80px; }
.page-header { text-align: center; margin-bottom: 40px; }
.page-header h2 { font-size: 32px; font-weight: 700; margin-bottom: 10px; }
.page-header p { color: #94a3b8; font-size: 15px; }

.card { 
    background: rgba(255, 255, 255, 0.05); 
    backdrop-filter: blur(20px); 
    border-radius: 25px; 
    padding: 30px; 
    border: 1px solid rgba(255, 255, 255, 0.1);
    margin-bottom: 30px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}
.card h3 { font-size: 22px; font-weight: 700; margin-bottom: 25px; color: #38bdf8; }

.alert-success { 
    background: rgba(16, 185, 129, 0.2); 
    color: #10b981; 
    border: 1px solid rgba(16, 185, 129, 0.3); 
    border-radius: 15px; 
    padding: 15px 20px;
    margin-bottom: 20px;
}

.form-label { color: #94a3b8; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px; }
.form-control, .form-select { 
    background: rgba(255, 255, 255, 0.05); 
    border: 1px solid rgba(255, 255, 255, 0.1); 
    color: white; 
    border-radius: 12px; 
    padding: 12px;
    transition: all 0.3s;
}
.form-control:focus, .form-select:focus { 
    background: rgba(255, 255, 255, 0.08); 
    border-color: #38bdf8; 
    color: white; 
    box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.1);
}
.form-control::placeholder { color: #64748b; }
textarea.form-control { resize: none; min-height: 100px; }

.btn-primary { 
    background: linear-gradient(135deg, #38bdf8, #3b82f6); 
    border: none; 
    border-radius: 12px; 
    padding: 14px 30px; 
    color: white; 
    font-weight: 600; 
    transition: all 0.3s;
    box-shadow: 0 10px 30px rgba(56, 189, 248, 0.3);
}
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 15px 40px rgba(56, 189, 248, 0.4); }

.service-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
.service-card { 
    background: rgba(255, 255, 255, 0.03); 
    border: 1px solid rgba(255, 255, 255, 0.1); 
    border-radius: 20px; 
    padding: 20px;
    transition: all 0.3s;
}
.service-card:hover { background: rgba(255, 255, 255, 0.05); border-color: rgba(56, 189, 248, 0.3); }
.service-title { font-size: 18px; font-weight: 700; margin-bottom: 10px; color: white; }
.service-desc { font-size: 14px; color: #94a3b8; margin-bottom: 15px; line-height: 1.5; }
.service-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.service-price { font-size: 20px; font-weight: 700; color: #10b981; }
.service-area { font-size: 13px; color: #64748b; }
.service-photos { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 15px; }
.service-photos img { width: 60px; height: 60px; object-fit: cover; border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.1); }
.service-actions { display: flex; gap: 10px; }
.btn-sm { padding: 8px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; }
.btn-secondary { background: rgba(100, 116, 139, 0.3); border: 1px solid rgba(100, 116, 139, 0.5); color: #94a3b8; }
.btn-danger { background: rgba(239, 68, 68, 0.2); border: 1px solid rgba(239, 68, 68, 0.3); color: #ef4444; }

.empty-state { text-align: center; padding: 60px 20px; color: #64748b; }
.empty-state i { font-size: 48px; margin-bottom: 15px; }
</style>
</head>
<body>
<div class="orb orb1"></div>
<div class="orb orb2"></div>

<div class="content-wrapper">
    <div class="page-header">
        <h2><i class="bi bi-grid-3x3-gap me-2"></i>My Services</h2>
        <p>Manage your service offerings and showcase your work</p>
    </div>

    <div class="card">
        <h3><i class="bi bi-plus-circle me-2"></i>Add New Service</h3>
        <?php if(isset($_GET['added'])): ?>
            <div class="alert-success"><i class="bi bi-check-circle me-2"></i>Service added successfully!</div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="add_service">
            <div class="mb-3">
                <label class="form-label">Service Title</label>
                <input type="text" name="title" class="form-control" placeholder="e.g., AC Repair & Maintenance" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" placeholder="Describe your service in detail..." required></textarea>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Price (₹)</label>
                    <input type="number" step="0.01" name="price" class="form-control" placeholder="499" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Service Area</label>
                    <input type="text" name="area" class="form-control" placeholder="e.g., Mumbai, Thane" required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Service Photos (Multiple)</label>
                <input type="file" name="photos[]" class="form-control" multiple accept="image/*">
            </div>
            <button type="submit" class="btn-primary"><i class="bi bi-plus-lg me-2"></i>Add Service</button>
        </form>
    </div>

    <div class="card">
        <h3><i class="bi bi-list-ul me-2"></i>Your Services</h3>
        <?php if($services_result->num_rows > 0): ?>
            <div class="service-grid">
                <?php while($service = $services_result->fetch_assoc()): ?>
                    <div class="service-card">
                        <div class="service-title"><?= htmlspecialchars($service['title']); ?></div>
                        <div class="service-desc"><?= htmlspecialchars(substr($service['description'], 0, 100)); ?>...</div>
                        <div class="service-info">
                            <div class="service-price">₹<?= $service['price']; ?></div>
                            <div class="service-area"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($service['area']); ?></div>
                        </div>
                        <?php if($service['photos']): ?>
                            <div class="service-photos">
                                <?php 
                                $photos_arr = explode(',', $service['photos']);
                                foreach(array_slice($photos_arr, 0, 3) as $photo){
                                    echo '<img src="'.htmlspecialchars($photo).'" alt="Service photo">';
                                }
                                ?>
                            </div>
                        <?php endif; ?>
                        <div class="service-actions">
                            <button class="btn-sm btn-secondary" disabled><i class="bi bi-pencil me-1"></i>Edit</button>
                            <button class="btn-sm btn-danger" disabled><i class="bi bi-trash me-1"></i>Delete</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <p>No services added yet. Add your first service above!</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
