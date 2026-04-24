<?php
require_once 'config.php';
session_start();
include 'database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT p.*, f.id as fav_id,
           AVG(r.rating) as avg_rating, COUNT(r.id) as total_reviews
    FROM favorites f
    JOIN providers p ON f.provider_id = p.id
    LEFT JOIN reviews r ON r.provider_id = p.id
    WHERE f.user_id = ?
    GROUP BY p.id
    ORDER BY f.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$favs = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites | Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/theme.js"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(-45deg, #0f172a, #1e3a8a, #312e81, #1e1b4b); background-size: 400% 400%; animation: gradientMove 15s ease infinite; min-height: 100vh; color: white; }
        @keyframes gradientMove { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }
        .sidebar { background: rgba(255,255,255,0.05); backdrop-filter: blur(15px); border-right: 1px solid rgba(255,255,255,0.1); min-height: 100vh; padding: 30px 15px; }
        @media(max-width:768px){ .sidebar{min-height:auto;border-right:none;border-bottom:1px solid rgba(255,255,255,0.1);} }
        .sidebar a { color: rgba(255,255,255,0.7); padding: 12px 20px; text-decoration: none; display: block; border-radius: 12px; margin-bottom: 10px; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: #38bdf8; color: #0f172a; }
        .fav-card { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; padding: 20px; display: flex; gap: 16px; align-items: center; margin-bottom: 16px; transition: 0.3s; }
        .fav-card:hover { background: rgba(255,255,255,0.08); border-color: rgba(99,102,241,0.5); transform: translateY(-2px); }
        .fav-img { width: 70px; height: 70px; border-radius: 15px; object-fit: cover; flex-shrink: 0; }
        .heart-btn { background: none; border: none; font-size: 22px; color: #ef4444; cursor: pointer; transition: transform 0.2s; }
        .heart-btn:hover { transform: scale(1.2); }
        .empty-state { text-align: center; padding: 80px 20px; }
    </style>
</head>
<body data-role="user">
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar">
            <h4 class="text-center fw-bold mb-4" style="color:#38bdf8">FINDER</h4>
            <a href="user_dashboard.php"><i class="bi bi-person me-2"></i> User Info</a>
            <a href="my_bookings.php"><i class="bi bi-calendar-check me-2"></i> My Bookings</a>
            <a href="my_favorites.php" class="active"><i class="bi bi-heart me-2"></i> Favorites</a>
            <a href="search.php"><i class="bi bi-search me-2"></i> Find Services</a>
            <a href="logout.php" class="btn btn-danger w-100 mt-4" style="border-radius:12px;color:white;">Logout</a>
        </div>

        <div class="col-md-10 p-4 p-md-5">
            <h2 class="fw-bold mb-4 d-flex align-items-center justify-content-between">
                ❤️ My Favorite Providers
                <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">☀️</button>
            </h2>

            <?php if ($favs->num_rows > 0): ?>
                <?php while ($p = $favs->fetch_assoc()): ?>
                <div class="fav-card" id="fav-<?= $p['id'] ?>">
                    <img src="uploads/<?= !empty($p['id_proof']) ? $p['id_proof'] : 'default.jpg' ?>"
                         onerror="this.src='https://images.unsplash.com/photo-1521737711867-e3b97375f902?q=80&w=200'"
                         class="fav-img">
                    <div class="flex-grow-1">
                        <h6 class="fw-bold mb-1"><?= escape($p['name']) ?></h6>
                        <div class="text-secondary small mb-1">
                            <i class="bi bi-briefcase me-1"></i><?= escape($p['business_name'] ?? 'Pro Service') ?>
                            &nbsp;|&nbsp;
                            <i class="bi bi-geo-alt-fill text-primary me-1"></i><?= escape($p['location']) ?>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-success fw-bold">₹<?= escape($p['service_price'] ?? '499') ?></span>
                            <?php if ($p['avg_rating']): ?>
                                <span style="color:#fbbf24;font-size:13px;">⭐ <?= number_format($p['avg_rating'],1) ?> <span style="color:#64748b;font-size:11px;">(<?= $p['total_reviews'] ?>)</span></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-2 align-items-end">
                        <button class="heart-btn" onclick="removeFav(<?= $p['id'] ?>, this)" title="Remove from favorites">
                            <i class="bi bi-heart-fill"></i>
                        </button>
                        <a href="services_list.php?db_id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-info rounded-pill px-3">Book</a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-heart" style="font-size:4rem;color:#475569;"></i>
                    <h5 class="mt-3">No favorites yet!</h5>
                    <p class="text-secondary">Search providers aur dil ke button se save karo.</p>
                    <a href="search.php" class="btn btn-info rounded-pill px-4 mt-2">Find Providers</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function removeFav(providerId, btn) {
    const card = document.getElementById('fav-' + providerId);
    fetch('toggle_favorite.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'provider_id=' + providerId
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            card.style.transition = 'opacity 0.3s';
            card.style.opacity = '0';
            setTimeout(() => card.remove(), 300);
        }
    });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
