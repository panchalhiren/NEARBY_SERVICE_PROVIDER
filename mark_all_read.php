<?php
session_start();
include 'database.php';
include 'notification_helper.php';

if (isset($_SESSION['user_id'])) {
    markAllAsRead($conn, $_SESSION['user_id'], null);
} elseif (isset($_SESSION['provider_id'])) {
    markAllAsRead($conn, null, $_SESSION['provider_id']);
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
?>
