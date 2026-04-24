<?php
require_once 'config.php';
session_start();
include 'database.php';

// Security: Only Admin Access
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    http_response_code(403);
    header("Location: login.php");
    exit();
}

$admin_id = (int)$_SESSION['user_id'];

// --- 1. ACTIONS LOGIC (DELETION & BLOCKING) ---
if(isset($_GET['delete'])){
    if (!validateCSRFToken($_GET['csrf_token'] ?? '')) { http_response_code(403); die("Invalid request."); }
    $id = (int)$_GET['delete'];
    $type = $_GET['type'];
    
    if($type == 'provider') {
        $stmt = $conn->prepare("DELETE FROM providers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } elseif($type == 'user') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } elseif($type == 'cat') {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: admin_dashboard.php");
    exit();
}

if(isset($_GET['block'])){
    if (!validateCSRFToken($_GET['csrf_token'] ?? '')) { http_response_code(403); die("Invalid request."); }
    $id = (int)$_GET['block'];
    $st = (int)$_GET['status']; 
    $type = $_GET['type'];
    $table = ($type == 'provider') ? 'providers' : 'users';
    
    $stmt = $conn->prepare("UPDATE $table SET status = ? WHERE id = ?");
    $stmt->bind_param("ii", $st, $id);
    $stmt->execute();
    
    header("Location: admin_dashboard.php");
    exit();
}

// --- 2. NEW ACTION: PROVIDER APPROVAL ---
if(isset($_GET['approve_id'])){
    if (!validateCSRFToken($_GET['csrf_token'] ?? '')) { http_response_code(403); die("Invalid request."); }
    $pid = (int)$_GET['approve_id'];
    $stmt = $conn->prepare("UPDATE providers SET is_approved = 1 WHERE id = ?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    header("Location: admin_dashboard.php");
    exit();
}

// --- 3. NEW ACTION: ADD CATEGORY ---
if(isset($_POST['add_category'])){
    $cat_name = trim($_POST['cat_name']);
    if(!empty($cat_name)) {
        $stmt = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
        $stmt->bind_param("s", $cat_name);
        $stmt->execute();
    }
    header("Location: admin_dashboard.php");
    exit();
}

// --- STATS FETCHING using prepared statements ---
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE id != ?");
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$u_count = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM providers WHERE is_approved = 1");
$stmt->execute();
$p_count = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT COUNT(*) as count FROM providers WHERE is_approved = 0");
$stmt->execute();
$pending_p = $stmt->get_result()->fetch_assoc()['count'];

$stmt = $conn->prepare("SELECT SUM(CAST(REPLACE(REPLACE(REPLACE(service_price, '&#39;', ''), '₹', ''), ' ', '') AS DECIMAL(10,2))) as total FROM bookings WHERE status='paid' OR payment_status='paid'");
$stmt->execute();
$total_earnings = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$csrf = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finder HQ | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <style>
        :root { --accent: #00d2ff; --bg-deep: #020617; --card-dark: #0f172a; --sidebar-w: 260px; }
        body { background: var(--bg-deep) !important; color: #e2e8f0 !important; font-family: 'Plus Jakarta Sans', sans-serif; overflow-x: hidden; }
        .sidebar { width: var(--sidebar-w); height: 100vh; background: var(--card-dark); position: fixed; left: 0; top: 0; border-right: 1px solid #1e293b; padding: 20px; z-index: 1000; }
        .main-content { margin-left: var(--sidebar-w); padding: 40px; }
        .nav-link { color: #94a3b8; padding: 12px 15px; border-radius: 12px; margin-bottom: 5px; transition: 0.3s; display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .nav-link:hover, .nav-link.active { background: rgba(0, 210, 255, 0.1); color: var(--accent); }
        .stat-box { background: var(--card-dark); border: 1px solid #1e293b; border-radius: 20px; padding: 24px; position: relative; }
        .data-card { background: var(--card-dark); border-radius: 24px; border: 1px solid #1e293b; padding: 25px; margin-bottom: 30px; }
        .table { --bs-table-bg: transparent; color: #e2e8f0; }
        .table thead th { background: #1e293b; color: var(--accent); font-size: 11px; text-transform: uppercase; padding: 15px; border: none; }
        .action-btn { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid #334155; color: #94a3b8; text-decoration: none; transition: 0.2s; }
        .action-btn:hover { border-color: var(--accent); background: rgba(0, 210, 255, 0.05); color: var(--accent); }
        .section-title { border-left: 4px solid var(--accent); padding-left: 15px; margin-bottom: 25px; font-weight: 800; }
        .live-dot { height: 8px; width: 8px; background-color: #22c55e; border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); } 70% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); } 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); } }
        .chart-box { position: relative; height: 280px; }
        .provider-row { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid #1e293b; }
        .provider-row:last-child { border: none; }
        .earn-bar-wrap { flex: 1; background: #1e293b; border-radius: 6px; height: 8px; overflow: hidden; }
        .earn-bar { height: 100%; background: linear-gradient(90deg, #00d2ff, #3b82f6); border-radius: 6px; transition: width 1s ease; }
    </style>
</head>
<body>

<div class="sidebar d-flex flex-column">
    <div class="mb-5 px-3">
        <h4 class="fw-bold text-white"><i class="bi bi-shield-lock-fill text-info me-2"></i>FINDER <span class="text-info">HQ</span></h4>
    </div>
    <nav class="nav flex-column">
        <a href="#" class="nav-link active"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="#analytics" class="nav-link"><i class="bi bi-bar-chart-line"></i> Analytics</a>
        <a href="#bookings" class="nav-link"><i class="bi bi-receipt"></i> Booking History</a>
        <a href="#approval" class="nav-link"><i class="bi bi-person-check"></i> Approvals <span class="badge bg-danger ms-auto"><?= $pending_p ?></span></a>
        <a href="#users" class="nav-link"><i class="bi bi-people"></i> Users</a>
        <a href="#categories" class="nav-link"><i class="bi bi-grid"></i> Categories</a>
    </nav>
    <a href="logout.php" class="nav-link text-danger mt-auto border border-danger border-opacity-25 rounded-3"><i class="bi bi-box-arrow-left"></i> Logout</a>
</div>

<div class="main-content">
    
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-box border-primary border-opacity-25">
                <small class="text-secondary fw-bold">TOTAL USERS</small>
                <h2 class="mb-0 fw-bold mt-2 text-primary"><?= $u_count ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box border-info border-opacity-25">
                <small class="text-secondary fw-bold">ACTIVE PROVIDERS</small>
                <h2 class="mb-0 fw-bold mt-2 text-info"><?= $p_count ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box border-danger border-opacity-25">
                <small class="text-secondary fw-bold">PENDING APPROVAL</small>
                <h2 class="mb-0 fw-bold mt-2 text-danger"><?= $pending_p ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-box border-success border-opacity-25">
                <div class="position-absolute top-0 end-0 m-3"><span class="live-dot"></span></div>
                <small class="text-secondary fw-bold">TOTAL REVENUE</small>
                <h2 class="mb-0 fw-bold mt-2 text-success">₹<?= number_format($total_earnings) ?></h2>
            </div>
        </div>
    </div>

    <div id="analytics" class="mt-2 mb-5">
        <h5 class="section-title text-uppercase">📊 Analytics</h5>

        <!-- Revenue + Status Charts -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="data-card">
                    <h6 class="fw-bold mb-3 text-info">Monthly Revenue</h6>
                    <div class="chart-box"><canvas id="revenueChart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="data-card">
                    <h6 class="fw-bold mb-3 text-info">Booking Status</h6>
                    <div class="chart-box"><canvas id="statusChart"></canvas></div>
                </div>
            </div>
        </div>

        <!-- Growth + Top Providers -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="data-card">
                    <h6 class="fw-bold mb-3 text-info">User & Provider Growth</h6>
                    <div class="chart-box"><canvas id="growthChart"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="data-card">
                    <h6 class="fw-bold mb-3 text-info">🏆 Top Providers by Earnings</h6>
                    <div id="topProviders"><div class="text-secondary small">Loading...</div></div>
                </div>
            </div>
        </div>
    </div>

    <div id="bookings">
        <h5 class="section-title text-uppercase">Live Booking History</h5>
        <div class="data-card">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>User Details</th>
                            <th>Provider</th>
                            <th>Service (Shop)</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-center">Schedule</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stmt = $conn->prepare("SELECT b.*, u.name as uname, p.name as pname FROM bookings b JOIN users u ON b.user_id = u.id JOIN providers p ON b.provider_id = p.id ORDER BY b.id DESC LIMIT 8");
                        $stmt->execute();
                        $bookings = $stmt->get_result();
                        while($bk = $bookings->fetch_assoc()): 
                            $status_color = ($bk['status'] == 'completed' || $bk['status'] == 'paid') ? 'success' : 'warning';
                            $shop = $bk['shop_name'] ?? 'Service';
                            $date = $bk['service_date'] ?? $bk['created_at'];
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-white"><?= escape($bk['uname']) ?></div>
                                <small class="text-secondary"><?= escape($bk['user_phone']) ?></small>
                            </td>
                            <td class="text-info"><?= escape($bk['pname']) ?></td>
                            <td><span class="badge bg-secondary bg-opacity-25 text-white"><?= escape($shop) ?></span></td>
                            <td class="fw-bold text-success">₹<?= escape($bk['service_price']) ?></td>
                            <td><span class="badge bg-<?= $status_color ?> bg-opacity-10 text-<?= $status_color ?> border border-<?= $status_color ?> border-opacity-25 px-3 py-2 text-capitalize"><?= escape($bk['status']) ?></span></td>
                            <td class="text-center">
                                <div class="small fw-bold"><?= escape($date) ?></div>
                                <div class="text-secondary small" style="font-size: 11px;"><?= escape($bk['time_slot']) ?></div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="approval" class="mt-5">
        <h5 class="section-title text-uppercase text-danger">Provider Requests</h5>
        <div class="data-card border-danger border-opacity-10">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Provider Name</th>
                            <th>Email</th>
                            <th>Expertise</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stmt = $conn->prepare("SELECT * FROM providers WHERE is_approved = 0");
                        $stmt->execute();
                        $p_req = $stmt->get_result();
                        if($p_req && $p_req->num_rows > 0){
                        while($pr = $p_req->fetch_assoc()): 
                            $exp = $pr['service_type'] ?? $pr['service_category'] ?? 'Provider';
                        ?>
                        <tr>
                            <td class="fw-bold text-white"><?= escape($pr['name']) ?></td>
                            <td class="text-secondary"><?= escape($pr['email']) ?></td>
                            <td><span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25"><?= escape($exp) ?></span></td>
                            <td class="text-end">
                                <a href="?approve_id=<?= $pr['id'] ?>&csrf_token=<?= $csrf ?>" class="btn btn-sm btn-info px-3 rounded-pill fw-bold">Approve Now</a>
                            </td>
                        </tr>
                        <?php endwhile; } else { echo "<tr><td colspan='4' class='text-center py-4 text-secondary'>No pending requests today</td></tr>"; } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <div class="col-lg-8" id="users">
            <h5 class="section-title text-uppercase">Registered Users</h5>
            <div class="data-card">
                <table class="table align-middle">
                    <thead><tr><th>Name</th><th>Email</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <?php 
                        $stmt = $conn->prepare("SELECT * FROM users WHERE id != ? ORDER BY id DESC LIMIT 5");
                        $stmt->bind_param("i", $admin_id);
                        $stmt->execute();
                        $users = $stmt->get_result();
                        while($row = $users->fetch_assoc()):
                            $uStatus = (isset($row['status']) && $row['status'] == 0) ? 0 : 1; ?>
                        <tr>
                            <td><div class="fw-bold text-white"><?= escape($row['name']) ?></div></td>
                            <td class="text-secondary"><?= escape($row['email']) ?></td>
                            <td><span class="badge bg-<?= ($uStatus == 1) ? 'success' : 'danger' ?> bg-opacity-10 text-<?= ($uStatus == 1) ? 'success' : 'danger' ?> border border-<?= ($uStatus == 1) ? 'success' : 'danger' ?> border-opacity-25"><?= ($uStatus == 1) ? 'Active' : 'Blocked' ?></span></td>
                            <td class="text-end">
                                <a href="?block=<?= $row['id'] ?>&status=<?= ($uStatus == 1) ? 0 : 1 ?>&type=user&csrf_token=<?= $csrf ?>" class="action-btn me-1"><i class="bi bi-power"></i></a>
                                <a href="?delete=<?= $row['id'] ?>&type=user&csrf_token=<?= $csrf ?>" onclick="return confirm('Delete user?')" class="action-btn text-danger"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-4" id="categories">
            <h5 class="section-title text-uppercase text-info">Categories</h5>
            <div class="data-card">
                <form method="POST" class="mb-4">
                    <div class="input-group">
                        <input type="text" name="cat_name" class="form-control bg-dark border-secondary text-white" placeholder="Add New..." required>
                        <button class="btn btn-info" type="submit" name="add_category"><i class="bi bi-plus-lg"></i></button>
                    </div>
                </form>
                <div class="d-flex flex-wrap gap-2">
                    <?php 
                    $stmt = $conn->prepare("SELECT * FROM categories");
                    $stmt->execute();
                    $cats = $stmt->get_result();
                    if($cats && $cats->num_rows > 0) {
                        while($c = $cats->fetch_assoc()): ?>
                        <span class="badge bg-dark border border-secondary p-2 d-flex align-items-center gap-2">
                            <?= escape($c['category_name']) ?> 
                            <a href="?delete=<?= (int)$c['id'] ?>&type=cat&csrf_token=<?= $csrf ?>" class="text-danger"><i class="bi bi-x-circle-fill"></i></a>
                        </span>
                        <?php endwhile; 
                    } ?>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Revenue Chart
fetch('admin_analytics.php?type=revenue').then(r=>r.json()).then(d=>{
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const grad = ctx.createLinearGradient(0,0,0,280);
    grad.addColorStop(0,'rgba(0,210,255,0.4)');
    grad.addColorStop(1,'rgba(0,210,255,0.02)');
    new Chart(ctx,{
        type:'bar',
        data:{ labels:d.labels, datasets:[{ label:'Revenue (₹)', data:d.data, backgroundColor:grad, borderColor:'#00d2ff', borderWidth:2, borderRadius:6, borderSkipped:false }]},
        options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}, tooltip:{callbacks:{label:c=>'₹'+c.parsed.y.toLocaleString('en-IN')}}}, scales:{ x:{grid:{color:'rgba(255,255,255,0.05)'}, ticks:{color:'#94a3b8',font:{size:10}}}, y:{grid:{color:'rgba(255,255,255,0.05)'}, ticks:{color:'#94a3b8',callback:v=>'₹'+v}}}}
    });
});

// Status Pie Chart
fetch('admin_analytics.php?type=status').then(r=>r.json()).then(d=>{
    new Chart(document.getElementById('statusChart'),{
        type:'doughnut',
        data:{ labels:d.labels, datasets:[{ data:d.data, backgroundColor:d.colors, borderWidth:0, hoverOffset:8 }]},
        options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{ color:'#94a3b8', padding:12, font:{size:11} }}}}
    });
});

// Growth Chart
fetch('admin_analytics.php?type=growth').then(r=>r.json()).then(d=>{
    new Chart(document.getElementById('growthChart'),{
        type:'line',
        data:{ labels:d.labels, datasets:[
            { label:'Users', data:d.users, borderColor:'#38bdf8', backgroundColor:'rgba(56,189,248,0.1)', tension:0.4, fill:true, pointRadius:4 },
            { label:'Providers', data:d.providers, borderColor:'#a855f7', backgroundColor:'rgba(168,85,247,0.1)', tension:0.4, fill:true, pointRadius:4 }
        ]},
        options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ labels:{ color:'#94a3b8' }}}, scales:{ x:{grid:{color:'rgba(255,255,255,0.05)'}, ticks:{color:'#94a3b8',font:{size:10}}}, y:{grid:{color:'rgba(255,255,255,0.05)'}, ticks:{color:'#94a3b8'}}}}
    });
});

// Top Providers
fetch('admin_analytics.php?type=top_providers').then(r=>r.json()).then(rows=>{
    if(!rows.length){ document.getElementById('topProviders').innerHTML='<p class="text-secondary small">No data yet</p>'; return; }
    const max = rows[0].earned;
    let html = '';
    rows.forEach((p,i)=>{
        const pct = max > 0 ? (p.earned/max*100).toFixed(0) : 0;
        html += `<div class="provider-row">
            <span style="color:#fbbf24;font-weight:800;width:20px">${i+1}</span>
            <div style="flex:1">
                <div class="fw-bold text-white" style="font-size:14px">${p.name}</div>
                <div class="earn-bar-wrap mt-1"><div class="earn-bar" style="width:${pct}%"></div></div>
            </div>
            <div class="text-end">
                <div class="text-success fw-bold">₹${parseFloat(p.earned).toLocaleString('en-IN')}</div>
                <div class="text-secondary" style="font-size:11px">${p.bookings} bookings</div>
            </div>
        </div>`;
    });
    document.getElementById('topProviders').innerHTML = html;
});
</script>
</body>
</html>