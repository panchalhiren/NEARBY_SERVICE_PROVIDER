<?php
require_once 'config.php';
session_start();
include 'database.php';
include 'notification_helper.php';

if(!isset($_SESSION['provider_id'])){
    header("Location: login.php");
    exit(0);
}

$provider_id = (int)$_SESSION['provider_id']; 

// Fetch provider data including location
$stmt = $conn->prepare("SELECT name, latitude FROM providers WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$provider_result = $stmt->get_result();
if($provider_result->num_rows > 0) {
    $provider_data = $provider_result->fetch_assoc();
    $provider_name = $provider_data['name'];
} else {
    $provider_name = 'Provider';
} 

// ✅ Status Update Logic
if(isset($_POST['update_status'])) {
    $b_id = (int)$_POST['booking_id'];
    $new_status = $_POST['status_value']; 
    $final_status = strtolower($new_status);

    // Get booking details for notification
    $stmt = $conn->prepare("SELECT user_id, provider_id FROM bookings WHERE id = ?");
    $stmt->bind_param("i", $b_id);
    $stmt->execute();
    $booking_data = $stmt->get_result()->fetch_assoc();
    $user_id = $booking_data['user_id'];
    
    // Get provider name
    $stmt = $conn->prepare("SELECT name FROM providers WHERE id = ?");
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $provider_data = $stmt->get_result()->fetch_assoc();
    $provider_name = $provider_data['name'];

    if($final_status == 'paid'){
        $stmt = $conn->prepare("SELECT payment_ss FROM bookings WHERE id = ?");
        $stmt->bind_param("i", $b_id);
        $stmt->execute();
        $check_ss = $stmt->get_result();
        $ss_data = $check_ss->fetch_assoc();
        $screenshot = !empty($ss_data['payment_ss']) ? $ss_data['payment_ss'] : '';

        if(empty($screenshot)){
            echo "<script>alert('User ne abhi tak screenshot upload nahi kiya hai!'); window.location.href='provider_dashboard.php';</script>";
            exit();
        }
        $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'paid', status = 'paid' WHERE id = ?");
        $stmt->bind_param("i", $b_id);
        
        if($stmt->execute()) {
            // Notify user about payment confirmation
            notifyPaymentReceived($conn, $provider_id, $b_id, 'Amount');
        }
    } elseif($final_status == 'confirmed') {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $final_status, $b_id);
        
        if($stmt->execute()) {
            // Notify user that booking is accepted
            notifyBookingAccepted($conn, $user_id, $b_id, $provider_name);
        }
    } elseif($final_status == 'completed') {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $final_status, $b_id);
        
        if($stmt->execute()) {
            // Notify user that service is completed
            notifyBookingCompleted($conn, $user_id, $b_id, $provider_name);
        }
    } else {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $final_status, $b_id);
        $stmt->execute();
    }

    echo "<script>window.location.href='provider_dashboard.php?msg=success';</script>";
    exit();
}

// Stats Data
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM bookings WHERE provider_id = ?");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$booking_res = $stmt->get_result();
$total_bookings = ($booking_res) ? $booking_res->fetch_assoc()['total'] : 0;

$stmt = $conn->prepare("SELECT SUM(CAST(REPLACE(REPLACE(REPLACE(service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2))) as income FROM bookings WHERE provider_id = ? AND (payment_status='paid' OR status='paid')");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$income_res = $stmt->get_result();
$total_income = ($income_res) ? $income_res->fetch_assoc()['income'] : 0;

$stmt = $conn->prepare("SELECT * FROM bookings WHERE provider_id = ? ORDER BY id DESC LIMIT 10");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$orders_res = $stmt->get_result();

