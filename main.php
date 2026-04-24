<?php
require_once 'config.php';
session_start();
include 'database.php';              

// Agar session nahi mila, toh login page par bhej do
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT latitude FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nearby Service Finder - Your Local Service Partner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            color: white;
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
            min-height: 100vh;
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
            opacity: 0.3;
            animation: float 20s infinite ease-in-out;
        }

        .orb-1 { width: 400px; height: 400px; background: #38bdf8; top: -100px; right: -100px; animation-delay: 0s; }
        .orb-2 { width: 300px; height: 300px; background: #818cf8; bottom: -50px; left: -50px; animation-delay: 5s; }
        .orb-3 { width: 250px; height: 250px; background: #10b981; top: 50%; left: 50%; animation-delay: 10s; }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(50px, -50px) scale(1.1); }
            66% { transform: translate(-50px, 50px) scale(0.9); }
        }

        .navbar-custom {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding: 15px 0;
        }

        .hero-section {
            padding: 100px 20px 60px;
            text-align: center;
        }

        .hero-title {
            font-size: clamp(2rem, 5vw, 3.5rem);
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #fff 0%, #38bdf8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-subtitle {
            font-size: 1.2rem;
            color: #94a3b8;
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-section {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 30px;
            padding: 40px;
            margin: 40px 0;
        }

        .stat-item {
            text-align: center;
            padding: 20px;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            background: linear-gradient(135deg, #38bdf8, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: #94a3b8;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 35px;
            transition: all 0.4s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.1), transparent);
            opacity: 0;
            transition: 0.4s;
        }

        .feature-card:hover::before { opacity: 1; }
        .feature-card:hover {
            transform: translateY(-10px);
            border-color: #38bdf8;
            box-shadow: 0 20px 40px rgba(56, 189, 248, 0.2);
        }

        .icon-box {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #38bdf8, #818cf8);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(56, 189, 248, 0.3);
        }

        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px;
            margin: 40px 0;
        }

        .service-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px;
            padding: 25px 15px;
            text-align: center;
            transition: 0.3s;
            cursor: pointer;
        }

        .service-item:hover {
            background: rgba(56, 189, 248, 0.1);
            border-color: #38bdf8;
            transform: scale(1.05);
        }

        .service-item i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: block;
        }

        .cta-section {
            background: linear-gradient(135deg, #38bdf8 0%, #1d4ed8 100%);
            border-radius: 30px;
            padding: 60px 40px;
            margin: 60px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .btn-primary-custom {
            background: white;
            color: #1e3a8a;
            border: none;
            padding: 15px 50px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1rem;
            transition: 0.3s;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .btn-primary-custom:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }

        .how-it-works {
            margin: 60px 0;
        }

        .step-card {
            text-align: center;
            padding: 30px 20px;
            position: relative;
        }

        .step-number {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 800;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(251, 191, 36, 0.3);
        }

        .location-modal-content {
            background: rgba(15, 23, 42, 0.98);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(56, 189, 248, 0.3);
            border-radius: 30px;
        }

        .footer-simple {
            background: rgba(15, 23, 42, 0.8);
            border-top: 1px solid rgba(255,255,255,0.1);
            padding: 30px 0;
            text-align: center;
            margin-top: 80px;
        }
    </style>
</head>
<body>

<!-- Animated Background -->
<div class="animated-bg">
    <div class="glow-orb orb-1"></div>
    <div class="glow-orb orb-2"></div>
    <div class="glow-orb orb-3"></div>
</div>

<!-- Location Modal -->
<div class="modal fade" id="locationModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content location-modal-content">
            <div class="modal-body text-center p-5">
                <i class="bi bi-geo-alt-fill text-info display-1 mb-4 animate__animated animate__pulse animate__infinite"></i>
                <h3 class="fw-bold text-white">Enable Location Access</h3>
                <p class="text-secondary">We need your location to show you the best verified professionals in your area.</p>
                <button type="button" onclick="getLocation()" class="btn btn-info w-100 rounded-pill fw-bold py-3 mt-3 shadow">
                    <i class="bi bi-crosshair me-2"></i>ALLOW LOCATION
                </button>
                <button type="button" class="btn btn-link text-secondary mt-2 text-decoration-none" data-bs-dismiss="modal">Skip for now</button>
            </div>
        </div>
    </div>
</div>

<!-- Navbar -->
<nav class="navbar-custom">
    <div class="container d-flex justify-content-between align-items-center">
        <h4 class="fw-bold m-0">
            <i class="bi bi-geo-alt-fill text-info me-2"></i>
            <span class="text-white">FINDER</span>
        </h4>
        <div class="d-flex gap-3">
            <a href="search.php" class="btn btn-sm btn-outline-info rounded-pill px-4">
                <i class="bi bi-search me-2"></i>Search
            </a>
            <a href="user_dashboard.php" class="btn btn-sm btn-info rounded-pill px-4">
                <i class="bi bi-person-circle me-2"></i>Dashboard
            </a>
        </div>
    </div>
</nav>

<div class="container">
    <!-- Hero Section -->
    <div class="hero-section animate__animated animate__fadeIn">
        <h1 class="hero-title">Your Trusted Local Service Partner</h1>
        <p class="hero-subtitle">Book verified professionals for home services in just 60 seconds. Quality service guaranteed!</p>
        <a href="search.php" class="btn btn-primary-custom">
            <i class="bi bi-search me-2"></i>Find Services Now
        </a>
    </div>

    <!-- Stats Section -->
    <div class="stats-section animate__animated animate__fadeInUp">
        <div class="row">
            <div class="col-md-4 stat-item">
                <div class="stat-number">500+</div>
                <div class="stat-label">Verified Professionals</div>
            </div>
            <div class="col-md-4 stat-item">
                <div class="stat-number">10K+</div>
                <div class="stat-label">Services Completed</div>
            </div>
            <div class="col-md-4 stat-item">
                <div class="stat-number">4.8★</div>
                <div class="stat-label">Average Rating</div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="row g-4 my-5">
        <div class="col-md-4">
            <div class="feature-card animate__animated animate__fadeInUp" style="animation-delay: 0.1s;">
                <div class="icon-box">
                    <i class="bi bi-shield-check"></i>
                </div>
                <h4 class="fw-bold mb-3">100% Verified</h4>
                <p class="text-secondary">All service providers are background verified with valid ID proof and certifications.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
                <div class="icon-box">
                    <i class="bi bi-lightning-charge"></i>
                </div>
                <h4 class="fw-bold mb-3">Instant Booking</h4>
                <p class="text-secondary">Book services in under 60 seconds with real-time slot availability and instant confirmation.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card animate__animated animate__fadeInUp" style="animation-delay: 0.3s;">
                <div class="icon-box">
                    <i class="bi bi-wallet2"></i>
                </div>
                <h4 class="fw-bold mb-3">Secure Payments</h4>
                <p class="text-secondary">Pay after service completion with QR code. No hidden charges, 100% transparent pricing.</p>
            </div>
        </div>
    </div>

    <!-- How It Works -->
    <div class="how-it-works">
        <h2 class="text-center fw-bold mb-5">How It Works?</h2>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <h5 class="fw-bold mb-3">Search Service</h5>
                    <p class="text-secondary small">Choose from 50+ services like plumbing, electrical, cleaning & more</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-number">2</div>
                    <h5 class="fw-bold mb-3">Select Provider</h5>
                    <p class="text-secondary small">Browse verified professionals with ratings, reviews & pricing</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-number">3</div>
                    <h5 class="fw-bold mb-3">Book Slot</h5>
                    <p class="text-secondary small">Pick your preferred date & time slot and confirm booking instantly</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-number">4</div>
                    <h5 class="fw-bold mb-3">Get Service</h5>
                    <p class="text-secondary small">Professional arrives on time, completes work & you pay securely</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Popular Services -->
    <div class="text-center my-5">
        <h2 class="fw-bold mb-4">Popular Services</h2>
        <div class="service-grid">
            <div class="service-item" onclick="window.location.href='search_results.php?search=AC+Repair'">
                <i class="bi bi-snow text-info"></i>
                <div class="fw-bold">AC Repair</div>
            </div>
            <div class="service-item" onclick="window.location.href='search_results.php?search=Electrician'">
                <i class="bi bi-lightning-charge text-warning"></i>
                <div class="fw-bold">Electrician</div>
            </div>
            <div class="service-item" onclick="window.location.href='search_results.php?search=Plumber'">
                <i class="bi bi-droplet text-primary"></i>
                <div class="fw-bold">Plumber</div>
            </div>
            <div class="service-item" onclick="window.location.href='search_results.php?search=Cleaning'">
                <i class="bi bi-stars text-success"></i>
                <div class="fw-bold">Cleaning</div>
            </div>
            <div class="service-item" onclick="window.location.href='search_results.php?search=Painting'">
                <i class="bi bi-brush text-danger"></i>
                <div class="fw-bold">Painting</div>
            </div>
            <div class="service-item" onclick="window.location.href='search_results.php?search=Salon'">
                <i class="bi bi-scissors text-white"></i>
                <div class="fw-bold">Salon</div>
            </div>
            <div class="service-item" onclick="window.location.href='search_results.php?search=Carpenter'">
                <i class="bi bi-hammer text-warning"></i>
                <div class="fw-bold">Carpenter</div>
            </div>
            <div class="service-item" onclick="window.location.href='search.php'">
                <i class="bi bi-plus-circle text-info"></i>
                <div class="fw-bold">View All</div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="cta-section animate__animated animate__zoomIn">
        <h2 class="text-white fw-bold mb-3">Ready to Get Started?</h2>
        <p class="text-white mb-4 opacity-75">Join thousands of satisfied customers who trust us for their home service needs</p>
        <a href="search.php" class="btn btn-primary-custom">
            Start Booking Now <i class="bi bi-arrow-right ms-2"></i>
        </a>
    </div>
</div>

<!-- Footer -->
<footer class="footer-simple">
    <div class="container">
        <p class="text-secondary mb-2">© 2024 Nearby Service Finder. All rights reserved.</p>
        <div class="d-flex justify-content-center gap-4 mt-3">
            <a href="#" class="text-secondary text-decoration-none">About Us</a>
            <a href="#" class="text-secondary text-decoration-none">Privacy Policy</a>
            <a href="#" class="text-secondary text-decoration-none">Terms of Service</a>
            <a href="#" class="text-secondary text-decoration-none">Contact</a>
        </div>
    </div>
</footer>

<script>
// Page load par check karo
document.addEventListener("DOMContentLoaded", function() {
    // Agar database mein lat nahi hai, tabhi modal dikhao
    <?php if(empty($user_data['latitude'])): ?>
        var myModal = new bootstrap.Modal(document.getElementById('locationModal'));
        myModal.show();
    <?php endif; ?>
});

function getLocation() {
    if (navigator.geolocation) {
        // Show loading state
        const btn = event.target;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Getting Location...';
        btn.disabled = true;
        
        navigator.geolocation.getCurrentPosition(
            function(position) {
                savePosition(position);
            },
            function(error) {
                btn.innerHTML = originalText;
                btn.disabled = false;
                showError(error);
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    } else {
        alert("❌ Your browser doesn't support location.\nPlease use Chrome, Firefox, or Safari.");
    }
}

function savePosition(position) {
    const lat = position.coords.latitude;
    const long = position.coords.longitude;

    // AJAX call to update_location.php
    const xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            if(this.responseText.trim() == "success") {
                bootstrap.Modal.getInstance(document.getElementById('locationModal')).hide();
                alert("Location Linked Successfully!");
            } else {
                alert("Error: " + this.responseText);
            }
        }
    };
    xhttp.open("POST", "update_location.php", true);
    xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhttp.send("lat=" + lat + "&long=" + long);
}

function showError(error) {
    let errorMsg = '';
    switch(error.code) {
        case error.PERMISSION_DENIED:
            errorMsg = `❌ Location Permission Denied!\n\n📱 Mobile: Settings → Apps → Browser → Permissions → Location → Allow\n\n💻 Desktop: Address bar me lock icon 🔒 → Location → Allow\n\nPhir page refresh karein.`;
            break;
        case error.POSITION_UNAVAILABLE:
            errorMsg = "Location information unavailable. GPS on karein.";
            break;
        case error.TIMEOUT:
            errorMsg = "Request timeout. Network check karein aur retry karein.";
            break;
        default:
            errorMsg = "Unknown error occurred: " + error.message;
    }
    alert(errorMsg);
}
</script>

</body>
</html>