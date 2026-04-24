<?php
// Start output buffering FIRST
ob_start();

// NO OUTPUT BEFORE THIS
require_once 'config.php';
include 'database.php';

// Start session AFTER includes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/payment_errors.log');

if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header("Location: login.php");
    exit();
}

if (isset($_POST['submit_ss'])) {
    $booking_id = (int)$_POST['booking_id'];
    
    error_log("Payment upload started for booking ID: $booking_id");
    
    // Verify booking belongs to user
    $verify = $conn->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $verify->bind_param("ii", $booking_id, $_SESSION['user_id']);
    $verify->execute();
    if($verify->get_result()->num_rows == 0) {
        error_log("Unauthorized access attempt for booking ID: $booking_id");
        http_response_code(403);
        die("Unauthorized access!");
    }
    
    // Check if file was uploaded
    if(!isset($_FILES['payment_ss']) || $_FILES['payment_ss']['error'] !== UPLOAD_ERR_OK) {
        $error_msg = isset($_FILES['payment_ss']) ? $_FILES['payment_ss']['error'] : 'No file uploaded';
        error_log("File upload error: $error_msg");
        die("File upload error: $error_msg");
    }
    
    error_log("File received: " . $_FILES['payment_ss']['name']);
    
    // File Upload Security using config.php function
    $validation = validateFileUpload($_FILES['payment_ss']);
    
    if(!$validation['success']) {
        error_log("Validation failed: " . $validation['error']);
        die("Validation error: " . $validation['error']);
    }
    
    // 1. Folder check karo (Agar nahi hai toh banao)
    $target_dir = "uploads/payments/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
        error_log("Created directory: $target_dir");
    }

    // 2. File ka naam unique banao — extension whitelist bhi check karo
    $allowed_ext = ['jpg', 'jpeg', 'png'];
    $file_ext = strtolower(pathinfo($_FILES["payment_ss"]["name"], PATHINFO_EXTENSION));
    if (!in_array($file_ext, $allowed_ext)) {
        error_log("Invalid extension attempted: $file_ext");
        die("Invalid file extension! Only JPG and PNG allowed.");
    }
    $new_file_name = "SS_" . $booking_id . "_" . time() . "." . $file_ext;
    $target_file = $target_dir . $new_file_name;
    
    error_log("Target file: $target_file");

    // 3. File upload karo
    if (move_uploaded_file($_FILES["payment_ss"]["tmp_name"], $target_file)) {
        error_log("File uploaded successfully: $target_file");
        
        // 4. Database update with prepared statement
        $stmt = $conn->prepare("UPDATE bookings SET payment_ss = ?, payment_status = 'pending' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sii", $new_file_name, $booking_id, $_SESSION['user_id']);

        if ($stmt->execute()) {
            error_log("Database updated successfully for booking ID: $booking_id");
            
            // Get provider_id for review page
            $provider_stmt = $conn->prepare("SELECT provider_id FROM bookings WHERE id = ?");
            $provider_stmt->bind_param("i", $booking_id);
            $provider_stmt->execute();
            $provider_result = $provider_stmt->get_result();
            $provider_data = $provider_result->fetch_assoc();
            $provider_id = $provider_data['provider_id'];
            
            $redirect_url = "review.php?booking_id=$booking_id&provider_id=$provider_id&from=payment";
            error_log("Redirecting to: $redirect_url");
            
            // Clear ALL output buffers
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            
            // Show success page with meta redirect
            echo '<!DOCTYPE html>
            <html>
            <head>
                <meta http-equiv="refresh" content="0;url=' . $redirect_url . '">
                <title>Redirecting...</title>
                <style>
                    body { background: #0f172a; color: white; font-family: Arial; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
                    .loader { text-align: center; }
                    .spinner { border: 4px solid rgba(255,255,255,0.1); border-top: 4px solid #38bdf8; border-radius: 50%; width: 50px; height: 50px; animation: spin 1s linear infinite; margin: 0 auto 20px; }
                    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
                </style>
            </head>
            <body>
                <div class="loader">
                    <div class="spinner"></div>
                    <h3>Payment Uploaded Successfully! ✅</h3>
                    <p>Redirecting to review page...</p>
                </div>
                <script>
                    setTimeout(function() {
                        window.location.href = "' . $redirect_url . '";
                    }, 500);
                </script>
            </body>
            </html>';
            exit();
        } else {
            error_log("Database update error: " . $stmt->error);
            die("Database Error: " . htmlspecialchars($stmt->error));
        }
    } else {
        error_log("File move failed from " . $_FILES["payment_ss"]["tmp_name"] . " to $target_file");
        die("File upload failed! Check permissions.");
    }
} else {
    error_log("Direct access to process_payment.php without POST");
    header("Location: my_bookings.php");
    exit();
}
?>