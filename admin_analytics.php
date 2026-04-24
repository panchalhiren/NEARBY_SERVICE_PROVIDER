<?php
require_once 'config.php';
session_start();
include 'database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$type = $_GET['type'] ?? 'revenue';

if ($type === 'revenue') {
    // Monthly revenue - last 12 months
    $res = $conn->query("SELECT DATE_FORMAT(service_date,'%Y-%m') as mon,
        SUM(CAST(REPLACE(REPLACE(REPLACE(service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2))) as total
        FROM bookings WHERE status='paid' OR payment_status='paid'
        GROUP BY mon ORDER BY mon ASC
        LIMIT 12");
    $map = [];
    while ($r = $res->fetch_assoc()) $map[$r['mon']] = (float)$r['total'];

    $labels = []; $data = [];
    for ($i = 11; $i >= 0; $i--) {
        $key = date('Y-m', strtotime("-$i months"));
        $labels[] = date('M Y', strtotime($key . '-01'));
        $data[] = $map[$key] ?? 0;
    }
    echo json_encode(['labels' => $labels, 'data' => $data]);

} elseif ($type === 'status') {
    // Booking status breakdown
    $res = $conn->query("SELECT status, COUNT(*) as cnt FROM bookings GROUP BY status");
    $labels = []; $data = []; $colors = [];
    $colorMap = [
        'pending'    => '#fbbf24',
        'confirmed'  => '#10b981',
        'on_the_way' => '#38bdf8',
        'completed'  => '#a855f7',
        'paid'       => '#22c55e',
        'cancelled'  => '#ef4444',
    ];
    while ($r = $res->fetch_assoc()) {
        $labels[] = ucfirst($r['status']);
        $data[]   = (int)$r['cnt'];
        $colors[] = $colorMap[$r['status']] ?? '#64748b';
    }
    echo json_encode(['labels' => $labels, 'data' => $data, 'colors' => $colors]);

} elseif ($type === 'top_providers') {
    // Top 5 providers by earnings
    $res = $conn->query("SELECT p.name,
        SUM(CAST(REPLACE(REPLACE(REPLACE(b.service_price,'&#39;',''),'₹',''),' ','') AS DECIMAL(10,2))) as earned,
        COUNT(*) as bookings
        FROM bookings b JOIN providers p ON b.provider_id = p.id
        WHERE b.status='paid' OR b.payment_status='paid'
        GROUP BY b.provider_id ORDER BY earned DESC LIMIT 5");
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    echo json_encode($rows);

} elseif ($type === 'growth') {
    // New users + providers last 6 months
    $users = $conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') as mon, COUNT(*) as cnt
        FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 5 MONTH)
        GROUP BY mon ORDER BY mon ASC");
    $providers = $conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') as mon, COUNT(*) as cnt
        FROM providers WHERE created_at >= DATE_SUB(NOW(), INTERVAL 5 MONTH)
        GROUP BY mon ORDER BY mon ASC");

    $uMap = []; $pMap = [];
    while ($r = $users->fetch_assoc())     $uMap[$r['mon']] = (int)$r['cnt'];
    while ($r = $providers->fetch_assoc()) $pMap[$r['mon']] = (int)$r['cnt'];

    $labels = []; $uData = []; $pData = [];
    for ($i = 5; $i >= 0; $i--) {
        $key = date('Y-m', strtotime("-$i months"));
        $labels[] = date('M Y', strtotime($key . '-01'));
        $uData[]  = $uMap[$key] ?? 0;
        $pData[]  = $pMap[$key] ?? 0;
    }
    echo json_encode(['labels' => $labels, 'users' => $uData, 'providers' => $pData]);
}
