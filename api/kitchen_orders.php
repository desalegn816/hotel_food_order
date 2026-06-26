<?php
// api/kitchen_orders.php
require_once '../config/database.php';

header('Content-Type: application/json');

$stmt = $pdo->query("
    SELECT o.id, r.room_number, o.status, o.created_at
    FROM orders o
    JOIN rooms r ON o.room_id = r.id
    WHERE o.status IN ('paid', 'preparing', 'ready')
    ORDER BY o.created_at ASC
");
$orders = $stmt->fetchAll();

$response = [];
foreach ($orders as $order) {
    $stmtItem = $pdo->prepare("
        SELECT oi.quantity, m.name_en, m.name_am
        FROM order_items oi
        JOIN menu_items m ON oi.menu_item_id = m.id
        WHERE oi.order_id = ?
    ");
    $stmtItem->execute([$order['id']]);
    $items = $stmtItem->fetchAll();

    $kds_status = ($order['status'] === 'paid') ? 'pending' : $order['status'];

    $response[] = [
        'id'     => $order['id'],
        'room'   => $order['room_number'],
        'status' => $kds_status,
        'time'   => date('H:i', strtotime($order['created_at'])),
        'items'  => $items,
    ];
}

echo json_encode(['success' => true, 'orders' => $response]);
