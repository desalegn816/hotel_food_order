<?php
// admin/qr_generator.php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$system_url = rtrim(BASE_URL, '/');

// Fetch all rooms
$stmt = $pdo->query("SELECT * FROM rooms WHERE is_active = 1 ORDER BY floor ASC, room_number ASC");
$rooms = $stmt->fetchAll();

// Group by floor
$floors = [];
foreach ($rooms as $r) {
    $floors[$r['floor']][] = $r;
}

$floor_filter = isset($_GET['floor']) ? intval($_GET['floor']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room QR Codes - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .qr-card { border: 2px dashed var(--primary-color); border-radius: 12px; padding: 16px; text-align: center; background: #fff; }
        .room-type-badge { font-size: .65rem; text-transform: capitalize; }
        @media print {
            .no-print { display: none !important; }
            body, .flex-grow-1 { background: #fff !important; padding: 0 !important; }
            .sidebar { display: none !important; }
            .col-md-4 { width: 33.333% !important; float: left; }
            .qr-card { border: 1px solid #ccc; page-break-inside: avoid; margin-bottom: 10px; }
        }
    </style>
</head>
<body style="background:#f4f6f9;">

<div class="d-flex">
    <div class="sidebar p-3 no-print" style="width:250px;">
        <h4 class="fw-bold mb-4 px-2" style="color:var(--secondary-color);">Admin Panel</h4>
        <a href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="menu_manage.php"><i class="bi bi-list-ul me-2"></i> Manage Menu</a>
        <a href="orders.php"><i class="bi bi-receipt me-2"></i> All Orders</a>
        <a href="qr_generator.php" class="active"><i class="bi bi-qr-code me-2"></i> QR Codes</a>
        <a href="rooms.php"><i class="bi bi-door-open me-2"></i> Rooms</a>
        <hr class="border-secondary">
        <a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
    </div>

    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print flex-wrap gap-2">
            <h2 class="fw-bold mb-0">Room QR Codes</h2>
            <div class="d-flex gap-2 flex-wrap">
                <select class="form-select form-select-sm" style="width:auto;" onchange="filterFloor(this.value)">
                    <option value="0">All Floors</option>
                    <?php foreach (array_keys($floors) as $f): ?>
                    <option value="<?php echo $f; ?>" <?php echo $floor_filter == $f ? 'selected' : ''; ?>>Floor <?php echo $f; ?></option>
                    <?php endforeach; ?>
                </select>
                <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold">
                    <i class="bi bi-printer me-1"></i> Print
                </button>
            </div>
        </div>

        <?php foreach ($floors as $floor => $floor_rooms): ?>
        <div class="floor-section mb-5" data-floor="<?php echo $floor; ?>"
             style="<?php echo ($floor_filter > 0 && $floor_filter != $floor) ? 'display:none;' : ''; ?>">
            <h5 class="fw-bold text-muted mb-3 no-print">
                <i class="bi bi-building me-1"></i> Floor <?php echo $floor; ?>
                <span class="badge bg-light text-dark ms-2"><?php echo count($floor_rooms); ?> rooms</span>
            </h5>
            <div class="row g-3">
                <?php foreach ($floor_rooms as $room):
                    $room_url = $system_url . "/menu.php?room=" . urlencode($room['room_number']);
                    $qr_src   = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($room_url);
                    $type_colors = ['standard'=>'secondary','deluxe'=>'primary','suite'=>'warning','presidential'=>'danger'];
                    $tc = $type_colors[$room['room_type']] ?? 'secondary';
                ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="qr-card shadow-sm">
                        <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                            <h5 class="fw-bold text-primary mb-0">Room <?php echo htmlspecialchars($room['room_number']); ?></h5>
                            <span class="badge bg-<?php echo $tc; ?> room-type-badge"><?php echo $room['room_type']; ?></span>
                        </div>
                        <img src="<?php echo $qr_src; ?>"
                             alt="QR Code for Room <?php echo htmlspecialchars($room['room_number']); ?>"
                             class="img-fluid mb-2" style="max-width:160px;" loading="lazy">
                        <p class="small text-muted mb-0">Scan to order</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
function filterFloor(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('floor', val);
    window.location.href = url.href;
}
</script>
</body>
</html>
