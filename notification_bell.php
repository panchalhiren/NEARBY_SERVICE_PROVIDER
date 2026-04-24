<?php
// Include this file in your navbar
include_once 'notification_helper.php';

$is_user = isset($_SESSION['user_id']);
$is_provider = isset($_SESSION['provider_id']);

$unread_count = 0;
$notifications = [];

if ($is_user) {
    $unread_count = getUnreadCount($conn, $_SESSION['user_id'], null);
    $notifications = getNotifications($conn, $_SESSION['user_id'], null, 5);
} elseif ($is_provider) {
    $unread_count = getUnreadCount($conn, null, $_SESSION['provider_id']);
    $notifications = getNotifications($conn, null, $_SESSION['provider_id'], 5);
}
?>

<style>
.notification-bell {
    position: relative;
    cursor: pointer;
    font-size: 20px;
    color: white;
    margin-right: 20px;
}

.notification-bell.has-unread {
    animation: bellShake 2s ease-in-out infinite;
}

@keyframes bellShake {
    0%, 100% { transform: rotate(0deg); }
    10%, 30% { transform: rotate(-15deg); }
    20%, 40% { transform: rotate(15deg); }
}

.notification-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #ef4444;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
    50% { transform: scale(1.1); box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
}

.notification-dropdown {
    position: fixed;
    top: 70px;
    right: 50%;
    transform: translateX(50%);
    width: 90%;
    max-width: 400px;
    max-height: 500px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    display: none;
    z-index: 9999;
    overflow: hidden;
}

@media (min-width: 768px) {
    .notification-dropdown {
        right: 20px;
        transform: none;
    }
}

.notification-dropdown.show {
    display: block;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.notification-header {
    background: linear-gradient(135deg, #1e3a8a, #3b82f6);
    color: white;
    padding: 15px 20px;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.notification-list {
    max-height: 400px;
    overflow-y: auto;
}

.notification-item {
    padding: 15px 20px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: 0.2s;
}

.notification-item:hover {
    background: #f8fafc;
}

.notification-item.unread {
    background: #eff6ff;
    border-left: 4px solid #3b82f6;
}

.notification-title {
    font-weight: 600;
    color: #1e293b;
    font-size: 14px;
    margin-bottom: 5px;
}

.notification-message {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 5px;
}

.notification-time {
    font-size: 11px;
    color: #94a3b8;
}

.notification-empty {
    padding: 40px 20px;
    text-align: center;
    color: #94a3b8;
}

.mark-all-read {
    color: #fde047;
    font-size: 12px;
    cursor: pointer;
    text-decoration: none;
}

.mark-all-read:hover {
    text-decoration: underline;
}

/* Toast Notification */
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

.toast-notification.show {
    display: block;
}

@keyframes slideInRight {
    from { transform: translateX(400px); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

.toast-notification .toast-title {
    font-weight: 700;
    font-size: 14px;
    margin-bottom: 5px;
}

.toast-notification .toast-message {
    font-size: 13px;
    opacity: 0.9;
}

.toast-notification .toast-close {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(255,255,255,0.2);
    border: none;
    color: white;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 12px;
    line-height: 1;
}
</style>

<!-- Notification Bell Icon -->
<div class="notification-bell <?= $unread_count > 0 ? 'has-unread' : '' ?>" onclick="toggleNotifications()">
    <i class="bi bi-bell-fill"></i>
    <?php if ($unread_count > 0): ?>
        <span class="notification-badge"><?= $unread_count > 9 ? '9+' : $unread_count ?></span>
    <?php endif; ?>
</div>

<!-- Notification Dropdown -->
<div class="notification-dropdown" id="notificationDropdown">
    <div class="notification-header">
        <span>Notifications</span>
        <?php if ($unread_count > 0): ?>
            <a href="mark_all_read.php" class="mark-all-read">Mark all read</a>
        <?php endif; ?>
    </div>
    
    <div class="notification-list">
        <?php if (empty($notifications)): ?>
            <div class="notification-empty">
                <i class="bi bi-bell-slash fa-2x mb-3"></i>
                <p>No notifications yet</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="notification-item <?= $notif['is_read'] == 0 ? 'unread' : '' ?>" 
                     onclick="markRead(<?= $notif['id'] ?>, <?= $notif['booking_id'] ?? 'null' ?>)">
                    <div class="notification-title"><?= htmlspecialchars($notif['title']) ?></div>
                    <div class="notification-message"><?= htmlspecialchars($notif['message']) ?></div>
                    <div class="notification-time">
                        <i class="bi bi-clock"></i> <?= timeAgo($notif['created_at']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <?php if (!empty($notifications)): ?>
        <div style="padding: 10px 20px; text-align: center; border-top: 1px solid #f1f5f9;">
            <a href="all_notifications.php" style="color: #3b82f6; font-size: 13px; text-decoration: none; font-weight: 600;">
                View All Notifications
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Toast Notification -->
<div class="toast-notification" id="toastNotification" onclick="toggleNotifications()">
    <button class="toast-close" onclick="event.stopPropagation(); closeToast()">&times;</button>
    <div class="toast-title">🔔 New Notification!</div>
    <div class="toast-message">You have <span id="toastCount">0</span> unread notification(s). Click to view.</div>
</div>

<script>
let notificationShown = sessionStorage.getItem('notificationShown');

function toggleNotifications() {
    const dropdown = document.getElementById('notificationDropdown');
    dropdown.classList.toggle('show');
    sessionStorage.setItem('notificationShown', 'true');
    closeToast();
}

function closeToast() {
    const toast = document.getElementById('toastNotification');
    toast.classList.remove('show');
}

// Auto show toast notification if unread and not shown before
window.addEventListener('load', function() {
    const unreadCount = <?= $unread_count ?>;
    if (unreadCount > 0 && !notificationShown) {
        setTimeout(() => {
            const toast = document.getElementById('toastNotification');
            document.getElementById('toastCount').textContent = unreadCount;
            toast.classList.add('show');
            
            // Auto hide after 8 seconds
            setTimeout(() => {
                toast.classList.remove('show');
            }, 8000);
            
            sessionStorage.setItem('notificationShown', 'true');
        }, 2000);
    }
});

function markRead(notifId, bookingId) {
    fetch('mark_notification_read.php?id=' + notifId)
        .then(() => {
            if (bookingId) {
                <?php if($is_provider): ?>
                window.location.href = 'provider_order.php';
                <?php else: ?>
                window.location.href = 'my_bookings.php';
                <?php endif; ?>
            } else {
                location.reload();
            }
        });
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const bell = document.querySelector('.notification-bell');
    const dropdown = document.getElementById('notificationDropdown');
    
    if (!bell.contains(event.target) && !dropdown.contains(event.target)) {
        dropdown.classList.remove('show');
    }
});
</script>

<?php
// Time ago function with proper formatting
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 0) return 'Just now'; // Future time protection
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' min' . ($mins > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    }
    
    return date('M d, Y', $time);
}
?>
