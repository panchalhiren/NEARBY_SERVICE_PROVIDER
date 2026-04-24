<?php
// Notification Helper Functions

function createNotification($conn, $user_id, $provider_id, $booking_id, $type, $title, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, provider_id, booking_id, type, title, message) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisss", $user_id, $provider_id, $booking_id, $type, $title, $message);
    return $stmt->execute();
}

// Get unread notification count
function getUnreadCount($conn, $user_id = null, $provider_id = null) {
    if ($user_id) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE provider_id = ? AND is_read = 0");
        $stmt->bind_param("i", $provider_id);
    }
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result['count'];
}

// Get all notifications
function getNotifications($conn, $user_id = null, $provider_id = null, $limit = 10) {
    if ($user_id) {
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->bind_param("ii", $user_id, $limit);
    } else {
        $stmt = $conn->prepare("SELECT * FROM notifications WHERE provider_id = ? ORDER BY created_at DESC LIMIT ?");
        $stmt->bind_param("ii", $provider_id, $limit);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Mark notification as read
function markAsRead($conn, $notification_id) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("i", $notification_id);
    return $stmt->execute();
}

// Mark all as read
function markAllAsRead($conn, $user_id = null, $provider_id = null) {
    if ($user_id) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE provider_id = ?");
        $stmt->bind_param("i", $provider_id);
    }
    return $stmt->execute();
}

// Notification Templates
function notifyBookingCreated($conn, $provider_id, $booking_id, $user_name) {
    $title = "New Booking Received! 🎉";
    $message = "$user_name has booked your service. Check booking details now!";
    return createNotification($conn, null, $provider_id, $booking_id, 'booking_created', $title, $message);
}

function notifyBookingAccepted($conn, $user_id, $booking_id, $provider_name) {
    $title = "Booking Confirmed! ✅";
    $message = "$provider_name has accepted your booking. Get ready for the service!";
    return createNotification($conn, $user_id, null, $booking_id, 'booking_accepted', $title, $message);
}

function notifyBookingRejected($conn, $user_id, $booking_id, $provider_name) {
    $title = "Booking Declined ❌";
    $message = "$provider_name couldn't accept your booking. Please try another provider.";
    return createNotification($conn, $user_id, null, $booking_id, 'booking_rejected', $title, $message);
}

function notifyBookingCompleted($conn, $user_id, $booking_id, $provider_name) {
    $title = "Service Completed! 🎊";
    $message = "$provider_name has marked your service as completed. Please rate your experience!";
    return createNotification($conn, $user_id, null, $booking_id, 'booking_completed', $title, $message);
}

function notifyPaymentReceived($conn, $provider_id, $booking_id, $amount) {
    $title = "Payment Received! 💰";
    $message = "You received ₹$amount payment for booking #$booking_id";
    return createNotification($conn, null, $provider_id, $booking_id, 'payment_received', $title, $message);
}

function notifyProviderApproved($conn, $provider_id, $provider_name) {
    $title = "Account Approved! 🎉";
    $message = "Congratulations $provider_name! Your provider account has been approved by admin.";
    return createNotification($conn, null, $provider_id, null, 'provider_approved', $title, $message);
}
?>
