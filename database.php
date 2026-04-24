<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "nearby_finder";
$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("Connection failed. Please try again later.");
}

// Set timezone for PHP and MySQL
date_default_timezone_set('Asia/Kolkata');
$conn->query("SET time_zone = '+05:30'");

// Use constant from config.php instead of hardcoded key
if (!defined('GOOGLE_API_KEY')) {
    require_once __DIR__ . '/config.php';
}
$google_api_key = GOOGLE_API_KEY;
?>