<?php
// api/place_order.php
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

$room_number = trim($_POST['room_number'] ?? $_POST['table_number'] ?? '');
$cart_data   = $_POST['cart_data'] ?? '[]';
$customer_email = filter_var($_POST['customer_email'] ?? '', FILTER_VALIDATE_EMAIL);
$customer_name  = trim($_POST['customer_name'] ?? 'Guest');

if (empty($room_number) || empty($cart_data)) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

// Resolve room — auto-create if not found
$stmt = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ? AND is_active = 1");
$stmt->execute([$room_number]);
$room = $stmt->fetch();

if (!$room) {
    $pdo->prepare("INSERT IGNORE INTO rooms (room_number, floor, room_type, is_active) VALUES (?, 1, 'standard', 1)")
        ->execute([$room_number]);
    $room_id = $pdo->lastInsertId();
    if (!$room_id) {
        // Already existed, fetch it
        $stmt = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ?");
        $stmt->execute([$room_number]);
        $room = $stmt->fetch();
        $room_id = $room['id'];
    }
} else {
    $room_id = $room['id'];
}

$items = json_decode($cart_data, true);
if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'Empty cart']);
    exit;
}

$total_price = 0;
$valid_items = [];

foreach ($items as $item) {
    if (!isset($item['id'], $item['quantity'])) continue;
    $stmt = $pdo->prepare("SELECT price FROM menu_items WHERE id = ? AND is_available = 1");
    $stmt->execute([$item['id']]);
    $db_item = $stmt->fetch();
    if ($db_item) {
        $qty = max(1, intval($item['quantity']));
        $price = floatval($db_item['price']);
        $total_price += $price * $qty;
        $valid_items[] = ['id' => $item['id'], 'quantity' => $qty, 'price_at_time' => $price];
    }
}

if ($total_price <= 0 || empty($valid_items)) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart items']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Generate unique Chapa transaction reference
    $tx_ref = 'HOTEL-' . strtoupper(bin2hex(random_bytes(8))) . '-' . time();

    $stmt = $pdo->prepare("INSERT INTO orders (room_id, total_price, payment_method, chapa_tx_ref, status) VALUES (?, ?, 'Chapa', ?, 'pending')");
    $stmt->execute([$room_id, $total_price, $tx_ref]);
    $order_id = $pdo->lastInsertId();

    $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price_at_time) VALUES (?, ?, ?, ?)");
    foreach ($valid_items as $item) {
        $stmtItem->execute([$order_id, $item['id'], $item['quantity'], $item['price_at_time']]);
    }

    $pdo->commit();

    // Initiate Chapa payment
    $callback_url = BASE_URL . '/api/payment_callback.php';
    $return_url   = BASE_URL . '/receipt.php?order_id=' . $order_id . '&lang=' . ($current_lang ?? 'en');

    $email = $customer_email ?: 'guest@hotel.com';
    $name_parts = explode(' ', $customer_name, 2);
    $first_name = $name_parts[0];
    $last_name  = $name_parts[1] ?? 'Guest';

    $payload = json_encode([
        'amount'        => number_format($total_price, 2, '.', ''),
        'currency'      => 'ETB',
        'email'         => $email,
        'first_name'    => $first_name,
        'last_name'     => $last_name,
        'tx_ref'        => $tx_ref,
        'callback_url'  => $callback_url,
        'return_url'    => $return_url,
        'customization' => [
            'title'       => 'Hotel Room Service',
            'description' => 'Order #' . str_pad($order_id, 5, '0', STR_PAD_LEFT) . ' - Room ' . $room_number,
        ]
    ]);

    $ch = curl_init(CHAPA_API_URL . '/transaction/initialize');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . CHAPA_SECRET_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT        => 30,
    ]);
    $chapa_response = curl_exec($ch);
    $curl_error     = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        throw new Exception('Payment gateway connection failed: ' . $curl_error);
    }

    $chapa_data = json_decode($chapa_response, true);

    if (!isset($chapa_data['status']) || $chapa_data['status'] !== 'success') {
        $err = $chapa_data['message'] ?? 'Chapa initialization failed';
        throw new Exception($err);
    }

    $checkout_url = $chapa_data['data']['checkout_url'];

    // Save checkout URL
    $pdo->prepare("UPDATE orders SET chapa_checkout_url = ? WHERE id = ?")->execute([$checkout_url, $order_id]);

    echo json_encode([
        'success'      => true,
        'order_id'     => $order_id,
        'checkout_url' => $checkout_url,
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
