<?php
ob_start();
require_once 'config.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'database.php';

// 1. Auth Check: User logged in hai ya nahi
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// 2. Fetch User's Bookings with Provider Details using prepared statement
$stmt = $conn->prepare("SELECT b.*, p.name as provider_name, p.phone as provider_phone FROM bookings b LEFT JOIN providers p ON b.provider_id = p.id WHERE b.user_id = ? ORDER BY b.id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | Finder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/theme.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #0f172a, #1e3a8a, #312e81, #1e1b4b);
            background-size: 400% 400%;
            animation: gradientMove 15s ease infinite;
            min-height: 100vh; color: white; margin: 0;
        }
        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .sidebar {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            min-height: 100vh; padding: 30px 15px;
        }
        @media (max-width: 768px) {
            .sidebar { min-height: auto; border-right: none; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        }
        .sidebar a {
            color: rgba(255,255,255,0.7); padding: 12px 20px;
            text-decoration: none; display: block; border-radius: 12px; margin-bottom: 10px; transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active { background: #38bdf8; color: #0f172a; }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(20px);
            border-radius: 25px; border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 25px; margin-bottom: 20px;
        }

        /* --- TABLE STYLE FIXES --- */
        .custom-table {
            background: rgba(255, 255, 255, 0.03) !important;
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .table thead {
            background: rgba(56, 189, 248, 0.1);
        }
        .table th {
            color: #38bdf8 !important;
            border: none !important;
            padding: 20px !important;
            font-size: 13px;
            letter-spacing: 1px;
        }
        .table td {
            background: transparent !important;
            color: white !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
            padding: 20px !important;
        }
        .table tr:hover {
            background: rgba(255, 255, 255, 0.05) !important;
        }

        .status-pill {
            padding: 5px 15px; border-radius: 50px; font-size: 12px; font-weight: 600; text-transform: uppercase;
        }
        .status-pending { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .status-confirmed { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .status-on_the_way { background: rgba(56, 189, 248, 0.2); color: #38bdf8; }
        .status-completed { background: rgba(56, 189, 248, 0.2); color: #38bdf8; }
        .status-paid { background: #10b981; color: white; }
    </style>
</head>
<body data-role="user">

<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar">
            <h4 class="text-center fw-bold mb-4" style="color:#38bdf8">FINDER</h4>
            <a href="user_dashboard.php"><i class="bi bi-person me-2"></i> User Info</a>
            <a href="my_bookings.php" class="active"><i class="bi bi-calendar-check me-2"></i> My Bookings</a>
            <a href="my_favorites.php"><i class="bi bi-heart me-2"></i> Favorites</a>
            <a href="search.php"><i class="bi bi-search me-2"></i> Find Services</a>
            <a href="logout.php" class="btn btn-danger w-100 mt-4" style="border-radius:12px; color:white;">Logout</a>
        </div>

        <div class="col-md-10 p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold m-0">My Booking History 📂</h2>
                <div class="d-flex align-items-center gap-2">
                    <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">☀️</button>
                    <a href="index.php" class="btn btn-outline-info btn-sm rounded-pill px-3">Book New Service</a>
                </div>
            </div>

            <?php if(mysqli_num_rows($result) > 0): ?>
                <div class="table-responsive custom-table shadow-lg">
                    <table class="table align-middle m-0">
                        <thead>
                            <tr class="text-secondary small">
                                <th>ID</th>
                                <th>PROVIDER</th>
                                <th>DATE & TIME</th>
                                <th>PRICE</th>
                                <th>STATUS</th>
                                <th class="text-end">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($result)): 
                                $st = strtolower($row['status']);
                                $has_payment_ss = !empty($row['payment_ss']); // Check if payment screenshot uploaded
                                
                                // DEBUG OUTPUT
                                echo "<!-- DEBUG: ID={$row['id']}, Status=$st, payment_ss={$row['payment_ss']}, has_payment_ss=" . ($has_payment_ss ? 'TRUE' : 'FALSE') . " -->";
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-bold" style="color: #38bdf8;">#<?php echo $row['id']; ?></div>
                                    <div class="small text-secondary">Booking ID</div>
                                </td>
                                <td>
                                    <div class="fw-bold"><?php echo escape($row['provider_name'] ?: 'Not Assigned'); ?></div>
                                    <div class="small text-secondary"><i class="bi bi-telephone me-1"></i><?php echo escape($row['provider_phone'] ?: 'N/A'); ?></div>
                                </td>
                                <td>
                                    <div><?php echo $row['service_date']; ?></div>
                                    <div class="small text-info"><?php echo $row['time_slot']; ?></div>
                                </td>
                                <td class="fw-bold text-success">₹<?php echo $row['service_price']; ?></td>
                                <td>
                                    <span class="status-pill status-<?php echo $st; ?>">
                                        <?php echo $st; ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if($st == 'completed' && !$has_payment_ss): ?>
                                        <!-- Work complete but payment not uploaded -->
                                        <a href="payment_upload.php?id=<?php echo $row['id']; ?>" class="btn btn-success btn-sm rounded-pill px-3">Upload Payment</a>
                                        <a href="order_summary.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-info btn-sm rounded-pill px-3 ms-1">Track</a>
                                    <?php elseif(($st == 'completed' && $has_payment_ss) || $st == 'paid'): ?>
                                        <!-- Payment uploaded OR provider verified payment -->
                                        <a href="review.php?booking_id=<?php echo $row['id']; ?>&provider_id=<?php echo $row['provider_id']; ?>" class="btn btn-outline-light btn-sm rounded-pill px-3">Give Review</a>
                                    <?php else: ?>
                                        <!-- Pending or Confirmed status -->
                                        <a href="order_summary.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-info btn-sm rounded-pill px-3">Track</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="glass-card text-center py-5">
                    <i class="bi bi-calendar2-x fs-1 text-secondary"></i>
                    <h5 class="mt-3">No bookings found!</h5>
                    <p class="text-secondary">Aapne abhi tak koi service book nahi ki hai.</p>
                    <a href="index.php" class="btn btn-info rounded-pill px-4 mt-2">Find a Service</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>