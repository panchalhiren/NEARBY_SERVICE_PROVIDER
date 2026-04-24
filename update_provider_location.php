<?php
require_once 'config.php';
session_start();
include 'database.php';

if(isset($_POST['lat']) && isset($_POST['long']) && isset($_SESSION['provider_id'])){
    $lat = trim($_POST['lat']);
    $long = trim($_POST['long']);
    $provider_id = (int)$_SESSION['provider_id'];
    
    // Validate coordinates
    if(!is_numeric($lat) || !is_numeric($long)) {
        http_response_code(400);
        echo "Invalid coordinates";
        exit;
    }
    
    // Validate latitude range (-90 to 90)
    if($lat < -90 || $lat > 90) {
        http_response_code(400);
        echo "Invalid latitude";
        exit;
    }
    
    // Validate longitude range (-180 to 180)
    if($long < -180 || $long > 180) {
        http_response_code(400);
        echo "Invalid longitude";
        exit;
    }

    $stmt = $conn->prepare("UPDATE providers SET latitude = ?, longitude = ? WHERE id = ?");
    $stmt->bind_param("ddi", $lat, $long, $provider_id);
    
    if($stmt->execute()) {
        echo "success";
    } else {
        error_log("Provider location update error: " . $stmt->error);
        http_response_code(500);
        echo "Update failed";
    }
} else {
    http_response_code(400);
    echo "Missing data";
}
?>
