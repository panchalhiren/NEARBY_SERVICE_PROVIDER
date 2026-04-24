<?php
error_reporting(0);
ini_set('display_errors', 0);
ob_start(); 

include 'database.php';
include 'notification_helper.php';
session_start();

// --- 1. LIVE AJAX STATUS CHECKER ---
if (isset($_GET['check_status'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    // Payment screenshot bhi check karo
    $sql = "SELECT status, provider_id, payment_ss FROM bookings WHERE id = '$id'";
    $res = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($res);
    
    ob_end_clean(); 
    header('Content-Type: application/json');
    $status_val = ($row && $row['status']) ? $row['status'] : 'pending';
    $p_id = ($row && $row['provider_id']) ? $row['provider_id'] : '';
    $has_payment_ss = !empty($row['payment_ss']);
    
    echo json_encode([
        'status' => strtolower($status_val),
        'provider_id' => $p_id,
        'has_payment_ss' => $has_payment_ss
    ]);
    exit(); 
}

// --- 2. FETCH BOOKING BY ID OR LATEST ---
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($booking_id > 0) {
    // Specific booking fetch karo
    $stmt = $conn->prepare("SELECT b.*, p.name as provider_name FROM bookings b LEFT JOIN providers p ON b.provider_id = p.id WHERE b.id = ? LIMIT 1");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $booking = $res->fetch_assoc();
} else {
    // Latest booking fetch karo
    $sql = "SELECT b.*, p.name as provider_name 
            FROM bookings b 
            LEFT JOIN providers p ON b.provider_id = p.id 
            ORDER BY b.id DESC LIMIT 1";
    $res = mysqli_query($conn, $sql);
    $booking = mysqli_fetch_assoc($res);
}

if(!$booking) { die("No booking found."); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking Summary #<?php echo $booking['id']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/theme.css">
    <script src="assets/js/theme.js"></script>
    <style>
        body { background: #0b1120; color: white; font-family: 'Poppins', sans-serif; }
        .top-bar { background: rgba(30, 41, 59, 0.8); backdrop-filter: blur(10px); padding: 15px 0; position: sticky; top: 0; z-index: 1000; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .summary-card { background: rgba(30, 41, 59, 0.7); border: 1px solid rgba(255,255,255,0.1); border-radius: 24px; padding: 40px; margin-top: 20px; backdrop-filter: blur(10px); }
        .status-box { padding: 20px; border-radius: 15px; text-align: center; margin-bottom: 30px; transition: 0.5s; min-height: 140px; }
        .status-confirmed { color: #10b981; background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; }
        .status-pending { color: #fbbf24; background: rgba(251, 191, 36, 0.1); border: 1px solid #fbbf24; }
        .status-waiting { color: #38bdf8; background: rgba(56, 189, 248, 0.1); border: 1px solid #38bdf8; }
        .detail-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .btn-pay { background: linear-gradient(135deg, #38bdf8, #818cf8); color: white; border: none; padding: 15px; border-radius: 12px; font-weight: 800; width: 100%; text-decoration: none; display: none; text-align: center; margin-top: 25px; }

        /* Progress Tracker */
        .progress-tracker { display: flex; align-items: center; justify-content: space-between; margin: 25px 0; position: relative; }
        .progress-tracker::before { content: ''; position: absolute; top: 22px; left: 0; right: 0; height: 3px; background: rgba(255,255,255,0.1); z-index: 0; }
        .progress-line { position: absolute; top: 22px; left: 0; height: 3px; background: linear-gradient(90deg, #38bdf8, #10b981); z-index: 1; transition: width 0.6s ease; }
        .step { display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1; }
        .step-circle { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; border: 2px solid rgba(255,255,255,0.15); background: rgba(15,23,42,0.9); transition: all 0.4s ease; }
        .step-label { font-size: 10px; margin-top: 8px; color: rgba(255,255,255,0.4); text-align: center; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; transition: color 0.4s; }
        .step.done .step-circle { background: #10b981; border-color: #10b981; color: white; box-shadow: 0 0 15px rgba(16,185,129,0.5); }
        .step.done .step-label { color: #10b981; }
        .step.active .step-circle { background: #38bdf8; border-color: #38bdf8; color: white; box-shadow: 0 0 20px rgba(56,189,248,0.6); animation: pulse-step 1.5s infinite; }
        .step.active .step-label { color: #38bdf8; }
        @keyframes pulse-step { 0%,100% { box-shadow: 0 0 15px rgba(56,189,248,0.5); } 50% { box-shadow: 0 0 30px rgba(56,189,248,0.9); } }
    </style>
</head>
<body>

<!-- Top Bar -->
<div class="top-bar">
    <div class="container d-flex justify-content-between align-items-center">
        <h5 class="m-0 fw-bold"><i class="bi bi-receipt text-info me-2"></i>Order Tracking</h5>
        <button class="theme-toggle" id="themeToggleBtn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">☀️</button>
    </div>
</div>

<!-- Toast Notification Only (No Bell Icon) -->
<?php 
include_once 'notification_helper.php';
$is_user = isset($_SESSION['user_id']);
$unread_count = 0;
if ($is_user) {
    $unread_count = getUnreadCount($conn, $_SESSION['user_id'], null);
    $notifications = getNotifications($conn, $_SESSION['user_id'], null, 1);
}
?>
<style>
.toast-notification {
    position: fixed;
    top: 80px;
    right: 20px;
    background: linear-gradient(135deg, #1e3a8a, #3b82f6);
    color: white;
    padding: 15px 20px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    z-index: 10000;
    display: none;
    animation: slideInRight 0.5s ease;
    max-width: 350px;
    cursor: pointer;
}
.toast-notification.show { display: block; }
@keyframes slideInRight {
    from { transform: translateX(400px); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
.toast-notification .toast-title { font-weight: 700; font-size: 14px; margin-bottom: 5px; }
.toast-notification .toast-message { font-size: 13px; opacity: 0.9; }
.toast-notification .toast-close {
    position: absolute; top: 10px; right: 10px;
    background: rgba(255,255,255,0.2); border: none; color: white;
    width: 20px; height: 20px; border-radius: 50%; cursor: pointer;
    font-size: 12px; line-height: 1;
}
</style>
<div class="toast-notification" id="toastNotification" onclick="window.location.href='my_bookings.php'">
    <button class="toast-close" onclick="event.stopPropagation(); closeToast()">&times;</button>
    <div class="toast-title">🔔 New Notification!</div>
    <div class="toast-message">You have <span id="toastCount">0</span> unread notification(s). Click to view.</div>
</div>
<script>
let notificationShown = sessionStorage.getItem('orderNotificationShown');
function closeToast() {
    document.getElementById('toastNotification').classList.remove('show');
}
window.addEventListener('load', function() {
    const unreadCount = <?= $unread_count ?>;
    if (unreadCount > 0 && !notificationShown) {
        setTimeout(() => {
            const toast = document.getElementById('toastNotification');
            document.getElementById('toastCount').textContent = unreadCount;
            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 8000);
            sessionStorage.setItem('orderNotificationShown', 'true');
        }, 2000);
    }
});
</script>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <?php if(isset($_GET['upload']) && $_GET['upload'] == 'success'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="background: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #10b981; border-radius: 15px; margin-top: 20px;">
                <strong>✅ Success!</strong> Payment screenshot uploaded successfully! Waiting for provider verification...
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="filter: brightness(0) invert(1);"></button>
            </div>
            <?php endif; ?>
            
            <div class="summary-card shadow-lg">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-info">Live Order Status</h3>
                    <p class="text-white-50 small">Booking ID: #<span id="booking-id"><?php echo $booking['id']; ?></span></p>
                </div>

                <!-- Progress Tracker -->
                <div class="progress-tracker" id="progressTracker">
                    <div class="progress-line" id="progressLine" style="width:0%"></div>
                    <div class="step" id="step-pending">
                        <div class="step-circle"><i class="bi bi-clock"></i></div>
                        <div class="step-label">Pending</div>
                    </div>
                    <div class="step" id="step-confirmed">
                        <div class="step-circle"><i class="bi bi-check-circle"></i></div>
                        <div class="step-label">Accepted</div>
                    </div>
                    <div class="step" id="step-on_the_way">
                        <div class="step-circle"><i class="bi bi-bicycle"></i></div>
                        <div class="step-label">On the Way</div>
                    </div>
                    <div class="step" id="step-completed">
                        <div class="step-circle"><i class="bi bi-tools"></i></div>
                        <div class="step-label">Completed</div>
                    </div>
                    <div class="step" id="step-paid">
                        <div class="step-circle"><i class="bi bi-patch-check"></i></div>
                        <div class="step-label">Paid</div>
                    </div>
                </div>

                <div id="status-container" class="status-box status-pending">
                    <i id="status-icon" class="bi bi-clock-history fs-1"></i>
                    <h4 id="status-text" class="fw-bold mt-2">Connecting...</h4>
                    <p id="status-desc" class="small mb-0 opacity-75">Syncing status...</p>
                </div>

                <div class="mt-4">
                    <div class="detail-row"><span>Provider Name:</span> <span class="fw-bold"><?php echo $booking['provider_name'] ?: 'Finding...'; ?></span></div>
                    <div class="detail-row"><span>Date:</span> <span class="fw-bold"><?php echo $booking['service_date']; ?></span></div>
                    <div class="detail-row"><span>Slot:</span> <span class="fw-bold text-info"><?php echo $booking['time_slot']; ?></span></div>
                    <div class="detail-row"><span>Amount:</span> <span class="fw-bold text-success"><?php echo $booking['service_price']; ?></span></div>
                </div>

                <a href="payment_upload.php?id=<?php echo $booking['id']; ?>" id="pay-button" class="btn-pay">PAY NOW & UPLOAD SS</a>
                <a href="user_dashboard.php" class="btn btn-outline-light w-100 mt-4">BACK TO DASHBOARD</a>
            </div>
        </div>
    </div>
</div>

<script>
    // Check for new notifications every 5 seconds
    function checkNewNotifications() {
        <?php if(isset($_SESSION['user_id'])): ?>
        fetch('check_new_notifications.php?user_id=<?= $_SESSION['user_id'] ?>')
            .then(r => r.json())
            .then(data => {
                if(data.has_new) {
                    // Reload to show new notification
                    location.reload();
                }
            });
        <?php endif; ?>
    }
    setInterval(checkNewNotifications, 5000);
    
    const stepOrder = ['pending', 'confirmed', 'on_the_way', 'completed', 'paid'];
    const progressWidths = { pending: '0%', confirmed: '25%', on_the_way: '50%', completed: '75%', paid: '100%' };

    function updateProgressBar(s) {
        const idx = stepOrder.indexOf(s);
        stepOrder.forEach((step, i) => {
            const el = document.getElementById('step-' + step);
            if (!el) return;
            el.classList.remove('done', 'active');
            if (i < idx) el.classList.add('done');
            else if (i === idx) el.classList.add('active');
        });
        document.getElementById('progressLine').style.width = progressWidths[s] || '0%';
    }

    function updateStatus() {
        const bId = "<?php echo $booking['id']; ?>";
        fetch(`order_summary.php?id=${bId}&check_status=1&v=${Date.now()}`)
            .then(r => r.json())
            .then(data => {
                const s = data.status;
                const pId = data.provider_id;
                const hasPaymentSS = data.has_payment_ss;
                const container = document.getElementById('status-container');
                const text = document.getElementById('status-text');
                const desc = document.getElementById('status-desc');
                const icon = document.getElementById('status-icon');
                const payBtn = document.getElementById('pay-button');

                updateProgressBar(s);
                container.className = 'status-box ';

                if (s === 'confirmed') {
                    container.classList.add('status-confirmed');
                    text.innerText = "Booking Accepted!";
                    desc.innerText = "Provider will arrive on scheduled time";
                    icon.className = "bi bi-check-circle-fill fs-1";
                    payBtn.style.display = 'none';
                } else if (s === 'on_the_way') {
                    container.classList.add('status-waiting');
                    text.innerText = "Provider is On the Way! 🚴";
                    desc.innerText = "Get ready, provider is heading to you";
                    icon.className = "bi bi-bicycle fs-1";
                    payBtn.style.display = 'none';
                } else if (s === 'completed') {
                    container.classList.add('status-confirmed');
                    if (hasPaymentSS) {
                        text.innerText = "Payment SS Uploaded!";
                        desc.innerText = "Waiting for provider verification...";
                        icon.className = "bi bi-cloud-check-fill fs-1";
                        payBtn.style.display = 'none';
                    } else {
                        text.innerText = "Work Finished!";
                        desc.innerText = "Please upload payment screenshot";
                        icon.className = "bi bi-stars fs-1";
                        payBtn.style.display = 'block';
                    }
                } else if (s === 'paid') {
                    container.classList.add('status-confirmed');
                    text.innerText = "Payment Verified!";
                    desc.innerText = "Provider has confirmed your payment";
                    icon.className = "bi bi-patch-check-fill fs-1";
                    payBtn.style.display = 'none';
                    setTimeout(() => { window.location.href = `review.php?booking_id=${bId}&provider_id=${pId}`; }, 2000);
                } else {
                    container.classList.add('status-pending');
                    text.innerText = "Waiting for Provider...";
                    desc.innerText = "Your booking is being processed";
                    icon.className = "bi bi-clock-history fs-1";
                    payBtn.style.display = 'none';
                }
            })
            .catch(e => console.log("Updating..."));
    }
    setInterval(updateStatus, 2000);
    updateStatus();
</script>
</body>
</html>