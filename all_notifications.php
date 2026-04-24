<?php
session_start();
require_once 'database.php';
require_once 'notification_helper.php';

if (!isset($_SESSION['user_id']) && !isset($_SESSION['provider_id'])) {
    header("Location: login.php");
    exit;
}

$is_user = isset($_SESSION['user_id']);
$notifications = [];

if ($is_user) {
    $notifications = getNotifications($conn, $_SESSION['user_id'], null, 50);
} else {
    $notifications = getNotifications($conn, null, $_SESSION['provider_id'], 50);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Notifications - Nearby Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
        .orb1 { width: 350px; height: 350px; background: #38bdf8; top: -100px; right: -100px; }
        .orb2 { width: 300px; height: 300px; background: #a855f7; bottom: -100px; left: -100px; animation-delay: 7s; }
        @keyframes float { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(30px, -30px); } }
        
        .content-wrapper { position: relative; z-index: 10; max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { display: flex; align-items: center; gap: 15px; margin-bottom: 30px; }
        .header a { color: white; font-size: 24px; text-decoration: none; }
        .header h2 { margin: 0; font-weight: 700; font-size: 28px; }
        
        .page-banner { 
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.2), rgba(59, 130, 246, 0.2)); 
            backdrop-filter: blur(20px); 
            border-radius: 25px; 
            padding: 30px; 
            margin-bottom: 30px;
            border: 1px solid rgba(56, 189, 248, 0.3);
            text-align: center;
        }
        .page-banner h3 { font-size: 24px; font-weight: 700; margin-bottom: 8px; }
        .page-banner p { color: #94a3b8; margin: 0; font-size: 14px; }
        
        .notification-card { 
            background: rgba(255, 255, 255, 0.05); 
            backdrop-filter: blur(20px); 
            border-radius: 20px; 
            padding: 20px; 
            margin-bottom: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s;
            display: flex;
            align-items: start;
            gap: 15px;
        }
        .notification-card:hover { 
            background: rgba(255, 255, 255, 0.08); 
            border-color: rgba(56, 189, 248, 0.3);
            transform: translateX(5px);
        }
        .notification-card.unread { 
            border-left: 4px solid #38bdf8; 
            background: rgba(56, 189, 248, 0.08);
        }
        
        .notif-icon { 
            width: 50px; 
            height: 50px; 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 22px;
            flex-shrink: 0;
        }
        .icon-booking { background: rgba(56, 189, 248, 0.2); color: #38bdf8; }
        .icon-payment { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .icon-status { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .icon-approved { background: rgba(34, 197, 94, 0.2); color: #22c55e; }
        
        .notif-content { flex: 1; }
        .notif-title { font-size: 16px; font-weight: 600; margin-bottom: 5px; color: white; }
        .notif-message { font-size: 14px; color: #94a3b8; margin-bottom: 8px; line-height: 1.5; }
        .notif-time { font-size: 12px; color: #64748b; }
        .notif-time i { margin-right: 5px; }
        
        .btn-view { 
            background: rgba(56, 189, 248, 0.2); 
            border: 1px solid rgba(56, 189, 248, 0.3); 
            color: #38bdf8; 
            padding: 8px 16px; 
            border-radius: 10px; 
            text-decoration: none; 
            font-size: 13px; 
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
        }
        .btn-view:hover { background: rgba(56, 189, 248, 0.3); color: white; }
        
        .empty-state { 
            text-align: center; 
            padding: 80px 20px; 
            background: rgba(255, 255, 255, 0.03); 
            border-radius: 25px; 
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .empty-state i { font-size: 64px; color: #475569; margin-bottom: 20px; }
        .empty-state h4 { font-size: 22px; font-weight: 700; margin-bottom: 10px; }
        .empty-state p { color: #94a3b8; margin-bottom: 25px; }
        
        .btn-back { 
            background: linear-gradient(135deg, #38bdf8, #3b82f6); 
            border: none; 
            border-radius: 12px; 
            padding: 12px 30px; 
            color: white; 
            font-weight: 600; 
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            box-shadow: 0 10px 30px rgba(56, 189, 248, 0.3);
        }
        .btn-back:hover { transform: translateY(-2px); box-shadow: 0 15px 40px rgba(56, 189, 248, 0.4); color: white; }
    </style>
</head>
<body>
<div class="orb orb1"></div>
<div class="orb orb2"></div>

<div class="content-wrapper">
    <div class="header">
        <a href="<?= $is_user ? 'user_dashboard.php' : 'provider_dashboard.php' ?>"><i class="bi bi-arrow-left"></i></a>
        <h2>Notifications</h2>
    </div>

    <div class="page-banner">
        <h3><i class="bi bi-bell-fill me-2"></i>All Notifications</h3>
        <p>Stay updated with all your activities and bookings</p>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="empty-state">
            <i class="bi bi-bell-slash"></i>
            <h4>No Notifications Yet</h4>
            <p>You're all caught up! Check back later for updates.</p>
            <a href="<?= $is_user ? 'user_dashboard.php' : 'provider_dashboard.php' ?>" class="btn-back">
                <i class="bi bi-house me-2"></i>Back to Dashboard
            </a>
        </div>
    <?php else: ?>
        <?php foreach ($notifications as $notif): 
            $icon_class = 'icon-booking';
            $icon = 'bi-calendar-check';
            
            $type = htmlspecialchars($notif['type'], ENT_QUOTES, 'UTF-8');
            if ($type == 'payment_received') {
                $icon_class = 'icon-payment';
                $icon = 'bi-cash-coin';
            } elseif ($type == 'provider_approved') {
                $icon_class = 'icon-approved';
                $icon = 'bi-check-circle-fill';
            } elseif (strpos($type, 'completed') !== false) {
                $icon_class = 'icon-status';
                $icon = 'bi-check-all';
            }
        ?>
            <div class="notification-card <?= $notif['is_read'] == 0 ? 'unread' : '' ?>">
                <div class="notif-icon <?= $icon_class ?>">
                    <i class="bi <?= $icon ?>"></i>
                </div>
                <div class="notif-content">
                    <div class="notif-title"><?= htmlspecialchars($notif['title']) ?></div>
                    <div class="notif-message"><?= htmlspecialchars($notif['message']) ?></div>
                    <div class="notif-time">
                        <i class="bi bi-clock"></i><?= timeAgo($notif['created_at']) ?>
                    </div>
                </div>
                <?php if ($notif['booking_id']): ?>
                    <a href="order_summary.php?id=<?= intval($notif['booking_id']) ?>" class="btn-view">View</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <div class="text-center mt-4">
            <a href="<?= $is_user ? 'user_dashboard.php' : 'provider_dashboard.php' ?>" class="btn-back">
                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
            </a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>

<?php
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', $time);
}
?>