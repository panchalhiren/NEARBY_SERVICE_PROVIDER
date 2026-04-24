<?php
require_once 'config.php';
include 'database.php'; 
session_start();

$search_query = isset($_GET['q']) ? trim($_GET['q']) : (isset($_GET['service']) ? trim($_GET['service']) : (isset($_GET['search']) ? trim($_GET['search']) : (isset($_GET['query']) ? trim($_GET['query']) : ''))); 
$user_location = isset($_GET['location']) ? trim($_GET['location']) : ''; 
$apiKey = GOOGLE_API_KEY; 

// Get logged-in user's coordinates
$user_lat = null;
$user_lng = null;
$user_favorites = [];
if(isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT latitude, longitude FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc();
    if($user_data && !empty($user_data['latitude']) && !empty($user_data['longitude'])) {
        $user_lat = (float)$user_data['latitude'];
        $user_lng = (float)$user_data['longitude'];
    }
    // Fetch user's favorited provider IDs
    $fstmt = $conn->prepare("SELECT provider_id FROM favorites WHERE user_id = ?");
    $fstmt->bind_param("i", $user_id);
    $fstmt->execute();
    $fres = $fstmt->get_result();
    while ($frow = $fres->fetch_assoc()) $user_favorites[] = $frow['provider_id'];
}

// Function to calculate distance between two coordinates (Haversine formula)
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    if(empty($lat1) || empty($lon1) || empty($lat2) || empty($lon2)) {
        return 999999; // Return large number if coordinates missing
    }
    
    $earthRadius = 6371; // Earth radius in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earthRadius * $c;
    
    return round($distance, 1);
}

$db_providers = [];

if (!empty($search_query) || !empty($user_location)) {
    $sql = "SELECT * FROM providers WHERE is_approved = 1 AND (
                LOWER(name) LIKE LOWER(?) OR 
                LOWER(business_name) LIKE LOWER(?) OR 
                LOWER(service_category) LIKE LOWER(?)
            )";
    
    $search_param = "%$search_query%";
    
    if(!empty($user_location)) {
        $sql .= " AND location LIKE ?";
        $stmt = $conn->prepare($sql);
        $loc_param = "%$user_location%";
        $stmt->bind_param("ssss", $search_param, $search_param, $search_param, $loc_param);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    }
    
    $stmt->execute();
    $res = $stmt->get_result();
    
    if($res) {
        while($row = $res->fetch_assoc()) {
            // Calculate distance if both user and provider have coordinates
            if($user_lat && $user_lng && !empty($row['latitude']) && !empty($row['longitude'])) {
                $provider_lat = (float)$row['latitude'];
                $provider_lng = (float)$row['longitude'];
                $row['distance'] = calculateDistance($user_lat, $user_lng, $provider_lat, $provider_lng);
            } else {
                $row['distance'] = 999999;
            }
            
            // Fetch rating for each provider
            $r_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM reviews WHERE provider_id = ?");
            $r_stmt->bind_param("i", $row['id']);
            $r_stmt->execute();
            $r_data = $r_stmt->get_result()->fetch_assoc();
            $row['avg_rating'] = $r_data['avg_rating'] ? number_format($r_data['avg_rating'], 1) : null;
            $row['total_reviews'] = $r_data['total'] ?? 0;
            
            $db_providers[] = $row; 
        }
    }
    
    // Sort providers by distance (nearest first)
    usort($db_providers, function($a, $b) {
        return $a['distance'] <=> $b['distance'];
    });
}

$api_results = [];
if (!empty($search_query)) {
    $api_search_text = $search_query . " in " . $user_location;
    $apiUrl = "https://maps.googleapis.com/maps/api/place/textsearch/json?query=" . urlencode($api_search_text) . "&key=" . $apiKey;
    $response = @file_get_contents($apiUrl);
    if($response) {
        $data = json_decode($response, true);
        $api_results = $data['results'] ?? [];
    }
}