// Payment Screenshots Logic (For Sidebar Section)
$view = $_GET['view'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Dashboard | Premium</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/theme.js"></script>
    <style>
        :root { --navy-dark: #0f172a; --navy-deep: #0b1120; --accent: #38bdf8; }
        body { background-color: var(--navy-deep); color: white; font-family: 'Plus Jakarta Sans', sans-serif; overflow-x: hidden; }
        .sidebar { width: 280px; height: 100vh; position: fixed; background: var(--navy-dark); border-right: 1px solid rgba(255,255,255,0.05); transition: all 0.3s ease; z-index: 1000; }
        .main-content { margin-left: 280px; padding: 40px; transition: all 0.3s ease; }
        .nav-link { color: #94a3b8; padding: 12px 20px; border-radius: 12px; margin: 5px 15px; display: flex; align-items: center; text-decoration: none; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(56, 189, 248, 0.1); color: var(--accent); }
        .glass-card { background: rgba(30, 41, 59, 0.4); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; padding: 25px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); margin-bottom: 25px; }
        .stat-value { font-size: 2.2rem; font-weight: 800; color: #fff; }
        .status-pill { padding: 5px 14px; border-radius: 50px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        .status-pending { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border: 1px solid #fbbf2433; }
        .status-confirmed, .status-accepted { background: rgba(16, 185, 129, 0.1); color: #10b981; border: 1px solid #10b98133; }
        .status-completed { background: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid #38bdf833; }
        .status-paid { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid #10b981; }

        @media (max-width: 991px) {
            .sidebar { left: -280px; }
            .sidebar.active { left: 0; }
            .main-content { margin-left: 0; padding: 20px; }
            .mobile-nav { display: flex !important; }
        }

        .mobile-nav { display: none; background: var(--navy-dark); padding: 15px 20px; position: sticky; top: 0; z-index: 1001; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .review-item { border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 15px; margin-bottom: 15px; }
        .review-item:last-child { border: none; margin-bottom: 0; }
        .rating-stars { color: #fbbf24; font-size: 0.9rem; }
        .ss-thumbnail { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid var(--accent); }
        
        /* Mobile Responsive Fixes */
        @media (max-width: 768px) {
            .ss-thumbnail { width: 40px; height: 40px; }
            .table td { font-size: 0.85rem; padding: 15px 10px !important; }
            .btn-sm { font-size: 0.7rem; padding: 6px 12px; }
        }
    </style>
</head>
<body data-role="provider">

<!-- Location Modal for Provider -->
<div class="modal fade" id="locationModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="background: rgba(15, 23, 42, 0.98); backdrop-filter: blur(20px); border: 1px solid rgba(56, 189, 248, 0.3); border-radius: 30px;">
            <div class="modal-body text-center p-5">
                <i class="bi bi-geo-alt-fill text-info" style="font-size: 5rem; animation: pulse 2s infinite;"></i>
                <h3 class="fw-bold text-white mt-4">Enable Location Access</h3>
                <p class="text-secondary">We need your location to show you in nearby search results for customers.</p>
                <button type="button" onclick="getLocation()" class="btn btn-info w-100 rounded-pill fw-bold py-3 mt-3 shadow">
                    <i class="bi bi-crosshair me-2"></i>ALLOW LOCATION
                </button>
                <button type="button" class="btn btn-link text-secondary mt-2 text-decoration-none" data-bs-dismiss="modal">Skip for now</button>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.1); opacity: 0.8; }
}
</style>

<div class="mobile-nav">
    <div class="fw-bold text-info">PROVIDER PANEL</div>
    <button class="btn btn-outline-light btn-sm" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
</div>

<div class="sidebar" id="sidebar">
    <div class="p-4 mb-4">
        <h4 class="fw-bold text-info m-0">SERVICE PRO</h4>
    </div>
    
    <nav>
        <a href="provider_dashboard.php?view=dashboard" class="nav-link <?php echo ($view == 'dashboard') ? 'active' : ''; ?>"><i class="bi bi-speedometer2 me-3"></i> Dashboard</a>
        <a href="provider_dashboard.php?view=earnings" class="nav-link <?php echo ($view == 'earnings') ? 'active' : ''; ?>"><i class="bi bi-bar-chart-line me-3"></i> Earnings Graph</a>
        <a href="provider_dashboard.php?view=payments" class="nav-link <?php echo ($view == 'payments') ? 'active' : ''; ?>"><i class="bi bi-currency-dollar me-3"></i> Payment SS</a>
        <a href="provider_order.php" class="nav-link"><i class="bi bi-card-list me-3"></i> My Orders</a>
        <a href="provider_edit_profile.php" class="nav-link text-info fw-bold"><i class="bi bi-pencil-square me-3"></i> EDIT PROFILE</a>
       
        <hr class="mx-3 opacity-10 text-white">
        <a href="logout.php" class="nav-link text-danger"><i class="bi bi-box-arrow-left me-3"></i> Logout</a>
    </nav>
</div>

<div class="main-content">
    <?php if($view == 'dashboard'): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-5 gap-3">
        <div>
            <h2 class="fw-bold m-0 text-white">Welcome, <?php echo escape($provider_name); ?>!</h2>
            <p class="text-secondary small mt-1">Manage your business stats and service requests.</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <!-- Notification Bell Icon -->
            <?php include 'notification_bell.php'; ?>
            <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">☀️</button>
            
            <a href="provider_edit_profile.php" class="btn btn-outline-info btn-sm fw-bold px-4 rounded-pill"><i class="bi bi-pencil-square me-2"></i>EDIT PROFILE</a>
            <a href="provider_profile_preview.php" class="btn btn-info btn-sm fw-bold px-4 rounded-pill"><i class="bi bi-eye me-2"></i>PREVIEW</a>
        </div>
    </div>

    <div class="row g-4 mb-5 text-white">
        <div class="col-md-4">
            <div class="glass-card text-center">
                <div class="text-info small fw-bold text-uppercase">Total Bookings</div>
                <div class="stat-value mt-2"><?php echo $total_bookings; ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card text-center">
                <div class="text-success small fw-bold text-uppercase">Net Earnings</div>
                <div class="stat-value mt-2">₹<?php echo number_format($total_income); ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card text-center">
                <div class="text-warning small fw-bold text-uppercase">Customer Trust</div>
                <div class="stat-value mt-2">4.9 <i class="bi bi-star-fill text-warning fs-4"></i></div>
            </div>
        </div>
    </div>

    <div class="glass-card">
        <h5 class="fw-bold mb-4">Recent Activity</h5>
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle">
                <thead>
                    <tr class="text-secondary border-bottom border-secondary">
                        <th>CUSTOMER</th>
                        <th class="d-none d-md-table-cell">SCHEDULE</th>
                        <th>AMOUNT</th>
                        <th>STATUS</th>
                        <th class="text-end">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($orders_res) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($orders_res)): 
                            $status = strtolower($row['status']);
                            $pay_status = strtolower($row['payment_status'] ?? 'pending');
                            $screenshot = !empty($row['payment_ss']) ? $row['payment_ss'] : '';
                            $has_ss = !empty($screenshot);
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?php echo escape($row['user_name']); ?></div>
                                <div class="small text-secondary"><i class="bi bi-geo-alt me-1"></i><?php echo escape(substr($row['user_address'], 0, 25)); ?>...</div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                <div class="small fw-semibold"><?php echo $row['service_date']; ?></div>
                                <div class="text-info small"><?php echo $row['time_slot']; ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-success">₹<?php echo str_replace('₹', '', $row['service_price']); ?></div>
                            </td>
                            <td><span class="status-pill status-<?php echo $status; ?>"><?php echo $status; ?></span></td>
                            <td class="text-end">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="update_status" value="1">
                                    <?php if($status == 'pending'): ?>
                                        <button name="status_value" value="confirmed" class="btn btn-success btn-sm px-3 rounded-pill">
                                            <i class="bi bi-check-circle me-1"></i>Accept
                                        </button>
                                    <?php elseif($status == 'confirmed'): ?>
                                        <button name="status_value" value="completed" class="btn btn-info btn-sm fw-bold rounded-pill">
                                            <i class="bi bi-check2-all me-1"></i>FINISH WORK
                                        </button>
                                    <?php elseif(($status == 'completed' || $status == 'work done') && $pay_status != 'paid'): ?>
                                        <?php if($has_ss): ?>
                                            <!-- Payment Screenshot Uploaded - Show Preview + Verify Button -->
                                            <div class="d-flex align-items-center justify-content-end gap-2">
                                                <a href="uploads/payments/<?php echo $screenshot; ?>" target="_blank" title="View Screenshot">
                                                    <img src="uploads/payments/<?php echo $screenshot; ?>" class="ss-thumbnail" alt="Payment SS" style="cursor: pointer;">
                                                </a>
                                                <button name="status_value" value="paid" class="btn btn-success btn-sm rounded-pill" title="Verify Payment">
                                                    <i class="bi bi-shield-check me-1"></i>VERIFY
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-warning small"><i class="bi bi-clock-history me-1"></i>Waiting for Payment SS</span>
                                        <?php endif; ?>
                                    <?php elseif($status == 'paid' || $pay_status == 'paid'): ?>
                                        <span class="text-success small fw-bold"><i class="bi bi-patch-check-fill me-1"></i>PAID & CLOSED</span>
                                    <?php else: ?>
                                        <span class="text-secondary small">-</span>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="glass-card mt-4">
        <h5 class="fw-bold mb-4">Client Reviews</h5>
        <div class="reviews-container">
            <?php
            $stmt = $conn->prepare("SELECT r.*, u.name as customer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.provider_id = ? ORDER BY r.created_at DESC");
            $stmt->bind_param("i", $provider_id);
            $stmt->execute();
            $rev_res = $stmt->get_result();
            if($rev_res->num_rows > 0) {
                while($rev = $rev_res->fetch_assoc()) { ?>
                    <div class="review-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold"><?php echo escape($rev['customer_name']); ?></span>
                            <div class="rating-stars"><?php echo str_repeat('<i class="bi bi-star-fill"></i>', $rev['rating']); ?></div>
                        </div>
                        <p class="small text-secondary"><?php echo escape($rev['comment']); ?></p>
                    </div>
            <?php } } else { echo "<div class='text-muted small'>No reviews.</div>"; } ?>
        </div>
    </div>

    <?php elseif($view == 'earnings'): ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-white m-0">📊 Earnings Graph</h2>
            <p class="text-secondary small mt-1">Track your income over time</p>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row g-4 mb-4" id="earningStats">
        <div class="col-md-4">
            <div class="glass-card text-center">
                <div class="text-info small fw-bold text-uppercase">Total Bookings</div>
                <div class="stat-value mt-2" id="statBookings">-</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card text-center">
                <div class="text-success small fw-bold text-uppercase">Total Earned</div>
                <div class="stat-value mt-2" id="statTotal">-</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card text-center">
                <div class="text-warning small fw-bold text-uppercase">This Month</div>
                <div class="stat-value mt-2" id="statMonth">-</div>
            </div>
        </div>
    </div>

    <!-- Chart Card -->
    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h5 class="fw-bold m-0">Revenue Overview</h5>
            <div class="btn-group" role="group">
                <button onclick="loadChart('daily')"   id="btn-daily"   class="btn btn-sm btn-outline-info rounded-start-pill px-3">Daily</button>
                <button onclick="loadChart('weekly')"  id="btn-weekly"  class="btn btn-sm btn-info px-3">Weekly</button>
                <button onclick="loadChart('monthly')" id="btn-monthly" class="btn btn-sm btn-outline-info rounded-end-pill px-3">Monthly</button>
            </div>
        </div>
        <div style="position:relative; height:320px;">
            <canvas id="earningsChart"></canvas>
        </div>
    </div>

    <script>
    let chart = null;
    let activeType = 'weekly';

    function loadChart(type) {
        activeType = type;
        ['daily','weekly','monthly'].forEach(t => {
            const btn = document.getElementById('btn-' + t);
            btn.className = t === type
                ? 'btn btn-sm btn-info px-3' + (t==='daily' ? ' rounded-start-pill' : t==='monthly' ? ' rounded-end-pill' : '')
                : 'btn btn-sm btn-outline-info px-3' + (t==='daily' ? ' rounded-start-pill' : t==='monthly' ? ' rounded-end-pill' : '');
        });

        fetch('fetch_earnings.php?type=' + type)
            .then(r => r.json())
            .then(d => {
                // Update stats
                document.getElementById('statBookings').textContent = d.stats.total_bookings;
                document.getElementById('statTotal').textContent = '₹' + d.stats.total_earned.toLocaleString('en-IN');
                document.getElementById('statMonth').textContent = '₹' + d.stats.this_month.toLocaleString('en-IN');

                const ctx = document.getElementById('earningsChart').getContext('2d');
                if (chart) chart.destroy();

                const gradient = ctx.createLinearGradient(0, 0, 0, 320);
                gradient.addColorStop(0, 'rgba(56,189,248,0.4)');
                gradient.addColorStop(1, 'rgba(56,189,248,0.02)');

                chart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: d.labels,
                        datasets: [{
                            label: 'Earnings (₹)',
                            data: d.data,
                            backgroundColor: gradient,
                            borderColor: '#38bdf8',
                            borderWidth: 2,
                            borderRadius: 8,
                            borderSkipped: false,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: ctx => '₹' + ctx.parsed.y.toLocaleString('en-IN')
                                }
                            }
                        },
                        scales: {
                            x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8', font: { size: 11 } } },
                            y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#94a3b8', callback: v => '₹' + v } }
                        }
                    }
                });
            });
    }

    loadChart('weekly');
    </script>

    <?php elseif($view == 'payments'): ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-white">Payment Proofs</h2>
        <a href="provider_dashboard.php?view=dashboard" class="btn btn-outline-light btn-sm">Back</a>
    </div>

    <div class="glass-card">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle">
                <thead>
                    <tr class="text-secondary border-bottom border-secondary">
                        <th>USER</th>
                        <th>AMOUNT</th>
                        <th>SCREENSHOT</th>
                        <th>STATUS</th>
                        <th class="text-end">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $stmt = $conn->prepare("SELECT * FROM bookings WHERE provider_id = ? AND payment_ss != '' ORDER BY id DESC");
                    $stmt->bind_param("i", $provider_id);
                    $stmt->execute();
                    $pay_res = $stmt->get_result();
                    while($prow = $pay_res->fetch_assoc()): 
                        $ss_img = $prow['payment_ss'];
                    ?>
                    <tr>
                        <td>
                            <div class="fw-bold"><?php echo escape($prow['user_name']); ?></div>
                            <small class="text-secondary"><?php echo escape($prow['service_date']); ?></small>
                        </td>
                        <td class="text-info fw-bold"><?php echo escape($prow['service_price']); ?></td>
                        <td>
                            <a href="uploads/payments/<?php echo $ss_img; ?>" target="_blank">
                                <img src="uploads/payments/<?php echo $ss_img; ?>" class="ss-thumbnail" alt="SS">
                            </a>
                        </td>
                        <td>
                            <span class="status-pill <?php echo (strtolower($prow['payment_status']) == 'paid') ? 'status-paid' : 'status-pending'; ?>">
                                <?php echo $prow['payment_status'] ?? 'Pending'; ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <?php if(strtolower($prow['payment_status']) != 'paid'): ?>
                            <form method="POST">
                                <input type="hidden" name="booking_id" value="<?php echo $prow['id']; ?>">
                                <input type="hidden" name="update_status" value="1">
                                <button name="status_value" value="paid" class="btn btn-success btn-sm">Verify Payment</button>
                            </form>
                            <?php else: ?>
                                <i class="bi bi-patch-check-fill text-success"></i> Verified
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; 
                    if($pay_res->num_rows == 0) echo "<tr><td colspan='5' class='text-center py-4'>No payment screenshots found.</td></tr>"; 
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
    function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }
    
    // Location Modal Logic
    document.addEventListener("DOMContentLoaded", function() {
        <?php if(empty($provider_data['latitude'])): ?>
            var myModal = new bootstrap.Modal(document.getElementById('locationModal'));
            myModal.show();
        <?php endif; ?>
    });

    function getLocation() {
        if (navigator.geolocation) {
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Getting Location...';
            btn.disabled = true;
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    savePosition(position);
                },
                function(error) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    showError(error);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );
        } else {
            alert("❌ Your browser doesn't support location.\nPlease use Chrome, Firefox, or Safari.");
        }
    }

    function savePosition(position) {
        const lat = position.coords.latitude;
        const long = position.coords.longitude;

        const xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                if(this.responseText.trim() == "success") {
                    bootstrap.Modal.getInstance(document.getElementById('locationModal')).hide();
                    alert("✅ Location Linked Successfully!");
                } else {
                    alert("❌ Error: " + this.responseText);
                }
            }
        };
        xhttp.open("POST", "update_provider_location.php", true);
        xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        xhttp.send("lat=" + lat + "&long=" + long);
    }

    function showError(error) {
        let errorMsg = '';
        switch(error.code) {
            case error.PERMISSION_DENIED:
                errorMsg = `❌ Location Permission Denied!\n\n📱 Mobile: Settings → Apps → Browser → Permissions → Location → Allow\n\n💻 Desktop: Address bar me lock icon 🔒 → Location → Allow\n\nPhir page refresh karein.`;
                break;
            case error.POSITION_UNAVAILABLE:
                errorMsg = "Location information unavailable. GPS on karein.";
                break;
            case error.TIMEOUT:
                errorMsg = "Request timeout. Network check karein aur retry karein.";
                break;
            default:
                errorMsg = "Unknown error occurred: " + error.message;
        }
        alert(errorMsg);
    }
</script>
</body>
</html>