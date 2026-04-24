<?php
require_once 'config.php';
session_start();
include 'database.php';

if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header("Location: login.php");
    exit();
}

if (isset($_POST['submit_proof'])) {
    $booking_id = (int)$_POST['booking_id'];
    
    // Verify booking belongs to user
    $verify = $conn->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $verify->bind_param("ii", $booking_id, $_SESSION['user_id']);
    $verify->execute();
    if($verify->get_result()->num_rows == 0) {
        http_response_code(403);
        die("<script>alert('Unauthorized access!'); window.location.href='my_bookings.php';</script>");
    }
    
    // File Upload Security using config.php function
    $validation = validateFileUpload($_FILES['payment_ss']);
    
    if(!$validation['success']) {
        echo "<script>alert('" . escape($validation['error']) . "'); window.history.back();</script>";
        exit();
    }
    
    // Create secure filename
    $new_file_name = "proof_" . $booking_id . "_" . time() . "." . pathinfo($_FILES['payment_ss']['name'], PATHINFO_EXTENSION);
    $upload_dir = "uploads/payments/";
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $target_path = $upload_dir . $new_file_name;

    if (move_uploaded_file($_FILES['payment_ss']['tmp_name'], $target_path)) {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'completed', payment_ss = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sii", $new_file_name, $booking_id, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            echo "<script>
                alert('Success! Payment Proof Submitted.');
                window.location.href = 'my_bookings.php';
            </script>";
        } else {
            error_log("Payment proof update failed: " . $stmt->error);
            echo "<script>alert('Database Error!'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('File upload failed!'); window.history.back();</script>";
    }
} else {
    header("Location: my_bookings.php");
    exit();
}
?>