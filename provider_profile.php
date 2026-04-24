<?php
session_start();
include 'database.php';

if (!isset($_SESSION['provider_id'])) {
    header("Location: login.php");
    exit();
}

$provider_id = $_SESSION['provider_id'];

$stmt = $conn->prepare("SELECT * FROM providers WHERE id = ?");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$result = $stmt->get_result();
$provider = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Provider Profile</title>

    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(to right, #e3f2fd, #bbdefb);
        }

        .container {
            width: 100%;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .profile-box {
            width: 430px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .profile-box h2 {
            text-align: center;
            margin-bottom: 15px;
            color: #1565c0;
        }

        .field {
            margin-bottom: 14px;
        }

        .label {
            font-weight: bold;
            font-size: 14px;
            color: #333;
        }

        .value {
            background: #f5f5f5;
            padding: 8px 10px;
            border-radius: 6px;
            margin-top: 4px;
            font-size: 14px;
        }

        .id-section {
            margin-top: 22px;
            padding: 15px;
            background: #e8f0fe;
            border-left: 5px solid #1565c0;
            border-radius: 8px;
        }

        .id-section h3 {
            margin-top: 0;
            color: #1565c0;
            font-size: 18px;
        }

        .edit-btn {
            margin-top: 20px;
            width: 100%;
            background: #1565c0;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
        }

        .edit-btn:hover {
            background: #0d47a1;
        }
    </style>

</head>

<body>
<div class="container">

    <div class="profile-box">
        <h2>Provider Profile</h2>

        <div class="field">
            <div class="label">Name</div>
            <div class="value"><?php echo $provider['name']; ?></div>
        </div>

        <div class="field">
            <div class="label">Email</div>
            <div class="value"><?php echo $provider['email']; ?></div>
        </div>

        <div class="field">
            <div class="label">Phone</div>
            <div class="value"><?php echo $provider['phone']; ?></div>
        </div>

        <div class="field">
            <div class="label">Business Name</div>
            <div class="value"><?php echo $provider['business_name']; ?></div>
        </div>

        <div class="field">
            <div class="label">Service Category</div>
            <div class="value"><?php echo $provider['service_category']; ?></div>
        </div>

        <div class="field">
            <div class="label">Experience</div>
            <div class="value"><?php echo $provider['experience']; ?> years</div>
        </div>

        <div class="field">
            <div class="label">Service Area</div>
            <div class="value"><?php echo $provider['service_area']; ?></div>
        </div>

        <div class="field">
            <div class="label">Location</div>
            <div class="value"><?php echo $provider['location']; ?></div>
        </div>

        <!-- Government ID Section -->
        <div class="id-section">
            <h3>Government ID / Verification</h3>
            <div class="label">ID Proof</div>
            <div class="value">
                <?php  
                if ($provider['id_proof']) {
                    echo "<a href='uploads/".$provider['id_proof']."' target='_blank'>View Uploaded ID</a>";
                } else {
                    echo "No ID uploaded";
                }
                ?>
            </div>
        </div>

        <button class="edit-btn" onclick="window.location.href='edit_profile.php'">Edit Profile</button>
    </div>

</div>
</body>
</html>
