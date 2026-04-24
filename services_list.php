<?php
include 'database.php';
session_start();

// 1. URL Variables Catch
$db_id = $_GET['db_id'] ?? $_GET['id'] ?? ''; 
$place_id = $_GET['place_id'] ?? '';
$apiKey = $google_api_key;

$details = null;
$reviews = [];
$avg_rating = '5.0';
$total_reviews = 0;

// 2. DATABASE LOGIC - Fetch provider details
if (!empty($db_id)) {
    $stmt = $conn->prepare("SELECT * FROM providers WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $db_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res && $res->num_rows > 0) {
        $db_data = $res->fetch_assoc();
        $details = [
            'name' => !empty($db_data['name']) ? $db_data['name'] : 'Local Expert',
            'formatted_address' => !empty($db_data['location']) ? $db_data['location'] : ($db_data['address'] ?? 'Location: On Request'),
            'formatted_phone_number' => !empty($db_data['phone']) ? $db_data['phone'] : 'Contact via App',
            'service_price' => !empty($db_data['service_price']) ? $db_data['service_price'] : '499',
            'description' => !empty($db_data['description']) ? $db_data['description'] : '',
            'business_name' => !empty($db_data['business_name']) ? $db_data['business_name'] : '',
            'service_category' => !empty($db_data['service_category']) ? $db_data['service_category'] : 'Service',
            'id_proof' => !empty($db_data['id_proof']) ? $db_data['id_proof'] : ''
        ];
        
        // Fetch reviews
        $stmt = $conn->prepare("SELECT r.*, u.name as customer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.provider_id = ? ORDER BY r.created_at DESC LIMIT 5");
        $stmt->bind_param("i", $db_id);
        $stmt->execute();
        $reviews_result = $stmt->get_result();
        while($rev = $reviews_result->fetch_assoc()) {
            $reviews[] = $rev;
        }
        
        // Calculate average rating
        $stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE provider_id = ?");
        $stmt->bind_param("i", $db_id);
        $stmt->execute();
        $rating_data = $stmt->get_result()->fetch_assoc();
        $avg_rating = $rating_data['avg_rating'] ? number_format($rating_data['avg_rating'], 1) : '5.0';
        $total_reviews = $rating_data['total_reviews'];
    }
}

// 3. GOOGLE API LOGIC
if (!$details && !empty($place_id)) {
    $url = "https://maps.googleapis.com/maps/api/place/details/json?place_id=$place_id&fields=name,rating,formatted_phone_number,formatted_address,photos,reviews&key=$apiKey";
    $response = @file_get_contents($url);
    $api_data = json_decode($response, true);
    if (isset($api_data['result'])) { 
        $details = $api_data['result']; 
        $details['service_price'] = '499';
        $details['business_name'] = '';
        $details['service_category'] = 'Service';
        $details['description'] = '';
        $details['id_proof'] = '';
        if(isset($details['reviews'])) {
            $reviews = $details['reviews'];
            $total_reviews = count($reviews);
        }
    }
}

if (!$details) {
    die("<div style='color:white; background:#0f172a; height:100vh; display:flex; align-items:center; justify-content:center; flex-direction:column; padding:20px; text-align:center;'><h2>Provider Not Found</h2><p>ID: $db_id</p><a href='search.php' style='color:#38bdf8;'>Back to Search</a></div>");
}

