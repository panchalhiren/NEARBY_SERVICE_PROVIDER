<?php
require_once 'config.php';
session_start();
include 'database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['provider_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$provider_id = (int)$_SESSION['provider_id'];
$type = $_GET['type'] ?? 'weekly';

// Debug mode - check raw data
if (isset($_GET['debug'])) {
    $stmt = $conn->prepare("SELECT id, service_date, service_price, status, payment_status FROM bookings WHERE provider_id = ? ORDER BY id DESC LIMIT 10");
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['provider_id' => $provider_id, 'bookings' => $rows]);
    exit();
}

if ($type === 'daily') {
    $sql = "SELECT DATE(service_date) as label, SUM(CAST(REPLACE(REPLACE(REPLACE(service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2))) as total
            FROM bookings
            WHERE provider_id = ? AND (status='paid' OR payment_status='paid')
              AND service_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
            GROUP BY DATE(service_date)
            ORDER BY DATE(service_date) ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $res = $stmt->get_result();

    // Fill missing days with 0
    $map = [];
    while ($row = $res->fetch_assoc()) $map[$row['label']] = (float)$row['total'];

    $labels = []; $data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('D d', strtotime($date));
        $data[] = $map[$date] ?? 0;
    }

} elseif ($type === 'monthly') {
    $sql = "SELECT DATE_FORMAT(service_date, '%Y-%m') as label, SUM(CAST(REPLACE(REPLACE(REPLACE(service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2))) as total
            FROM bookings
            WHERE provider_id = ? AND (status='paid' OR payment_status='paid')
              AND service_date >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH)
            GROUP BY DATE_FORMAT(service_date, '%Y-%m')
            ORDER BY label ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $map = [];
    while ($row = $res->fetch_assoc()) $map[$row['label']] = (float)$row['total'];

    $labels = []; $data = [];
    for ($i = 11; $i >= 0; $i--) {
        $key = date('Y-m', strtotime("-$i months"));
        $labels[] = date('M Y', strtotime($key . '-01'));
        $data[] = $map[$key] ?? 0;
    }

} else {
    $sql = "SELECT YEARWEEK(service_date, 1) as yw, SUM(CAST(REPLACE(REPLACE(REPLACE(service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2))) as total
            FROM bookings
            WHERE provider_id = ? AND (status='paid' OR payment_status='paid')
              AND service_date >= DATE_SUB(CURDATE(), INTERVAL 7 WEEK)
            GROUP BY YEARWEEK(service_date, 1)
            ORDER BY yw ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $provider_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $map = [];
    while ($row = $res->fetch_assoc()) $map[$row['yw']] = (float)$row['total'];

    $labels = []; $data = [];
    for ($i = 7; $i >= 0; $i--) {
        $yw = date('oW', strtotime("-$i weeks"));
        $weekStart = date('d M', strtotime("-$i weeks monday"));
        $labels[] = 'Wk ' . $weekStart;
        $data[] = $map[$yw] ?? 0;
    }
}

// Summary stats
$stmt2 = $conn->prepare("SELECT 
    COUNT(*) as total_bookings,
    SUM(CASE WHEN status='paid' OR payment_status='paid' THEN CAST(REPLACE(REPLACE(REPLACE(service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2)) ELSE 0 END) as total_earned,
    SUM(CASE WHEN MONTH(service_date)=MONTH(CURDATE()) AND YEAR(service_date)=YEAR(CURDATE()) AND (status='paid' OR payment_status='paid') THEN CAST(REPLACE(REPLACE(REPLACE(service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2)) ELSE 0 END) as this_month
    FROM bookings WHERE provider_id = ?");
$stmt2->bind_param("i", $provider_id);
$stmt2->execute();
$stats = $stmt2->get_result()->fetch_assoc();

echo json_encode([
    'labels' => $labels,
    'data'   => $data,
    'stats'  => [
        'total_bookings' => (int)$stats['total_bookings'],
        'total_earned'   => (float)($stats['total_earned'] ?? 0),
        'this_month'     => (float)($stats['this_month'] ?? 0),
    ]
]);
