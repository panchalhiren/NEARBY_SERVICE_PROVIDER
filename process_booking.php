<?php
require_once 'config.php';
include 'database.php';
include 'notification_helper.php';
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if(isset($_POST['confirm_booking_btn']) || $_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if(!isset($_SESSION['user_id'])){
        http_response_code(401);
        die("Error: Session expired. Please login again.");
    }

    // CSRF validation
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die("Invalid request. Please try again.");
    }

    $user_id = (int)$_SESSION['user_id'];
    $provider_id = (int)$_POST['db_id'];
    $user_name = trim($_POST['user_name']);
    $user_phone = trim($_POST['user_phone']);
    $user_address = trim($_POST['user_address']);
    $booking_date = trim($_POST['booking_date']);
    $time_slot = trim($_POST['selected_time']);
    $total_price = trim(strip_tags($_POST['total_price']));
    $status = "pending";
    
    // Validate inputs
    if(empty($user_name) || empty($user_phone) || empty($user_address) || empty($booking_date) || empty($time_slot)) {
        die("Error: All fields are required.");
    }

    $stmt = $conn->prepare("INSERT INTO bookings (user_id, provider_id, user_name, user_phone, user_address, service_date, time_slot, service_price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iisssssss", $user_id, $provider_id, $user_name, $user_phone, $user_address, $booking_date, $time_slot, $total_price, $status);

    if($stmt->execute()) {
        $new_booking_id = $stmt->insert_id;
        notifyBookingCreated($conn, $provider_id, $new_booking_id, $user_name);
        header("Location: order_summary.php?id=" . $new_booking_id);
        exit();
    } else {
        error_log("Booking Error: " . $stmt->error);
        die("An error occurred. Please try again.");
    }

} else {
    http_response_code(403);
    die("Direct access not allowed.");
}
?>