// Set image URL
if(!empty($details['id_proof'])) {
    $img_url = "uploads/" . $details['id_proof'];
} elseif(isset($details['photos'][0]['photo_reference'])) {
    $photo = $details['photos'][0]['photo_reference'];
    $img_url = "https://maps.googleapis.com/maps/api/place/photo?maxwidth=800&photoreference=$photo&key=$apiKey";
} else {
    $img_url = "https://via.placeholder.com/800x400/1e293b/ffffff?text=" . urlencode($details['name']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo $details['name']; ?> | Details</title>
    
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
        .btn-call:hover { background: #059669; color: white; transform: scale(1.02); }
        
        .btn-loc { background: #0ea5e9; color: white; border: none; }
        .btn-loc:hover { background: #0284c7; color: white; transform: scale(1.02); }
        
        .btn-main { 
            background: var(--accent-grad); 
            color: white; 
            width: 100%; 
            margin-top: 20px;
            font-size: 16px;
            box-shadow: 0 10px 20px rgba(56, 189, 248, 0.2);
        }
        
        .btn-main:hover {
            transform: scale(1.02);
            box-shadow: 0 15px 30px rgba(56, 189, 248, 0.3);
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
            border: 1px solid rgba(255, 255, 255, 0.05);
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

    <div class="position-relative">
        <img src="<?php echo $img_url; ?>" class="hero-img" alt="Provider" onerror="this.src='https://via.placeholder.com/800x400/1e293b/ffffff?text=<?php echo urlencode($details['name']); ?>'">
    </div>

    <div class="container-fluid px-0">
        <div class="detail-card">
            
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div style="max-width: 75%;">
                    <h2 class="fw-bold text-white mb-1"><?php echo htmlspecialchars($details['name']); ?></h2>
                    <p class="text-info small mb-0">
                        <i class="bi bi-geo-alt-fill"></i> 
                        <?php echo htmlspecialchars($details['formatted_address']); ?>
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
                    <a href="tel:<?php echo $details['formatted_phone_number']; ?>" class="action-btn btn-call">
                        <i class="bi bi-telephone-fill me-2"></i> Call
                    </a>
                </div>
                <div class="col-6">
                    <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($details['name'] . ' ' . $details['formatted_address']); ?>" class="action-btn btn-loc" target="_blank">
                        <i class="bi bi-map-fill me-2"></i> Location
                    </a>
                </div>
            </div>

            <div class="row g-2 mb-4">
                <div class="col-6">
                    <div class="info-pill">
                        <small class="text-white-50 d-block">Starting From</small>
                        <span class="fw-bold">₹<?php echo $details['service_price']; ?></span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="info-pill">
                        <small class="text-white-50 d-block">Category</small>
                        <span class="text-info fw-bold"><?php echo htmlspecialchars($details['service_category']); ?></span>
                    </div>
                </div>
            </div>

            <?php if (!empty($details['description'])): ?>
            <h6 class="text-white-50 small text-uppercase mb-2">About Service</h6>
            <p class="small text-white-50 mb-4"><?php echo htmlspecialchars($details['description']); ?></p>
            <?php endif; ?>

            <?php if (!empty($details['business_name'])): ?>
            <h6 class="text-white-50 small text-uppercase mb-2">Business Name</h6>
            <p class="small text-white mb-3">
                <i class="bi bi-briefcase-fill text-info me-2"></i>
                <?php echo htmlspecialchars($details['business_name']); ?>
            </p>
            <?php endif; ?>

            <?php if (!empty($reviews)): ?>
            <h6 class="text-white-50 small text-uppercase mb-3">Customer Reviews (<?php echo $total_reviews; ?>)</h6>
            <?php foreach($reviews as $rev): ?>
                <div class="review-card">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-info small fw-bold"><?php echo htmlspecialchars($rev['customer_name'] ?? $rev['author_name'] ?? 'Customer'); ?></span>
                        <span class="text-warning" style="font-size: 12px;">
                            <?php 
                            $rating = $rev['rating'] ?? 5;
                            echo str_repeat('⭐', $rating);
                            ?>
                        </span>
                    </div>
                    <p class="small text-white-50 mb-0"><?php echo htmlspecialchars($rev['comment'] ?? $rev['text'] ?? ''); ?></p>
                    <?php if(isset($rev['created_at'])): ?>
                    <small class="text-secondary" style="font-size: 10px;">
                        <i class="bi bi-clock me-1"></i><?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                    </small>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="text-center py-4">
                <i class="bi bi-chat-quote text-secondary fs-1"></i>
                <p class="text-secondary small mt-2">No reviews yet. Be the first to review!</p>
            </div>
            <?php endif; ?>

            <div class="mt-4">
                <a href="booking_confirm.php?db_id=<?php echo $db_id; ?>&place_id=<?php echo $place_id; ?>&shop_name=<?php echo urlencode($details['name']); ?>" class="action-btn btn-main">
                    Book Appointment <i class="bi bi-arrow-right-short fs-4"></i>
                </a>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>