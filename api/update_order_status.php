<?php
// api/update_order_status.php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $status = $_POST['status'];
    
    $allowed_statuses = ['pending', 'paid', 'preparing', 'ready', 'completed', 'cancelled'];
    if (in_array($status, $allowed_statuses) && $id > 0) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        if ($stmt->execute([$status, $id])) {
            echo json_encode(['success' => true]);
            exit;
        }
    }
}
echo json_encode(['success' => false]);
?>
