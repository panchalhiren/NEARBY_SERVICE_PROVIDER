<?php
require_once 'config.php';
session_start();
include 'database.php';
include 'notification_helper.php';

if (isset($_GET['id'])) {
    $notif_id = (int)$_GET['id'];
    
    // Verify notification belongs to current user/provider
    if(isset($_SESSION['user_id'])) {
        $user_id = (int)$_SESSION['user_id'];
        $verify = $conn->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
        $verify->bind_param("ii", $notif_id, $user_id);
    } elseif(isset($_SESSION['provider_id'])) {
        $provider_id = (int)$_SESSION['provider_id'];
        $verify = $conn->prepare("SELECT id FROM notifications WHERE id = ? AND provider_id = ?");
        $verify->bind_param("ii", $notif_id, $provider_id);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
    
    $verify->execute();
    if($verify->get_result()->num_rows > 0) {
        markAsRead($conn, $notif_id);
        echo json_encode(['success' => true]);
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Forbidden']);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing ID']);
}
?>