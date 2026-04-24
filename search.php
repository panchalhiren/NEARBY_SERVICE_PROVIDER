<?php
require_once 'config.php';
session_start();
include 'database.php';

// Agar user login nahi hai, toh login page pe bhej do
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// Fetch user name from database
$user_id = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
if($user_result->num_rows > 0) {
    $user_data = $user_result->fetch_assoc();
    $user_name = $user_data['name'];
} else {
    $user_name = 'User';
} 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Services | Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --uc-blue: #4f46e5;
            --glass-white: rgba(255, 255, 255, 0.95);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #0f172a, #1e3a8a, #312e81, #1e1b4b);
            background-size: 400% 400%;
            animation: gradientMove 15s ease infinite;
            min-height: 100vh;
            color: white;
            padding-bottom: 100px;
        }

        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .hero-text { padding: 40px 20px 60px; text-align: left; }
        .hero-text h2 { font-weight: 700; font-size: 28px; }

        .search-wrapper {
            background: white;
            border-radius: 16px;
            padding: 10px;
            margin-top: -30px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }

        .input-box {
            border: none;
            padding: 12px;
            width: 100%;
            outline: none;
            color: #333;
            font-size: 14px;
        }

        .divider { border-bottom: 1px solid #eee; margin: 5px 10px; }

        .btn-search-main {
            background: var(--uc-blue);
            color: white;
            border: none;
            width: 100%;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            margin-top: 10px;
            transition: 0.3s;
        }

        .gps-btn {
            background: none;
            border: none;
            color: #4f46e5;
            font-size: 1.2rem;
            padding-right: 10px;
            cursor: pointer;
        }
        .mic-btn {
            background: none;
            border: none;
            color: #4f46e5;
            font-size: 1.2rem;
            padding: 0 8px;
            cursor: pointer;
            transition: 0.2s;
            flex-shrink: 0;
        }
        .mic-btn.listening {
            color: #ef4444;
            animation: micPulse 1s infinite;
        }
        @keyframes micPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.3); }
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-top: 40px;
        }

        .cat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: white;
            transition: 0.3s;
        }

        .cat-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
            font-size: 24px;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .cat-item span { font-size: 11px; font-weight: 400; opacity: 0.9; }

        .bottom-nav {
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255,255,255,0.1);
            height: 70px;
        }

        .bottom-nav a {
            flex: 1;
            text-align: center;
            color: rgba(255,255,255,0.5);
            text-decoration: none;
            font-size: 11px;
        }

        .bottom-nav a.active { color: #38bdf8; }
        .bottom-nav i { font-size: 20px; display: block; margin-bottom: 2px; }
        
        .notification-badge-footer {
            position: absolute;
            top: -5px;
            right: 25%;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="hero-text">
            <h2>Hi, <?php echo escape($user_name); ?>! 👋</h2>
            <p class="opacity-75">What service are you looking for?</p>
        </div>

        <div class="search-wrapper">
            <form action="search_results.php" method="GET">
                <div class="d-flex align-items-center px-2">
                    <i class="bi bi-geo-alt-fill text-danger"></i>
                    <input type="text" name="location" id="locationInput" class="input-box" placeholder="Detecting location..." required>
                    <button type="button" class="gps-btn" onclick="getLiveLocation()">
                        <i class="bi bi-crosshair"></i>
                    </button>
                </div>
                <div class="divider"></div>
                <div class="d-flex align-items-center px-2">
                    <i class="bi bi-search text-muted"></i>
                    <input type="text" name="search" id="searchInput" class="input-box" placeholder="Search for AC repair, Cleaning..." required>
                    <button type="button" class="mic-btn" id="micBtn" onclick="startVoice()" title="Voice Search">
                        <i class="bi bi-mic-fill" id="micIcon"></i>
                    </button>
                </div>
                <button type="submit" name="search_btn" class="btn-search-main">Search Now</button>
            </form>
        </div>

        <h6 class="mt-5 fw-bold px-1">Popular Categories</h6>
        <div class="category-grid">
            <a href="search_results.php?search=AC+Repair" class="cat-item">
                <div class="cat-icon text-info"><i class="bi bi-snow"></i></div>
                <span>AC Repair</span>
            </a>
            <a href="search_results.php?search=Cleaning" class="cat-item">
                <div class="cat-icon text-warning"><i class="bi bi-stars"></i></div>
                <span>Cleaning</span>
            </a>
            <a href="search_results.php?search=Electrician" class="cat-item">
                <div class="cat-icon text-primary"><i class="bi bi-lightning-charge"></i></div>
                <span>Electrician</span>
            </a>
            <a href="search_results.php?search=Plumber" class="cat-item">
                <div class="cat-icon text-danger"><i class="bi bi-droplet"></i></div>
                <span>Plumber</span>
            </a>
            <a href="search_results.php?search=Painting" class="cat-item">
                <div class="cat-icon text-success"><i class="bi bi-brush"></i></div>
                <span>Painting</span>
            </a>
            <a href="search_results.php?search=Salon" class="cat-item">
                <div class="cat-icon text-white"><i class="bi bi-scissors"></i></div>
                <span>Salon</span>
            </a>
            <a href="search_results.php?search=Pest+Control" class="cat-item">
                <div class="cat-icon text-secondary"><i class="bi bi-bug"></i></div>
                <span>Pest Control</span>
            </a>
            <a href="categories.php" class="cat-item">
                <div class="cat-icon" style="background: rgba(56, 189, 248, 0.2);"><i class="bi bi-plus-lg"></i></div>
                <span>More</span>
            </a>
        </div>

        <div class="mt-5 p-4 text-center" style="background: rgba(255,255,255,0.05); border-radius: 20px; border: 1px dashed rgba(255,255,255,0.2);">
            <i class="bi bi-patch-check-fill text-info fs-3"></i>
            <p class="small mb-0 mt-2 opacity-75">100% Safe & Background Verified Professionals</p>
        </div>
    </div>

    <?php
    include_once 'notification_helper.php';
    $footer_unread = 0;
    if(isset($_SESSION['user_id'])) {
        $footer_unread = getUnreadCount($conn, $_SESSION['user_id'], null);
    }
    ?>
    <nav class="fixed-bottom bottom-nav d-flex align-items-center shadow-lg">
        <a href="main.php">
            <i class="bi bi-house-door"></i>
            <span>Home</span>
        </a>
        <a href="search.php" class="active">
            <i class="bi bi-search"></i>
            <span>Search</span>
        </a>
        <a href="categories.php">
            <i class="bi bi-grid-fill"></i>
            <span>Categories</span>
        </a>
        <a href="user_dashboard.php" style="position: relative;">
            <i class="bi bi-person-circle"></i>
            <?php if($footer_unread > 0): ?>
                <span class="notification-badge-footer"><?= $footer_unread > 9 ? '9+' : $footer_unread ?></span>
            <?php endif; ?>
            <span>Profile</span>
        </a>
    </nav>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            getLiveLocation();
        });

        function getLiveLocation() {
            const locationInput = document.getElementById('locationInput');
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(async (position) => {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;
                    try {
                        const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`);
                        const data = await response.json();
                        const city = data.address.city || data.address.suburb || data.address.town || data.address.village || "Thane";
                        locationInput.value = city;
                    } catch (error) {
                        locationInput.value = "Thane";
                    }
                }, (error) => {
                    if(error.code == 1) {
                        locationInput.placeholder = "Enter city (e.g. Thane)";
                    } else {
                        locationInput.placeholder = "Manual entry required";
                    }
                }, { enableHighAccuracy: true, timeout: 5000 });
            } else {
                locationInput.placeholder = "GPS not supported";
            }
        }

        // Voice Search
        let recognition = null;
        function startVoice() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRecognition) {
                alert('Voice search is not supported in your browser. Please use Chrome.');
                return;
            }
            const micBtn  = document.getElementById('micBtn');
            const micIcon = document.getElementById('micIcon');
            const input   = document.getElementById('searchInput');

            if (recognition) { recognition.stop(); return; }

            recognition = new SpeechRecognition();
            recognition.lang = 'en-IN';
            recognition.interimResults = true;
            recognition.maxAlternatives = 1;

            micBtn.classList.add('listening');
            micIcon.className = 'bi bi-mic-fill';
            input.placeholder = '🎤 Listening...';

            recognition.onresult = (e) => {
                const transcript = Array.from(e.results).map(r => r[0].transcript).join('');
                input.value = transcript;
                if (e.results[e.results.length - 1].isFinal) {
                    micBtn.classList.remove('listening');
                    input.placeholder = 'Search for AC repair, Cleaning...';
                    recognition = null;
                    // Auto submit after voice
                    setTimeout(() => input.closest('form').submit(), 600);
                }
            };

            recognition.onerror = () => {
                micBtn.classList.remove('listening');
                input.placeholder = 'Search for AC repair, Cleaning...';
                recognition = null;
            };

            recognition.onend = () => {
                micBtn.classList.remove('listening');
                micIcon.className = 'bi bi-mic-fill';
                input.placeholder = 'Search for AC repair, Cleaning...';
                recognition = null;
            };

            recognition.start();
        }
    </script>

</body>
</html>