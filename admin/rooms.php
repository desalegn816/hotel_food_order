<?php
// admin/rooms.php
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$msg = '';
$msg_type = 'success';

// Toggle active status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $pdo->prepare("UPDATE rooms SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
    header("Location: rooms.php");
    exit;
}

// Add room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $room_number = strtoupper(trim($_POST['room_number'] ?? ''));
        $floor       = intval($_POST['floor'] ?? 1);
        $room_type   = $_POST['room_type'] ?? 'standard';

        if ($room_number && $floor > 0) {
            try {
                $pdo->prepare("INSERT INTO rooms (room_number, floor, room_type) VALUES (?, ?, ?)")
                    ->execute([$room_number, $floor, $room_type]);
                $msg = "Room $room_number added successfully.";
            } catch (PDOException $e) {
                $msg = "Room number already exists.";
                $msg_type = 'danger';
            }
        } else {
            $msg = "Please fill all required fields.";
            $msg_type = 'danger';
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = intval($_POST['room_id']);
        try {
            $pdo->prepare("DELETE FROM rooms WHERE id = ?")->execute([$id]);
            $msg = "Room deleted.";
        } catch (PDOException $e) {
            $msg = "Cannot delete room — it has existing orders.";
            $msg_type = 'danger';
        }
    }
}

$stmt = $pdo->query("SELECT * FROM rooms ORDER BY floor ASC, room_number ASC");
$rooms = $stmt->fetchAll();

$type_colors = ['standard'=>'secondary','deluxe'=>'primary','suite'=>'warning','presidential'=>'danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body style="background:#f4f6f9;">

<div class="d-flex">
    <div class="sidebar p-3" style="width:250px;">
        <h4 class="fw-bold mb-4 px-2" style="color:var(--secondary-color);">Admin Panel</h4>
        <a href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="menu_manage.php"><i class="bi bi-list-ul me-2"></i> Manage Menu</a>
        <a href="orders.php"><i class="bi bi-receipt me-2"></i> All Orders</a>
        <a href="qr_generator.php"><i class="bi bi-qr-code me-2"></i> QR Codes</a>
        <a href="rooms.php" class="active"><i class="bi bi-door-open me-2"></i> Rooms</a>
        <hr class="border-secondary">
        <a href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a>
    </div>

    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0">Manage Rooms <span class="badge bg-light text-dark fs-6"><?php echo count($rooms); ?></span></h2>
            <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#addRoomModal">
                <i class="bi bi-plus-lg me-1"></i> Add Room
            </button>
        </div>

        <?php if ($msg): ?>
        <div class="alert alert-<?php echo $msg_type; ?> py-2"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Room</th>
                                <th>Floor</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $r):
                                $tc = $type_colors[$r['room_type']] ?? 'secondary';
                            ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($r['room_number']); ?></td>
                                <td><?php echo $r['floor']; ?></td>
                                <td><span class="badge bg-<?php echo $tc; ?> text-capitalize"><?php echo $r['room_type']; ?></span></td>
                                <td>
                                    <span class="badge bg-<?php echo $r['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $r['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?toggle=<?php echo $r['id']; ?>"
                                       class="btn btn-sm btn-outline-<?php echo $r['is_active'] ? 'warning' : 'success'; ?> me-1"
                                       title="<?php echo $r['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                        <i class="bi bi-toggle-<?php echo $r['is_active'] ? 'on' : 'off'; ?>"></i>
                                    </a>
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete room <?php echo htmlspecialchars($r['room_number']); ?>?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="room_id" value="<?php echo $r['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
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
</div>

<!-- Add Room Modal -->
<div class="modal fade" id="addRoomModal" tabindex="-1" aria-labelledby="addRoomModalLabel">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addRoomModalLabel">Add New Room</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Room Number</label>
                        <input type="text" name="room_number" class="form-control" placeholder="e.g. 101" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Floor</label>
                        <input type="number" name="floor" class="form-control" min="1" max="50" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Room Type</label>
                        <select name="room_type" class="form-select">
                            <option value="standard">Standard</option>
                            <option value="deluxe">Deluxe</option>
                            <option value="suite">Suite</option>
                            <option value="presidential">Presidential</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
