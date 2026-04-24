<?php
session_start();
include 'database.php';

// --- SECURITY FIX ---
// Agar ye page sirf logged in users ke liye hai (chahe wo user ho ya admin), toh ye rakho:
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit(0);
}

// Maine Admin wali strict condition hata di hai (strtolower($_SESSION['role']) !== 'admin') 
// kyunki Explore Services page normal users bhi dekhenge.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Services | Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    
    <style>
        :root {
            --bg-dark: #0b1120;
            --accent: #38bdf8;
            --glass: rgba(255, 255, 255, 0.05);
        }

        body {
            background: linear-gradient(-45deg, #0b1120, #0f172a, #1e1b4b, #0b1120);
            background-size: 400% 400%;
            animation: gradientMove 10s ease infinite;
            color: white;
            font-family: 'Poppins', sans-serif;
            padding-bottom: 100px;
            min-height: 100vh;
        }

        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--accent);
            margin: 35px 0 15px;
            display: flex;
            align-items: center;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .section-title::after {
            content: "";
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, rgba(56, 189, 248, 0.4), transparent);
            margin-left: 15px;
        }

        .cat-card {
            background: var(--glass);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 20px 10px;
            text-align: center;
            text-decoration: none !important;
            display: block;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 100%;
        }

        .cat-card:hover {
            background: rgba(56, 189, 248, 0.08);
            border-color: var(--accent);
            transform: translateY(-8px);
            box-shadow: 0 10px 25px rgba(56, 189, 248, 0.15);
        }

        .cat-icon-box {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.03);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 1.8rem;
            transition: 0.3s;
        }

        .cat-card:hover .cat-icon-box {
            background: var(--accent);
            color: #000 !important;
            transform: rotate(10deg);
        }

        .cat-name {
            color: #f1f5f9;
            font-size: 0.9rem;
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
        }

        .visit-type {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .home-type { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.2); }
        .shop-type { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.2); }

        .glow {
            position: fixed;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.1) 0%, transparent 70%);
            z-index: -1;
            pointer-events: none;
        }
    </style>
</head>
<body>

<div class="glow" style="top: -10%; right: -5%;"></div>
<div class="glow" style="bottom: 5%; left: -5%;"></div>

<div class="container mt-4">
    <div class="d-flex align-items-center mb-1 animate__animated animate__fadeInLeft">
        <a href="user_dashboard.php" class="text-white me-3 fs-4"><i class="bi bi-arrow-left"></i></a>
        <h2 class="fw-bold mb-0">Explore Services</h2>
    </div>
    <p class="text-secondary small mb-4 animate__animated animate__fadeInLeft" style="animation-delay: 0.1s;">Find the perfect service for your needs</p>

    <div class="section-title animate__animated animate__fadeIn">Home Visit Services</div>
    <div class="row g-3">
        <?php
        $home_services = [
            ['AC Repair', 'bi-snow', 'text-info'],
            ['Electrician', 'bi-lightning-charge', 'text-warning'],
            ['Plumber', 'bi-droplet', 'text-primary'],
            ['Cleaning', 'bi-stars', 'text-success'],
            ['Pest Control', 'bi-bug', 'text-danger'],
            ['Salon', 'bi-scissors', 'text-white'],
            ['Painting', 'bi-brush', 'text-info'],
            ['Appliance', 'bi-tv', 'text-warning']
        ];

        foreach ($home_services as $index => $service) {
            echo '
            <div class="col-4 col-md-3 animate__animated animate__zoomIn" style="animation-delay: '.($index * 0.05).'s;">
                <a href="javascript:void(0)" onclick="quickSearch(\''.$service[0].'\')" class="cat-card">
                    <div class="cat-icon-box '.$service[2].'"><i class="bi '.$service[1].'"></i></div>
                    <span class="cat-name">'.$service[0].'</span>
                    <span class="visit-type home-type">Home</span>
                </a>
            </div>';
        }
        ?>
    </div>

    <div class="section-title animate__animated animate__fadeIn">Visit Shop / Centers</div>
    <div class="row g-3">
        <div class="col-4 animate__animated animate__zoomIn" style="animation-delay: 0.4s;">
            <a href="javascript:void(0)" onclick="quickSearch('Car Wash')" class="cat-card">
                <div class="cat-icon-box text-info"><i class="bi bi-car-front"></i></div>
                <span class="cat-name">Car Wash</span>
                <span class="visit-type shop-type">Shop</span>
            </a>
        </div>
        <div class="col-4 animate__animated animate__zoomIn" style="animation-delay: 0.45s;">
            <a href="javascript:void(0)" onclick="quickSearch('Laundry')" class="cat-card">
                <div class="cat-icon-box text-light"><i class="bi bi-basket"></i></div>
                <span class="cat-name">Laundry</span>
                <span class="visit-type shop-type">Shop</span>
            </a>
        </div>
        <div class="col-4 animate__animated animate__zoomIn" style="animation-delay: 0.5s;">
            <a href="javascript:void(0)" onclick="quickSearch('Medical')" class="cat-card">
                <div class="cat-icon-box text-success"><i class="bi bi-heart-pulse"></i></div>
                <span class="cat-name">Clinic</span>
                <span class="visit-type shop-type">Shop</span>
            </a>
        </div>
    </div>
</div>

<script>
let currentCity = "Thane"; 

document.addEventListener("DOMContentLoaded", function() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(async (position) => {
            try {
                const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${position.coords.latitude}&lon=${position.coords.longitude}`);
                const data = await response.json();
                currentCity = data.address.city || data.address.suburb || data.address.town || "Thane";
            } catch (e) { console.log("Location fetch failed"); }
        });
    }
});

function quickSearch(category) {
    window.location.href = `search_results.php?location=${encodeURIComponent(currentCity)}&q=${encodeURIComponent(category)}`;
}
</script>

</body>
</html>