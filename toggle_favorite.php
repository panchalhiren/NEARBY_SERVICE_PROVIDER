<?php
require_once 'config.php';
session_start();
include 'database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'msg' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validateCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'msg' => 'Invalid request']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$provider_id = (int)($_POST['provider_id'] ?? 0);

if (!$provider_id) {
    echo json_encode(['success' => false, 'msg' => 'Invalid provider']);
    exit();
}

// Check if already favorited
$stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND provider_id = ?");
$stmt->bind_param("ii", $user_id, $provider_id);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();

if ($exists) {
    $stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND provider_id = ?");
    $stmt->bind_param("ii", $user_id, $provider_id);
    $stmt->execute();
    echo json_encode(['success' => true, 'action' => 'removed']);
} else {
    $stmt = $conn->prepare("INSERT INTO favorites (user_id, provider_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $provider_id);
    $stmt->execute();
    echo json_encode(['success' => true, 'action' => 'added']);
}
