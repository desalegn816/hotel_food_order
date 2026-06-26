<?php
// admin/dashboard.php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Analytics Queries
$today_start = date('Y-m-d 00:00:00');
$today_end = date('Y-m-d 23:59:59');

$stmt_today = $pdo->prepare("SELECT COUNT(*) as cnt, SUM(total_price) as sum FROM orders WHERE created_at BETWEEN ? AND ? AND status != 'cancelled'");
$stmt_today->execute([$today_start, $today_end]);
$today_data = $stmt_today->fetch();

$stmt_all = $pdo->query("SELECT COUNT(*) as cnt, SUM(total_price) as sum FROM orders WHERE status != 'cancelled'");
$all_data = $stmt_all->fetch();

// For Chart (last 7 days)
$chart_data = [];
$chart_labels = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chart_labels[] = date('M d', strtotime($d));
    $stmt = $pdo->prepare("SELECT SUM(total_price) as sum FROM orders WHERE Date(created_at) = ? AND status != 'cancelled'");
    $stmt->execute([$d]);
    $res = $stmt->fetch();
    $chart_data[] = $res['sum'] ? floatval($res['sum']) : 0;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Hotel Food Order</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body style="background: #f4f6f9;">

<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar p-3" style="width: 250px;">
        <h4 class="fw-bold mb-4 px-2" style="color:var(--secondary-color);">Admin Panel</h4>
        <a href="dashboard.php" class="active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="menu_manage.php"><i class="bi bi-list-ul me-2"></i> Manage Menu</a>
        <a href="orders.php"><i class="bi bi-receipt me-2"></i> All Orders</a>
        <a href="qr_generator.php"><i class="bi bi-qr-code me-2"></i> QR Codes</a>
        <a href="rooms.php"><i class="bi bi-door-open me-2"></i> Rooms</a>
        <hr class="border-secondary">
        <a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 p-4">
        <h2 class="fw-bold mb-4">Dashboard Analytics</h2>
        
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm border-0 bg-primary text-white">
                    <div class="card-body">
                        <h6 class="text-white-50">Today's Orders</h6>
                        <h3 class="fw-bold"><?php echo intval($today_data['cnt']); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0 bg-success text-white">
                    <div class="card-body">
                        <h6 class="text-white-50">Today's Revenue</h6>
                        <h3 class="fw-bold"><?php echo number_format((float)$today_data['sum'], 2); ?> Birr</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0 bg-info text-white">
                    <div class="card-body">
                        <h6 class="text-white-50">Total Orders</h6>
                        <h3 class="fw-bold"><?php echo intval($all_data['cnt']); ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0 bg-warning text-dark">
                    <div class="card-body">
                        <h6 class="text-dark-50">Total Revenue</h6>
                        <h3 class="fw-bold"><?php echo number_format((float)$all_data['sum'], 2); ?> Birr</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold py-3">Revenue Overview (Last 7 Days)</div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Revenue (Birr)',
                data: <?php echo json_encode($chart_data); ?>,
                borderColor: '#0A3622',
                backgroundColor: 'rgba(10, 54, 34, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
</script>

</body>
</html>
