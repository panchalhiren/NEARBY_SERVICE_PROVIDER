<?php
session_start();
include "database.php";

/* 🔐 Session check */
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'user') {
    header("Location: user_dashboard.php");
    exit();
}

/* 📍 Get location from POST (sent by JS) */
$user_lat = $_POST['latitude'] ?? null;
$user_lng = $_POST['longitude'] ?? null;

$result = null;

if ($user_lat && $user_lng) {
    $sql = "
    SELECT 
        service_name,
        category,
        latitude,
        longitude,
        ( 6371 * acos(
            cos(radians(?)) *
            cos(radians(latitude)) *
            cos(radians(longitude) - radians(?)) +
            sin(radians(?)) *
            sin(radians(latitude))
        )) AS distance
    FROM services
    HAVING distance < 5
    ORDER BY distance
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ddd", $user_lat, $user_lng, $user_lat);
    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Dashboard | Nearby Service Finder</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    padding: 30px;
}
button {
    padding: 10px 20px;
    background: #1e90aa;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}
.card {
    background: white;
    padding: 15px;
    margin-top: 15px;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
.logout {
    float: right;
}
</style>
</head>

<body>

<a class="logout" href="logout.php">Logout</a>

<h2>Welcome, <?php echo htmlspecialchars($_SESSION['email']); ?></h2>

<!-- 📍 Location button -->
<button onclick="getLocation()">Find Nearby Services</button>

<form id="locationForm" method="POST" style="display:none;">
    <input type="hidden" name="latitude" id="latitude">
    <input type="hidden" name="longitude" id="longitude">
</form>

<script>
function getLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                document.getElementById("latitude").value = position.coords.latitude;
                document.getElementById("longitude").value = position.coords.longitude;
                document.getElementById("locationForm").submit();
            },
            function() {
                alert("Location access denied!");
            }
        );
    } else {
        alert("Geolocation not supported");
    }
}
</script>

<?php if ($result) { ?>

    <h3>Nearby Services (within 5 km)</h3>

    <?php if ($result->num_rows > 0) { ?>
        <?php while ($row = $result->fetch_assoc()) { ?>
            <div class="card">
                <strong><?php echo htmlspecialchars($row['service_name']); ?></strong><br>
                Category: <?php echo htmlspecialchars($row['category']); ?><br>
                Distance: <?php echo round($row['distance'], 2); ?> km
            </div>
        <?php } ?>
    <?php } else { ?>
        <p>No nearby services found.</p>
    <?php } ?>

<?php } ?>

</body>
</html>