function getPhotoUrl($photoReference, $apiKey) {
    if (!$photoReference) return 'https://images.unsplash.com/photo-1581094794329-c8112a89af12?q=80&w=200&auto=format&fit=crop';
    return "https://maps.googleapis.com/maps/api/place/photo?maxwidth=400&photoreference=$photoReference&key=$apiKey";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Results | <?php echo escape($search_query ?: 'Explore'); ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/theme.js"></script>

    <style>
        :root {
            --glass: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.08);
            --primary-grad: linear-gradient(135deg, #6366f1, #a855f7);
        }
        
        body { 
            background: #020617; 
            color: white; 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background-image: radial-gradient(circle at 50% 0%, #1e1b4b 0%, #020617 100%);
            min-height: 100vh;
        }

        .header-sticky {
            padding: 15px;
            background: rgba(2, 6, 23, 0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            position: sticky; top: 0; z-index: 1000;
        }

        .res-card {
            background: var(--glass);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            padding: 16px; margin-bottom: 16px;
            border: 1px solid var(--border);
            text-decoration: none; color: inherit;
            display: flex; gap: 16px; transition: all 0.3s ease;
        }

        .res-card:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(99, 102, 241, 0.5);
            color: white; transform: translateY(-2px);
        }

        .img-box {
            width: 80px; height: 80px; border-radius: 18px;
            overflow: hidden; flex-shrink: 0;
        }

        .img-box img { width: 100%; height: 100%; object-fit: cover; }

        .badge-premium {
            font-size: 9px; padding: 5px 12px; border-radius: 50px;
            font-weight: 800; text-transform: uppercase; margin-bottom: 8px; display: inline-block;
        }
        
        .badge-verified { background: var(--primary-grad); }
        .badge-nearby { background: #10b981; }

        .location-text {
            color: #cbd5e1; font-size: 12px; margin-bottom: 10px; line-height: 1.4; display: block;
        }

        .price-tag { color: #00f2ff; font-weight: 800; font-size: 1.1rem; }

        .btn-action {
            background: var(--primary-grad); border: none; color: white !important;
            padding: 8px 20px; border-radius: 12px; font-weight: 700; font-size: 13px;
            text-decoration: none; display: inline-block;
        }

        .section-label {
            font-size: 11px; font-weight: 800; color: #64748b; letter-spacing: 1.5px;
            margin: 25px 0 15px 5px; text-transform: uppercase;
        }
        .heart-btn {
            background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3);
            color: #ef4444; border-radius: 50%; width: 36px; height: 36px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.2s; flex-shrink: 0;
        }
        .heart-btn.active, .heart-btn:hover { background: #ef4444; color: white; transform: scale(1.1); }
    </style>
</head>
<body>

<div class="header-sticky">
    <div class="container d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <a href="javascript:history.back()" class="text-white me-3 fs-4"><i class="bi bi-arrow-left"></i></a>
            <div>
                <h5 class="mb-0 fw-bold"><?php echo escape($search_query ?: 'All Services'); ?></h5>
                <p class="small text-secondary mb-0"><i class="bi bi-geo-alt-fill text-primary"></i> <?php echo escape($user_location ?: 'Current Location'); ?></p>
            </div>
        </div>
        <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">☀️</button>
    </div>
</div>

<div class="container py-3">
    
    <?php if(!$user_lat || !$user_lng): ?>
        <div class="alert" style="background: rgba(251, 191, 36, 0.1); border: 1px solid rgba(251, 191, 36, 0.3); border-radius: 16px; color: #fbbf24; margin-bottom: 20px;">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Enable Location</strong> to see nearest providers sorted by distance.
            <a href="main.php" class="text-info ms-2" style="text-decoration: underline;">Enable Now</a>
        </div>
    <?php endif; ?>
    
    <?php if(!empty($db_providers)): ?>
        <div class="section-label">Verified Partners (Sorted by Distance)</div>
        <?php foreach($db_providers as $p): 
            $is_fav = in_array($p['id'], $user_favorites);
        ?>
        <div class="res-card" style="position:relative;padding-right:56px;">
            <?php if(isset($_SESSION['user_id'])): ?>
            <button class="heart-btn <?= $is_fav ? 'active' : '' ?>" 
                    onclick="event.preventDefault();event.stopPropagation();toggleFav(<?= $p['id'] ?>, this)" 
                    style="position:absolute;top:50%;right:14px;transform:translateY(-50%);z-index:10;">
                <i class="bi bi-heart<?= $is_fav ? '-fill' : '' ?>"></i>
            </button>
            <?php endif; ?>
            <a href="services_list.php?db_id=<?php echo $p['id']; ?>" style="display:flex;gap:16px;text-decoration:none;color:inherit;flex:1;min-width:0;">
            <div class="img-box">
                <img src="uploads/<?php echo !empty($p['id_proof']) ? $p['id_proof'] : 'default.jpg'; ?>" onerror="this.src='https://images.unsplash.com/photo-1521737711867-e3b97375f902?q=80&w=200'">
            </div>
            <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="badge-premium badge-verified">✓ Partner</span>
                    <?php if($p['distance'] < 999999): ?>
                        <span class="badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981; font-size: 11px; padding: 4px 10px;">
                            <i class="bi bi-geo-alt-fill"></i> <?php echo $p['distance']; ?> km
                        </span>
                    <?php endif; ?>
                </div>
                <h6 class="fw-bold mb-1 fs-5"><?php echo escape($p['name']); ?></h6>
                <div class="location-text">
                    <i class="bi bi-briefcase text-info me-1"></i> <?php echo escape($p['business_name'] ?? 'Pro Service'); ?> | 
                    <i class="bi bi-geo-alt-fill text-primary ms-1"></i> <?php echo escape($p['location']); ?>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="price-tag">
                        ₹<?php echo (!empty($p['service_price'])) ? escape($p['service_price']) : '499'; ?> 
                        <small class="fw-normal text-secondary" style="font-size: 10px;">Starts</small>
                    </span>
                    <div class="d-flex align-items-center gap-2">
                        <?php if($p['avg_rating']): ?>
                            <span style="color:#fbbf24; font-size:13px; font-weight:700;">
                                ⭐ <?php echo $p['avg_rating']; ?>
                                <span style="color:#64748b; font-size:11px;">(<?php echo $p['total_reviews']; ?>)</span>
                            </span>
                        <?php else: ?>
                            <span style="color:#64748b; font-size:11px;">No reviews</span>
                        <?php endif; ?>
                        <div class="btn-action">Book Now</div>
                    </div>
                </div>
            </div>
            </a>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if(!empty($api_results)): ?>
        <div class="section-label">Nearby Services (Google Maps)</div>
        <?php foreach($api_results as $item): 
            $photoRef = $item['photos'][0]['photo_reference'] ?? null;
            $imgUrl = getPhotoUrl($photoRef, $apiKey);
        ?>
        <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($item['name'] . ' ' . $item['formatted_address']); ?>" target="_blank" class="res-card">
            <div class="img-box">
                <img src="<?php echo $imgUrl; ?>" alt="service">
            </div>
            <div class="flex-grow-1">
                <span class="badge-premium badge-nearby">Nearby</span>
                <h6 class="fw-bold mb-1 fs-5"><?php echo escape($item['name']); ?></h6>
                <div class="location-text">
                    <i class="bi bi-map-fill text-success me-1"></i>
                    <?php echo escape($item['formatted_address']); ?>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span style="color: #94a3b8; font-size: 13px; font-weight: 600;">
                        <i class="bi bi-star-fill text-warning me-1"></i>
                        <?php echo isset($item['rating']) ? number_format($item['rating'], 1) : 'New'; ?>
                    </span>
                    <div class="btn-action text-white">View on Maps</div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if(empty($db_providers) && empty($api_results)): ?>
        <div class="text-center py-5">
            <i class="bi bi-search text-secondary" style="font-size: 3rem;"></i>
            <h5 class="mt-3 text-secondary">No services found for "<?php echo escape($search_query); ?>"</h5>
        </div>
    <?php endif; ?>

</div>
<script>
const CSRF_TOKEN = '<?= generateCSRFToken() ?>';

function toggleFav(providerId, btn) {
    fetch('toggle_favorite.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'provider_id=' + providerId + '&csrf_token=' + CSRF_TOKEN
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const icon = btn.querySelector('i');
            if (data.action === 'added') {
                btn.classList.add('active');
                icon.className = 'bi bi-heart-fill';
            } else {
                btn.classList.remove('active');
                icon.className = 'bi bi-heart';
            }
        }
    })
    .catch(err => console.log('Fav error:', err));
}
</script>
</body>
</html>