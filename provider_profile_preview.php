<?php
include 'database.php';
session_start();

// Check if provider is logged in
if(!isset($_SESSION['provider_id'])) {
    header("Location: login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

// Fetch provider details
$stmt = $conn->prepare("SELECT * FROM providers WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0) {
    die("<div style='color:white; background:#0f172a; height:100vh; display:flex; align-items:center; justify-content:center;'>Provider not found</div>");
}

$provider = $result->fetch_assoc();

// Fetch reviews for this provider
$stmt = $conn->prepare("SELECT r.*, u.name as customer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.provider_id = ? ORDER BY r.created_at DESC LIMIT 5");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$reviews_result = $stmt->get_result();
$reviews = [];
while($rev = $reviews_result->fetch_assoc()) {
    $reviews[] = $rev;
}

// Calculate average rating
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE provider_id = ?");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$rating_data = $stmt->get_result()->fetch_assoc();
$avg_rating = $rating_data['avg_rating'] ? number_format($rating_data['avg_rating'], 1) : '5.0';
$total_reviews = $rating_data['total_reviews'];

// Set image URL
$img_url = !empty($provider['id_proof']) ? "uploads/" . $provider['id_proof'] : "https://via.placeholder.com/800x400/1e293b/ffffff?text=" . urlencode($provider['name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Profile Preview - <?php echo htmlspecialchars($provider['name']); ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        :root { 
            --navy-deep: #0f172a; 
            --navy-light: #1e293b; 
            --accent-grad: linear-gradient(135deg, #38bdf8 0%, #6366f1 100%); 
        }
        
        body { 
            background-color: var(--navy-deep); 
            color: #f8fafc; 
            font-family: 'Inter', sans-serif; 
            margin: 0;
            overflow-x: hidden;
        }

        .preview-banner {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #000;
            padding: 12px;
            text-align: center;
            font-weight: 700;
            font-size: 14px;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }

        .hero-img { 
            width: 100%; 
            height: 250px; 
            object-fit: cover; 
            filter: brightness(0.7);
        }

        .detail-card { 
            background: var(--navy-light); 
            border-radius: 30px 30px 0 0; 
            margin-top: -30px; 
            padding: 25px 20px; 
            border: 1px solid rgba(255, 255, 255, 0.08);
            position: relative;
            min-height: 70vh;
        }

        .action-btn { 
            height: 50px; 
            border-radius: 15px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 600; 
            text-decoration: none; 
            transition: 0.3s;
            font-size: 14px;
        }

        .btn-call { background: #10b981; color: white; border: none; }
        .btn-loc { background: #0ea5e9; color: white; border: none; }
        .btn-main { 
            background: var(--accent-grad); 
            color: white; 
            width: 100%; 
            margin-top: 20px;
            font-size: 16px;
            box-shadow: 0 10px 20px rgba(56, 189, 248, 0.2);
            cursor: not-allowed;
            opacity: 0.7;
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            width: 100%;
            margin-top: 10px;
            font-size: 14px;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .info-pill { 
            background: rgba(255, 255, 255, 0.05); 
            border-radius: 15px; 
            padding: 10px; 
            text-align: center; 
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .review-card { 
            background: rgba(255, 255, 255, 0.03); 
            border-radius: 15px; 
            padding: 15px; 
            margin-bottom: 10px; 
        }

        .rating-badge { 
            background: rgba(245, 158, 11, 0.15); 
            color: #fbbf24; 
            padding: 5px 12px; 
            border-radius: 10px; 
            font-weight: 700;
            font-size: 14px;
        }

        .stat-box {
            background: rgba(56, 189, 248, 0.1);
            border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 15px;
            padding: 15px;
            text-align: center;
            margin-bottom: 20px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #38bdf8;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #94a3b8;
            text-transform: uppercase;
        }

        @media (max-width: 576px) {
            .detail-card { padding: 20px 15px; }
            h2 { font-size: 1.5rem; }
            .hero-img { height: 200px; }
        }
    </style>
</head>
<body>

    <!-- Preview Banner -->
    <div class="preview-banner">
        <i class="bi bi-eye-fill me-2"></i>PREVIEW MODE - This is how users will see your profile
    </div>

    <div class="position-relative">
        <img src="<?php echo $img_url; ?>" class="hero-img" alt="Provider" onerror="this.src='https://via.placeholder.com/800x400/1e293b/ffffff?text=<?php echo urlencode($provider['name']); ?>'">
    </div>

    <div class="container-fluid px-0">
        <div class="detail-card">
            
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div style="max-width: 75%;">
                    <h2 class="fw-bold text-white mb-1"><?php echo htmlspecialchars($provider['name']); ?></h2>
                    <p class="text-info small mb-0">
                        <i class="bi bi-geo-alt-fill"></i> 
                        <?php echo htmlspecialchars($provider['location'] ?: $provider['address'] ?: 'Location not set'); ?>
                    </p>
                </div>
                <div class="rating-badge">⭐ <?php echo $avg_rating; ?></div>
            </div>

            <!-- Stats Section -->
            <div class="row g-2 mb-3">
                <div class="col-4">
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $total_reviews; ?></div>
                        <div class="stat-label">Reviews</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-box">
                        <div class="stat-number">
                            <i class="bi bi-patch-check-fill"></i>
                        </div>
                        <div class="stat-label">Verified</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="stat-box">
                        <div class="stat-number">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <div class="stat-label">Trusted</div>
                    </div>
                </div>
            </div>

            <div class="row g-2 mb-4">
                <div class="col-6">
                    <a href="tel:<?php echo $provider['phone']; ?>" class="action-btn btn-call">
                        <i class="bi bi-telephone-fill me-2"></i> Call
                    </a>
                </div>
                <div class="col-6">
                    <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($provider['name'] . ' ' . $provider['location']); ?>" class="action-btn btn-loc" target="_blank">
                        <i class="bi bi-map-fill me-2"></i> Location
                    </a>
                </div>
            </div>

            <div class="row g-2 mb-4">
                <div class="col-6">
                    <div class="info-pill">
                        <small class="text-white-50 d-block">Starting From</small>
                        <span class="fw-bold">₹<?php echo $provider['service_price'] ?: '499'; ?></span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="info-pill">
                        <small class="text-white-50 d-block">Category</small>
                        <span class="text-info fw-bold"><?php echo htmlspecialchars($provider['service_category'] ?: 'Service'); ?></span>
                    </div>
                </div>
            </div>

            <?php if (!empty($provider['description'])): ?>
            <h6 class="text-white-50 small text-uppercase mb-2">About Service</h6>
            <p class="small text-white-50 mb-4"><?php echo htmlspecialchars($provider['description']); ?></p>
            <?php endif; ?>

            <?php if (!empty($provider['business_name'])): ?>
            <h6 class="text-white-50 small text-uppercase mb-2">Business Name</h6>
            <p class="small text-white mb-3"><i class="bi bi-briefcase-fill text-info me-2"></i><?php echo htmlspecialchars($provider['business_name']); ?></p>
            <?php endif; ?>

            <?php if (!empty($provider['upi_id'])): ?>
            <h6 class="text-white-50 small text-uppercase mb-2">Payment Method</h6>
            <div class="info-pill mb-4 text-start">
                <i class="bi bi-wallet2 text-success me-2"></i>
                <span class="small">UPI: <?php echo htmlspecialchars($provider['upi_id']); ?></span>
            </div>
            <?php endif; ?>

            <?php if (!empty($reviews)): ?>
            <h6 class="text-white-50 small text-uppercase mb-3">Customer Reviews (<?php echo $total_reviews; ?>)</h6>
            <?php foreach($reviews as $rev): ?>
                <div class="review-card">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-info small fw-bold"><?php echo htmlspecialchars($rev['customer_name']); ?></span>
                        <span class="text-warning" style="font-size: 12px;">
                            <?php echo str_repeat('⭐', $rev['rating']); ?>
                        </span>
                    </div>
                    <p class="small text-white-50 mb-0"><?php echo htmlspecialchars($rev['comment']); ?></p>
                    <small class="text-secondary" style="font-size: 10px;">
                        <i class="bi bi-clock me-1"></i><?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                    </small>
                </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="bi bi-chat-quote text-secondary fs-1"></i>
                <p class="text-secondary small mt-2">No reviews yet. Be the first to review!</p>
            </div>
            <?php endif; ?>

            <div class="mt-4">
                <button class="action-btn btn-main" disabled>
                    Book Appointment <i class="bi bi-arrow-right-short fs-4"></i>
                </button>
                <small class="text-secondary d-block text-center mt-2" style="font-size: 11px;">
                    <i class="bi bi-info-circle me-1"></i>Booking disabled in preview mode
                </small>
                
                <a href="provider_dashboard.php" class="action-btn btn-back">
                    <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
