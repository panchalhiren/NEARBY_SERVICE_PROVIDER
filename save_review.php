<?php
require_once 'config.php';
include 'database.php';
session_start();

// 1. Check if ID is provided and user is logged in
if (!isset($_GET['id']) || !isset($_SESSION['user_id'])) {
    header("Location: my_bookings.php");
    exit();
}

$booking_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user_id'];

// Verify booking belongs to user
$verify = $conn->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
$verify->bind_param("ii", $booking_id, $user_id);
$verify->execute();
if($verify->get_result()->num_rows == 0) {
    http_response_code(403);
    die("<script>alert('Unauthorized access!'); window.location.href='my_bookings.php';</script>");
}

// 2. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    // Validation
    if($rating < 1 || $rating > 5) {
        header("Location: save_review.php?id=$booking_id&error=invalid_rating");
        exit();
    }
    
    if(strlen($comment) < 10 || strlen($comment) > 500) {
        header("Location: save_review.php?id=$booking_id&error=invalid_comment");
        exit();
    }
    
    // Check if already reviewed
    $check = $conn->prepare("SELECT id FROM reviews WHERE booking_id = ? AND user_id = ?");
    $check->bind_param("ii", $booking_id, $user_id);
    $check->execute();
    if($check->get_result()->num_rows > 0) {
        header("Location: my_bookings.php?error=already_reviewed");
        exit();
    }

    // Get provider_id from booking
    $get_provider = $conn->prepare("SELECT provider_id FROM bookings WHERE id = ?");
    $get_provider->bind_param("i", $booking_id);
    $get_provider->execute();
    $provider_data = $get_provider->get_result()->fetch_assoc();
    $provider_id = $provider_data['provider_id'];
    
    // Insert review
    $stmt = $conn->prepare("INSERT INTO reviews (booking_id, user_id, provider_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiis", $booking_id, $user_id, $provider_id, $rating, $comment);
    
    if ($stmt->execute()) {
        // Update booking status
        $update = $conn->prepare("UPDATE bookings SET status='reviewed' WHERE id = ?");
        $update->bind_param("i", $booking_id);
        $update->execute();
        header("Location: my_bookings.php?success=review_submitted");
        exit();
    } else {
        error_log("Review submission error: " . $stmt->error);
        header("Location: save_review.php?id=$booking_id&error=failed");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Give Review | Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #0b1120; color: white; font-family: 'Poppins', sans-serif; display: flex; align-items: center; min-height: 100vh; }
        .review-card { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 20px; padding: 30px; width: 100%; max-width: 500px; margin: auto; }
        .star-rating { display: flex; flex-direction: row-reverse; justify-content: center; gap: 10px; }
        .star-rating input { display: none; }
        .star-rating label { font-size: 35px; color: #444; cursor: pointer; transition: 0.3s; }
        .star-rating input:checked ~ label { color: #ffc107; }
        .star-rating label:hover, .star-rating label:hover ~ label { color: #ffdb70; }
        .form-control { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; border-radius: 12px; }
        .form-control:focus { background: rgba(255,255,255,0.15); color: white; border-color: #38bdf8; box-shadow: none; }
    </style>
</head>
<body>

<div class="container">
    <div class="review-card shadow-lg">
        <h3 class="text-center mb-4">How was your service?</h3>
        <form method="POST">
            <div class="mb-4 text-center">
                <label class="form-label d-block text-secondary small mb-3">TAP TO RATE</label>
                <div class="star-rating">
                    <input type="radio" id="star5" name="rating" value="5" required/><label for="star5" class="bi bi-star-fill"></label>
                    <input type="radio" id="star4" name="rating" value="4"/><label for="star4" class="bi bi-star-fill"></label>
                    <input type="radio" id="star3" name="rating" value="3"/><label for="star3" class="bi bi-star-fill"></label>
                    <input type="radio" id="star2" name="rating" value="2"/><label for="star2" class="bi bi-star-fill"></label>
                    <input type="radio" id="star1" name="rating" value="1"/><label for="star1" class="bi bi-star-fill"></label>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label text-secondary small">YOUR FEEDBACK</label>
                <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience with the provider..." required></textarea>
            </div>

            <button type="submit" class="btn btn-warning w-100 fw-bold py-3 rounded-pill mb-2">SUBMIT REVIEW</button>
            <a href="my_bookings.php" class="btn btn-link w-100 text-secondary text-decoration-none small">Maybe Later</a>
        </form>
    </div>
</div>

</body>
</html>