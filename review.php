<?php
require_once 'config.php';
include 'database.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$provider_id = isset($_GET['provider_id']) ? (int)$_GET['provider_id'] : 0;
$user_id = (int)$_SESSION['user_id'];
$error = '';
$success = '';

// Verify booking belongs to user
if($booking_id > 0) {
    $verify = $conn->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $verify->bind_param("ii", $booking_id, $user_id);
    $verify->execute();
    if($verify->get_result()->num_rows == 0) {
        http_response_code(403);
        die("Unauthorized access!");
    }
}

// Fetch provider details
$provider_name = '';
if ($provider_id > 0) {
    $stmt = $conn->prepare("SELECT name FROM providers WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $provider_name = $row['name'];
    }
    $stmt->close();
}

if (isset($_POST['submit_review'])) {
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);
    
    if ($rating < 1 || $rating > 5) {
        $error = 'Invalid rating';
    } elseif (strlen($comment) < 10) {
        $error = 'Comment must be at least 10 characters';
    } elseif (strlen($comment) > 500) {
        $error = 'Comment too long (max 500 characters)';
    } else {
        // Check if review already exists
        $check = $conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND booking_id = ?");
        $check->bind_param("ii", $user_id, $booking_id);
        $check->execute();
        if($check->get_result()->num_rows > 0) {
            $error = 'You have already reviewed this booking';
        } else {
            $stmt = $conn->prepare("INSERT INTO reviews (user_id, provider_id, booking_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiis", $user_id, $provider_id, $booking_id, $rating, $comment);
            
            if ($stmt->execute()) {
                // Clear output buffer
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                
                // Show success page with auto redirect
                echo '<!DOCTYPE html>
                <html>
                <head>
                    <meta http-equiv="refresh" content="1;url=user_dashboard.php?review=success">
                    <title>Redirecting...</title>
                    <style>
                        body { background: #0f172a; color: white; font-family: Arial; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
                        .success-box { text-align: center; }
                        .checkmark { width: 80px; height: 80px; border-radius: 50%; background: #10b981; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; font-size: 50px; animation: scaleIn 0.5s ease; }
                        @keyframes scaleIn { 0% { transform: scale(0); } 100% { transform: scale(1); } }
                    </style>
                </head>
                <body>
                    <div class="success-box">
                        <div class="checkmark">✓</div>
                        <h2>Thank You for Your Review! 🌟</h2>
                        <p>Redirecting to dashboard...</p>
                    </div>
                    <script>
                        setTimeout(function() {
                            window.location.href = "user_dashboard.php?review=success";
                        }, 1000);
                    </script>
                </body>
                </html>';
                exit();
            } else {
                error_log("Review submission failed: " . $stmt->error);
                $error = 'Failed to submit review';
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Service - Nearby Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .orb { position: absolute; border-radius: 50%; filter: blur(80px); opacity: 0.3; animation: float 20s infinite; }
        .orb1 { width: 400px; height: 400px; background: #38bdf8; top: -100px; left: -100px; animation-delay: 0s; }
        .orb2 { width: 350px; height: 350px; background: #a855f7; bottom: -100px; right: -100px; animation-delay: 5s; }
        .orb3 { width: 300px; height: 300px; background: #10b981; top: 50%; left: 50%; animation-delay: 10s; }
        @keyframes float { 0%, 100% { transform: translate(0, 0) scale(1); } 33% { transform: translate(50px, -50px) scale(1.1); } 66% { transform: translate(-50px, 50px) scale(0.9); } }
        
        .review-container { position: relative; z-index: 10; width: 100%; max-width: 550px; padding: 20px; }
        .review-card { 
            background: rgba(255, 255, 255, 0.05); 
            backdrop-filter: blur(20px); 
            border-radius: 30px; 
            padding: 40px; 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        .icon-wrapper { 
            width: 80px; 
            height: 80px; 
            background: linear-gradient(135deg, #fbbf24, #f59e0b); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(251, 191, 36, 0.3);
        }
        .provider-info { 
            background: rgba(255, 255, 255, 0.03); 
            border-radius: 15px; 
            padding: 15px; 
            margin-bottom: 25px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .star-rating { display: flex; justify-content: center; gap: 10px; margin: 25px 0; }
        .star { font-size: 45px; cursor: pointer; color: #475569; transition: all 0.2s; }
        .star:hover, .star.active { color: #fbbf24; transform: scale(1.2); }
        .form-label { color: #94a3b8; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }
        .form-control { 
            background: rgba(255, 255, 255, 0.05); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            color: white; 
            border-radius: 15px; 
            padding: 15px;
            transition: all 0.3s;
        }
        .form-control:focus { 
            background: rgba(255, 255, 255, 0.08); 
            border-color: #38bdf8; 
            color: white; 
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.1);
        }
        .form-control::placeholder { color: #64748b; }
        textarea.form-control { resize: none; min-height: 120px; }
        .btn-submit { 
            background: linear-gradient(135deg, #38bdf8, #3b82f6); 
            border: none; 
            border-radius: 15px; 
            padding: 16px; 
            width: 100%; 
            color: white; 
            font-weight: 700; 
            font-size: 16px;
            transition: all 0.3s;
            box-shadow: 0 10px 30px rgba(56, 189, 248, 0.3);
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 15px 40px rgba(56, 189, 248, 0.4); }
        .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; }
        .alert { border-radius: 15px; border: none; padding: 15px 20px; margin-bottom: 20px; }
        .alert-success { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); }
        .alert-danger { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); }
        .char-count { font-size: 12px; color: #64748b; text-align: right; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="orb orb1"></div>
    <div class="orb orb2"></div>
    <div class="orb orb3"></div>

    <div class="review-container">
        <div class="review-card">
            <?php if(isset($_GET['from']) && $_GET['from'] == 'payment'): ?>
            <div class="alert alert-success" style="background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); margin-bottom: 20px;">
                <i class="bi bi-check-circle me-2"></i><strong>Payment uploaded successfully!</strong> Please share your experience.
            </div>
            <?php endif; ?>
            
            <div class="text-center">
                <div class="icon-wrapper">
                    <i class="bi bi-star-fill" style="font-size: 40px; color: white;"></i>
                </div>
                <h2 class="fw-bold mb-2">Rate Your Experience</h2>
                <p style="color: #94a3b8; font-size: 15px;">Share your feedback to help others</p>
            </div>

            <?php if ($provider_name): ?>
            <div class="provider-info text-center">
                <div style="color: #64748b; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px;">Service Provider</div>
                <div style="font-size: 18px; font-weight: 700; color: white;"><?php echo escape($provider_name); ?></div>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" id="reviewForm">
                <div class="mb-4">
                    <label class="form-label text-center d-block">Your Rating</label>
                    <div class="star-rating" id="starRating">
                        <i class="bi bi-star-fill star" data-rating="1"></i>
                        <i class="bi bi-star-fill star" data-rating="2"></i>
                        <i class="bi bi-star-fill star" data-rating="3"></i>
                        <i class="bi bi-star-fill star" data-rating="4"></i>
                        <i class="bi bi-star-fill star" data-rating="5"></i>
                    </div>
                    <input type="hidden" name="rating" id="ratingInput" value="5" required>
                    <div class="text-center" style="color: #94a3b8; font-size: 14px; margin-top: 10px;" id="ratingText">Excellent</div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Your Feedback</label>
                    <textarea name="comment" id="commentBox" class="form-control" placeholder="Share your experience with this service..." required minlength="10" maxlength="500"></textarea>
                    <div class="char-count"><span id="charCount">0</span>/500</div>
                </div>

                <button type="submit" name="submit_review" class="btn-submit">
                    <i class="bi bi-send me-2"></i>Submit Review
                </button>
                
                <a href="my_bookings.php" class="btn btn-outline-light w-100 mt-3" style="border-radius: 15px; padding: 12px; text-decoration: none; display: block; text-align: center;">
                    Skip for Now
                </a>
            </form>
        </div>
    </div>

    <script>
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');
        const ratingText = document.getElementById('ratingText');
        const commentBox = document.getElementById('commentBox');
        const charCount = document.getElementById('charCount');
        
        const ratingLabels = ['Poor', 'Average', 'Good', 'Very Good', 'Excellent'];
        
        // Set default 5 stars active
        stars.forEach(star => star.classList.add('active'));
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.getAttribute('data-rating');
                ratingInput.value = rating;
                ratingText.textContent = ratingLabels[rating - 1];
                
                stars.forEach(s => s.classList.remove('active'));
                for (let i = 0; i < rating; i++) {
                    stars[i].classList.add('active');
                }
            });
            
            star.addEventListener('mouseenter', function() {
                const rating = this.getAttribute('data-rating');
                stars.forEach(s => s.classList.remove('active'));
                for (let i = 0; i < rating; i++) {
                    stars[i].classList.add('active');
                }
            });
        });
        
        document.getElementById('starRating').addEventListener('mouseleave', function() {
            const currentRating = ratingInput.value;
            stars.forEach(s => s.classList.remove('active'));
            for (let i = 0; i < currentRating; i++) {
                stars[i].classList.add('active');
            }
        });
        
        commentBox.addEventListener('input', function() {
            charCount.textContent = this.value.length;
        });
    </script>
</body>
</html>