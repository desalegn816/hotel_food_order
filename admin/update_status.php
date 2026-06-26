<?php
session_start();
require_once '../config.php';

// Check auth
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = intval($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    
    $validStatuses = ['pending', 'preparing', 'delivered'];
    
    if ($order_id > 0 && in_array($status, $validStatuses)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $order_id]);
    }
}

// Redirect back to dashboard (maintaining potential query params if passed, but simpler to just go to dashboard)
header('Location: dashboard.php');
exit;
?>
