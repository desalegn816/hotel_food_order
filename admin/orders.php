<?php
// admin/orders.php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Handle Order updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['order_id']);
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
}

$stmt = $pdo->query("
    SELECT o.*, r.room_number, r.room_type
    FROM orders o
    LEFT JOIN rooms r ON o.room_id = r.id
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();

// Fetch items for all orders
$stmtItems = $pdo->query("
    SELECT oi.order_id, oi.quantity, m.name_en 
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id = m.id
");
$allItems = $stmtItems->fetchAll();

$orderItems = [];
foreach($allItems as $item) {
    if(!isset($orderItems[$item['order_id']])) {
        $orderItems[$item['order_id']] = [];
    }
    $orderItems[$item['order_id']][] = $item['quantity'] . 'x ' . $item['name_en'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Orders - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="background: #f4f6f9;">

<div class="d-flex">
    <div class="sidebar p-3" style="width: 250px;">
        <h4 class="fw-bold mb-4 px-2" style="color:var(--secondary-color);">Admin Panel</h4>
        <a href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="menu_manage.php"><i class="bi bi-list-ul me-2"></i> Manage Menu</a>
        <a href="orders.php" class="active"><i class="bi bi-receipt me-2"></i> All Orders</a>
        <a href="qr_generator.php"><i class="bi bi-qr-code me-2"></i> QR Codes</a>
        <a href="rooms.php"><i class="bi bi-door-open me-2"></i> Rooms</a>
        <hr class="border-secondary">
        <a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
    </div>

    <div class="flex-grow-1 p-4">
        <h2 class="fw-bold mb-4">Order History</h2>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Room</th>
                            <th>Items</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Tx Ref</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orders as $o): 
                            $statusClass = 'secondary';
                            if($o['status'] === 'paid') $statusClass = 'primary';
                            if($o['status'] === 'preparing') $statusClass = 'warning text-dark';
                            if($o['status'] === 'ready') $statusClass = 'info text-dark';
                            if($o['status'] === 'completed') $statusClass = 'success';
                            if($o['status'] === 'cancelled') $statusClass = 'danger';
                        ?>
                        <tr>
                            <td><b>#<?php echo str_pad($o['id'], 5, '0', STR_PAD_LEFT); ?></b></td>
                            <td><?php echo date('M j, Y H:i', strtotime($o['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($o['room_number'] ?? 'N/A'); ?></td>
                            <td><small class="text-muted"><?php echo isset($orderItems[$o['id']]) ? htmlspecialchars(implode(", ", $orderItems[$o['id']])) : 'None'; ?></small></td>
                            <td><?php echo number_format($o['total_price'], 2); ?> Birr</td>
                            <td>Chapa</td>
                            <td><small class="text-muted text-break"><?php echo htmlspecialchars($o['chapa_tx_ref'] ?? 'N/A'); ?></small></td>
                            <td>
                                <span class="badge bg-<?php echo $statusClass; ?> text-capitalize"><?php echo $o['status']; ?></span>
                            </td>
                            <td>
                                <form method="POST" class="d-flex">
                                    <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                    <select name="status" class="form-select form-select-sm me-1" style="width:110px;">
                                        <option value="pending" <?php if($o['status']=='pending') echo 'selected'; ?>>Pending</option>
                                        <option value="paid" <?php if($o['status']=='paid') echo 'selected'; ?>>Paid</option>
                                        <option value="preparing" <?php if($o['status']=='preparing') echo 'selected'; ?>>Preparing</option>
                                        <option value="ready" <?php if($o['status']=='ready') echo 'selected'; ?>>Ready</option>
                                        <option value="completed" <?php if($o['status']=='completed') echo 'selected'; ?>>Completed</option>
                                        <option value="cancelled" <?php if($o['status']=='cancelled') echo 'selected'; ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>
