<?php
require_once 'config.php';
include 'database.php';
session_start();

// Fetch live stats using prepared statements
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM providers WHERE is_approved = 1");
$stmt->execute();
$total_providers = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings");
$stmt->execute();
$total_bookings = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
$stmt->execute();
$total_users = $stmt->get_result()->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="description" content="Nearby Service Finder - Sabse fast plumber, electrician aur home services booking platform. Find and book verified local experts easily.">
  <meta name="keywords" content="service finder, plumber, electrician, local services, book service">
  
  <title>Nearby Service Finder | Home</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;800&display=swap" rel="stylesheet">

  <style>
    *{ margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
    body{ background: #f8fafc; color: #1e293b; overflow-x: hidden; }

    /* NAVBAR */
    .navbar { background: #1e3a8a !important; padding: 15px 0; }
    .navbar-brand { color: #ffffff !important; font-weight: 800; }

    /* HERO SECTION */
    .hero{
      min-height: 85vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 15px;
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      position: relative;
      overflow: hidden;
    }
    .orb { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.3; animation: float 20s infinite; }
    .orb1 { width: 400px; height: 400px; background: #38bdf8; top: -100px; right: -100px; }
    .orb2 { width: 350px; height: 350px; background: #a855f7; bottom: -100px; left: -100px; animation-delay: 7s; }
    @keyframes float { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(30px, -30px); } }

    .glass-box{
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(15px);
      border-radius: 25px;
      padding: 50px 30px;
      max-width: 900px;
      width: 100%;
      text-align: center;
      box-shadow: 0 20px 40px rgba(0,0,0,0.2);
      border: 1px solid rgba(255,255,255,0.3);
    }

    /* ACCESSIBILITY FIX: Contrast improvement for heading */
    .glass-box h1{ font-size: clamp(28px, 5vw, 45px); font-weight: 800; color: #ffffff; margin-bottom: 40px; }

    /* SELECTION CARDS */
    .role-card {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      padding: 40px 20px;
      transition: 0.4s all ease;
      cursor: pointer;
      text-decoration: none;
      color: #1e293b;
      display: block;
      border: 3px solid transparent;
      height: 100%;
    }

    .role-card:hover {
      transform: translateY(-10px);
      border-color: #fde047;
      box-shadow: 0 15px 30px rgba(0,0,0,0.2);
    }

    .role-card i { font-size: 50px; color: #1e3a8a; margin-bottom: 20px; }
    .role-card h2 { font-size: 1.5rem; font-weight: 800; color: #1e3a8a; }

    /* HOW IT WORKS SECTION */
    .section-padding { padding: 70px 0; }
    .section-title { font-weight: 800; color: #1e3a8a; margin-bottom: 50px; text-align: center; }
    
    .step-box { text-align: center; padding: 20px; }
    .step-num { width: 45px; height: 45px; background: #fde047; color: #1e3a8a; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; margin: 0 auto 20px; }

    /* CLEAN FOOTER */
    .footer-simple { background: #0f172a; color: #cbd5e1; padding: 40px 0; text-align: center; }
    .footer-links { margin-bottom: 20px; }
    .footer-links a { color: #94a3b8; text-decoration: none; margin: 0 15px; font-size: 14px; transition: 0.3s; }
    .footer-links a:hover { color: #fde047; }
    
    .login-footer { margin-top: 30px; color: white; }
    .login-footer a { color: #fde047; font-weight: 700; text-decoration: none; }

    /* STATS SECTION */
    .stats-section { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 60px 0; }
    .stat-card { text-align: center; color: white; }
    .stat-card .stat-number { font-size: 3rem; font-weight: 800; color: #fde047; }
    .stat-card .stat-label { font-size: 0.9rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }

    /* FEATURES SECTION */
    .feature-card { background: white; border-radius: 15px; padding: 30px; text-align: center; height: 100%; box-shadow: 0 5px 15px rgba(0,0,0,0.08); transition: 0.3s; }
    .feature-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.15); }
    .feature-card i { font-size: 40px; color: #1e3a8a; margin-bottom: 15px; }
    .feature-card h3 { font-size: 1.2rem; font-weight: 700; color: #1e293b; margin-bottom: 10px; }
    .feature-card p { font-size: 0.9rem; color: #64748b; }

    /* SERVICES SECTION */
    .service-badge { background: #f1f5f9; border-radius: 50px; padding: 12px 25px; margin: 8px; display: inline-block; font-size: 0.9rem; color: #1e293b; font-weight: 600; transition: 0.3s; }
    .service-badge:hover { background: #1e3a8a; color: white; transform: scale(1.05); }

    /* CTA SECTION */
    .cta-section { background: linear-gradient(135deg, #fde047 0%, #facc15 100%); padding: 60px 0; }
    .cta-section h2 { color: #1e293b; font-weight: 800; margin-bottom: 20px; }
    .cta-section p { color: #475569; font-size: 1.1rem; }
    .btn-dark-custom { background: #1e293b; color: white; padding: 15px 40px; border-radius: 50px; font-weight: 700; text-decoration: none; display: inline-block; transition: 0.3s; }
    .btn-dark-custom:hover { background: #0f172a; color: white; transform: scale(1.05); }
  </style>
</head>
<body>

<main>
<nav class="navbar navbar-expand-lg navbar-dark shadow">
  <div class="container text-center">
    <a class="navbar-brand mx-auto" href="index.php">
      <i class="fa-solid fa-location-dot me-2 text-warning"></i>Nearby Services Finder 
    </a>
  </div>
</nav>

<section class="hero">
  <div class="orb orb1"></div>
  <div class="orb orb2"></div>
  <div class="glass-box container">
    <h1> Welcome to <span style="color:#fde047;"> Nearby Service Finder</span></h1>
    <p class="lead text-white mb-4">India's Fastest Growing Local Service Marketplace</p>
    <div class="row g-4 justify-content-center">
      <div class="col-md-5">
        <a href="register_user.php?role=user" class="role-card shadow">
          <i class="fa-solid fa-user-tie" aria-hidden="true"></i>
          <h2>Be a User</h2>
          <p>Find and book reliable local services for home or office.</p>
          <span class="btn btn-primary rounded-pill mt-3 px-4">Register as User</span>
        </a>
      </div>
      <div class="col-md-5">
        <a href="register_provider.php?role=provider" class="role-card shadow">
          <i class="fa-solid fa-tools" aria-hidden="true"></i>
          <h2>Be a Provider</h2>
          <p>List your business and get requests from local customers.</p>
          <span class="btn btn-primary rounded-pill mt-3 px-4">Register as Provider</span>
        </a>
      </div>
    </div>
    <div class="login-footer">
      Already have an account? <a href="login.php">Login Here</a>
    </div>
  </div>
</section>

<!-- LIVE STATS SECTION -->
<section class="stats-section">
  <div class="container">
    <div class="row g-4 text-center">
      <div class="col-md-4">
        <div class="stat-card">
          <div class="stat-number"><?= $total_providers ?>+</div>
          <div class="stat-label">Verified Providers</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stat-card">
          <div class="stat-number"><?= $total_bookings ?>+</div>
          <div class="stat-label">Services Completed</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stat-card">
          <div class="stat-number"><?= $total_users ?>+</div>
          <div class="stat-label">Happy Customers</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- WHY CHOOSE US -->
<section class="section-padding bg-white">
  <div class="container">
    <h2 class="section-title">Why Choose Service Finder?</h2>
    <div class="row g-4">
      <div class="col-md-3">
        <div class="feature-card">
          <i class="fas fa-shield-alt"></i>
          <h3>100% Verified</h3>
          <p>All service providers are background verified and certified</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="feature-card">
          <i class="fas fa-clock"></i>
          <h3>Quick Booking</h3>
          <p>Book services in under 60 seconds with instant confirmation</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="feature-card">
          <i class="fas fa-wallet"></i>
          <h3>Best Prices</h3>
          <p>Transparent pricing with no hidden charges or extra fees</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="feature-card">
          <i class="fas fa-headset"></i>
          <h3>24/7 Support</h3>
          <p>Round the clock customer support for all your queries</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section-padding" style="background: #f8fafc;">
  <div class="container">
    <h2 class="section-title">How it Works?</h2>
    <div class="row g-4">
      <div class="col-md-3">
        <div class="step-box">
          <div class="step-num shadow-sm">1</div>
          <h3 class="h5 fw-bold">Choose Service</h3>
          <p class="text-secondary small">Select from 50+ services like plumbing, electrical, cleaning & more</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="step-box">
          <div class="step-num shadow-sm">2</div>
          <h3 class="h5 fw-bold">Pick Provider</h3>
          <p class="text-secondary small">Browse verified professionals near you with ratings & reviews</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="step-box">
          <div class="step-num shadow-sm">3</div>
          <h3 class="h5 fw-bold">Book Slot</h3>
          <p class="text-secondary small">Choose your preferred date, time and confirm booking instantly</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="step-box">
          <div class="step-num shadow-sm">4</div>
          <h3 class="h5 fw-bold">Get Service</h3>
          <p class="text-secondary small">Professional arrives on time, completes work & you pay securely</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- POPULAR SERVICES -->
<section class="section-padding bg-white">
  <div class="container">
    <h2 class="section-title">Popular Services</h2>
    <div class="text-center">
      <span class="service-badge"><i class="fas fa-wrench me-2"></i>Plumbing</span>
      <span class="service-badge"><i class="fas fa-bolt me-2"></i>Electrician</span>
      <span class="service-badge"><i class="fas fa-paint-roller me-2"></i>Painting</span>
      <span class="service-badge"><i class="fas fa-broom me-2"></i>Cleaning</span>
      <span class="service-badge"><i class="fas fa-snowflake me-2"></i>AC Repair</span>
      <span class="service-badge"><i class="fas fa-couch me-2"></i>Carpenter</span>
      <span class="service-badge"><i class="fas fa-laptop me-2"></i>Computer Repair</span>
      <span class="service-badge"><i class="fas fa-car me-2"></i>Car Wash</span>
      <span class="service-badge"><i class="fas fa-cut me-2"></i>Salon at Home</span>
      <span class="service-badge"><i class="fas fa-dumbbell me-2"></i>Fitness Trainer</span>
      <span class="service-badge"><i class="fas fa-camera me-2"></i>Photography</span>
      <span class="service-badge"><i class="fas fa-utensils me-2"></i>Catering</span>
    </div>
  </div>
</section>

<!-- CTA SECTION -->
<section class="cta-section text-center">
  <div class="container">
    <h2>Ready to Get Started?</h2>
    <p>Join thousands of satisfied customers and service providers today!</p>
    <div class="mt-4">
      <a href="register_user.php" class="btn-dark-custom me-3">Register as User</a>
      <a href="register_provider.php" class="btn-dark-custom">Register as Provider</a>
    </div>
  </div>
</section>
</main>

<footer class="footer-simple">
  <div class="container">
    <nav class="footer-links" aria-label="Footer Navigation">
      <a href="index.php">Home</a>
      <a href="login.php">Login</a>
      <a href="register.php">Register</a>
      <a href="#">Terms & Privacy</a>
    </nav>
    <p class="small mb-0 text-secondary">&copy; <?php echo date("Y"); ?> Nearby Service Finder. All rights reserved.</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>