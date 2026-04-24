<?php
session_start();
include 'database.php';

if(!isset($_SESSION['provider_id'])){
    header("Location: login.php");
    exit(0);
}

$provider_id = $_SESSION['provider_id'];

if(isset($_GET['id']) && isset($_GET['update_status'])){
    $b_id = (int)$_GET['id'];
    $new_status = $_GET['update_status'];
    
    if($new_status == 'paid'){
        $stmt = $conn->prepare("SELECT payment_ss FROM bookings WHERE id = ?");
        $stmt->bind_param("i", $b_id);
        $stmt->execute();
        $ss_data = $stmt->get_result()->fetch_assoc();
        
        if(empty($ss_data['payment_ss'])){
            echo "<script>alert('User has not uploaded payment screenshot yet!'); window.location.href='provider_order.php';</script>";
            exit();
        }
    }

    $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ? AND provider_id = ?");
    $stmt->bind_param("sii", $new_status, $b_id, $provider_id);
    $stmt->execute();
    header("Location: provider_order.php");
    exit();
}

$stmt = $conn->prepare("SELECT * FROM bookings WHERE provider_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $provider_id);
$stmt->execute();
$orders_res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Provider Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); 
            color: white; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }
        .orb { position: fixed; border-radius: 50%; filter: blur(80px); opacity: 0.2; animation: float 20s infinite; z-index: 0; }
        .orb1 { width: 400px; height: 400px; background: #38bdf8; top: -100px; right: -100px; }
        .orb2 { width: 350px; height: 350px; background: #a855f7; bottom: -100px; left: -100px; animation-delay: 7s; }
        @keyframes float { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(30px, -30px); } }
        
        .content-wrapper { position: relative; z-index: 10; }
        .header { 
            background: rgba(30, 41, 59, 0.6); 
            backdrop-filter: blur(20px); 
            border-bottom: 1px solid rgba(255,255,255,0.1); 
            padding: 20px 0; 
            position: sticky; 
            top: 0; 
            z-index: 100;
            margin-bottom: 30px;
        }
        .header-content { display: flex; justify-content: space-between; align-items: center; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        .header h4 { margin: 0; font-weight: 700; font-size: 24px; }
        .badge-count { 
            background: linear-gradient(135deg, #38bdf8, #3b82f6); 
            padding: 8px 20px; 
            border-radius: 12px; 
            font-weight: 700;
            box-shadow: 0 5px 15px rgba(56, 189, 248, 0.3);
        }
        
        .orders-container { max-width: 1200px; margin: 0 auto; padding: 0 20px 80px; }
        .order-card { 
            background: rgba(255, 255, 255, 0.05); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255,255,255,0.1); 
            border-radius: 25px; 
            padding: 25px; 
            transition: all 0.3s; 
            margin-bottom: 20px;
        }
        .order-card:hover { 
            transform: translateY(-5px); 
            background: rgba(255, 255, 255, 0.08); 
            border-color: rgba(56, 189, 248, 0.5);
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
        }
        
        .order-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px; }
        .booking-id { font-size: 20px; font-weight: 700; color: #38bdf8; }
        .booking-label { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }
        
        .status-pill { 
            font-size: 11px; 
            font-weight: 700; 
            text-transform: uppercase; 
            padding: 6px 14px; 
            border-radius: 20px; 
            letter-spacing: 0.5px;
        }
        .status-pending { background: rgba(251, 191, 36, 0.2); color: #fbbf24; border: 1px solid rgba(251, 191, 36, 0.4); }
        .status-confirmed { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.4); }
        .status-on_the_way { background: rgba(56, 189, 248, 0.2); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4); }
        .status-completed { background: rgba(168, 85, 247, 0.2); color: #a855f7; border: 1px solid rgba(168, 85, 247, 0.4); }
        .status-paid { background: rgba(56, 189, 248, 0.2); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4); }
        .status-cancelled { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); }
        
        .info-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px; }
        .info-item { }
        .info-label { color: #94a3b8; font-size: 12px; text-transform: uppercase; font-weight: 600; margin-bottom: 5px; }
        .info-value { color: white; font-size: 15px; font-weight: 500; }
        .info-address { grid-column: span 2; }
        .price-value { color: #10b981; font-size: 20px; font-weight: 700; }
        
        .divider { height: 1px; background: rgba(255, 255, 255, 0.1); margin: 20px 0; }
        
        .actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn-action { 
            border-radius: 12px; 
            font-weight: 600; 
            font-size: 14px; 
            padding: 12px 24px; 
            transition: all 0.3s;
            border: none;
        }
        .btn-accept { background: linear-gradient(135deg, #10b981, #059669); color: white; box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3); }
        .btn-accept:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4); }
        .btn-reject { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); }
        .btn-reject:hover { background: rgba(239, 68, 68, 0.3); }
        .btn-onway { background: linear-gradient(135deg, #38bdf8, #3b82f6); color: white; box-shadow: 0 5px 15px rgba(56, 189, 248, 0.3); }
        .btn-onway:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(56, 189, 248, 0.4); }
        .btn-complete { background: linear-gradient(135deg, #38bdf8, #3b82f6); color: white; box-shadow: 0 5px 15px rgba(56, 189, 248, 0.3); }
        .btn-complete:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(56, 189, 248, 0.4); }
        .btn-view { background: rgba(56, 189, 248, 0.2); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); }
        .btn-view:hover { background: rgba(56, 189, 248, 0.3); }
        
        .waiting-text { color: #fbbf24; font-size: 13px; padding: 10px 0; }
        .waiting-text i { margin-right: 8px; }
        
        .empty-state { 
            text-align: center; 
            padding: 80px 20px; 
            background: rgba(255, 255, 255, 0.03); 
            border-radius: 25px; 
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .empty-state i { font-size: 64px; color: #475569; margin-bottom: 20px; }
        .empty-state h4 { font-size: 22px; font-weight: 700; margin-bottom: 10px; }
        .empty-state p { color: #94a3b8; }
    </style>
</head>
<body>
<div class="orb orb1"></div>
<div class="orb orb2"></div>

<div class="content-wrapper">
    <div class="header">
        <div class="header-content">
            <h4><i class="bi bi-box-seam me-2"></i>My Orders</h4>
            <span class="badge-count">Total: <?php echo mysqli_num_rows($orders_res); ?></span>
        </div>
    </div>

    <div class="orders-container">
        <?php if(mysqli_num_rows($orders_res) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($orders_res)): 
                $status = strtolower($row['status']);
                $pill_class = "status-" . $status;
            ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <div class="booking-label">Booking ID</div>
                            <div class="booking-id">#BK-<?php echo $row['id']; ?></div>
                        </div>
                        <span class="status-pill <?php echo $pill_class; ?>"><?php echo $status; ?></span>
                    </div>

                    <div class="info-row">
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-person me-1"></i>Customer Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($row['user_name']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-telephone me-1"></i>Phone</div>
                            <div class="info-value"><?php echo htmlspecialchars($row['user_phone']); ?></div>
                        </div>
                        <div class="info-item info-address">
                            <div class="info-label"><i class="bi bi-geo-alt me-1"></i>Service Address</div>
                            <div class="info-value"><?php echo htmlspecialchars($row['user_address']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-calendar me-1"></i>Date & Time</div>
                            <div class="info-value"><?php echo date('d M Y', strtotime($row['booking_date'])); ?> • <?php echo $row['booking_time']; ?></div>
                        </div>
                        <div class="info-item text-end">
                            <div class="info-label">Amount</div>
                            <div class="price-value">₹<?php echo $row['service_price']; ?></div>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <div class="actions">
                        <?php if($status == 'pending'): ?>
                            <a href="?id=<?php echo $row['id']; ?>&update_status=confirmed" class="btn-action btn-accept">
                                <i class="bi bi-check-circle me-1"></i>Accept Order
                            </a>
                            <a href="?id=<?php echo $row['id']; ?>&update_status=cancelled" class="btn-action btn-reject">
                                <i class="bi bi-x-circle me-1"></i>Reject
                            </a>

                        <?php elseif($status == 'confirmed'): ?>
                            <a href="?id=<?php echo $row['id']; ?>&update_status=on_the_way" class="btn-action btn-onway">
                                <i class="bi bi-bicycle me-1"></i>On the Way
                            </a>

                        <?php elseif($status == 'on_the_way'): ?>
                            <a href="?id=<?php echo $row['id']; ?>&update_status=completed" class="btn-action btn-complete">
                                <i class="bi bi-check-all me-1"></i>Mark as Completed
                            </a>

                        <?php elseif($status == 'completed'): ?>
                            <div class="waiting-text">
                                <i class="bi bi-hourglass-split"></i>Waiting for customer payment...
                            </div>

                        <?php elseif($status == 'paid'): ?>
                            <button class="btn-action btn-complete" disabled>
                                <i class="bi bi-patch-check-fill me-1"></i>Payment Received
                            </button>
                            <?php if(!empty($row['payment_ss'])): ?>
                                <a href="uploads/payments/<?php echo $row['payment_ss']; ?>" target="_blank" class="btn-action btn-view">
                                    <i class="bi bi-image me-1"></i>View Screenshot
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h4>No Orders Yet</h4>
                <p>You haven't received any orders yet. Keep your profile updated!</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>