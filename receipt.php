<?php
require_once 'config/database.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
if ($order_id <= 0) die("Invalid Order ID");

$stmt = $pdo->prepare("
    SELECT o.*, r.room_number, r.room_type
    FROM orders o
    JOIN rooms r ON o.room_id = r.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if (!$order) die("Order not found");

// If payment just returned from Chapa, verify it
if (isset($_GET['trx_ref']) && $order['status'] === 'pending') {
    $ch = curl_init(CHAPA_API_URL . '/transaction/verify/' . urlencode($_GET['trx_ref']));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . CHAPA_SECRET_KEY],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    if (isset($res['data']['status']) && $res['data']['status'] === 'success') {
        $pdo->prepare("UPDATE orders SET status='paid' WHERE id=?")->execute([$order_id]);
        $order['status'] = 'paid';
    }
}

$stmtItems = $pdo->prepare("
    SELECT oi.quantity, oi.price_at_time, m.name_en, m.name_am
    FROM order_items oi
    JOIN menu_items m ON oi.menu_item_id = m.id
    WHERE oi.order_id = ?
");
$stmtItems->execute([$order_id]);
$items = $stmtItems->fetchAll();

$name_col = $current_lang === 'am' ? 'name_am' : 'name_en';

$status_colors = [
    'pending'   => 'warning text-dark',
    'paid'      => 'primary',
    'preparing' => 'warning text-dark',
    'ready'     => 'info text-dark',
    'completed' => 'success',
    'cancelled' => 'danger',
];
$badge = $status_colors[$order['status']] ?? 'secondary';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?> - Receipt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .receipt-card {
            max-width: 520px; margin: auto;
            border-top: 8px solid var(--primary-color);
            border-radius: 16px; margin-top: 40px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark no-print shadow-sm" role="navigation" aria-label="Receipt navigation">
    <div class="container justify-content-between">
        <a class="navbar-brand fw-bold" href="#">
            <i class="bi bi-cup-hot-fill me-2" aria-hidden="true"></i><?php echo $lang['room_service']; ?>
        </a>
        <a href="?order_id=<?php echo $order_id; ?>&lang=<?php echo $current_lang === 'en' ? 'am' : 'en'; ?>"
           class="text-white text-decoration-none fw-bold border rounded px-2 py-1 small">
            <?php echo $current_lang === 'en' ? 'አማ' : 'EN'; ?>
        </a>
    </div>
</nav>

<div class="container pb-5 mt-3">
    <div class="card receipt-card shadow-lg border-0">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <?php if (in_array($order['status'], ['paid','preparing','ready','completed'])): ?>
                    <div class="display-3 text-success mb-2" aria-hidden="true"><i class="bi bi-check-circle-fill"></i></div>
                    <h1 class="fw-bold fs-3 text-primary"><?php echo $lang['order_confirmed'] ?? 'Order Confirmed'; ?></h1>
                    <p class="text-muted"><?php echo $lang['thank_you'] ?? 'Thank you for your order!'; ?></p>
                <?php else: ?>
                    <div class="display-3 text-warning mb-2" aria-hidden="true"><i class="bi bi-clock-history"></i></div>
                    <h1 class="fw-bold fs-3 text-warning"><?php echo $lang['payment_pending'] ?? 'Payment Pending'; ?></h1>
                    <p class="text-muted"><?php echo $lang['complete_payment'] ?? 'Please complete your payment to confirm the order.'; ?></p>
                    <?php if ($order['chapa_checkout_url']): ?>
                    <a href="<?php echo htmlspecialchars($order['chapa_checkout_url']); ?>"
                       class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                        <i class="bi bi-credit-card me-1" aria-hidden="true"></i>
                        <?php echo $lang['pay_now'] ?? 'Pay Now'; ?>
                    </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="row mb-4 border-bottom pb-3 g-3">
                <div class="col-6">
                    <p class="text-muted mb-1 text-uppercase small fw-bold">Order ID</p>
                    <p class="fw-bold text-primary mb-0">#<?php echo str_pad($order['id'], 5, '0', STR_PAD_LEFT); ?></p>
                </div>
                <div class="col-6 text-end">
                    <p class="text-muted mb-1 text-uppercase small fw-bold">Date</p>
                    <p class="fw-bold mb-0"><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></p>
                </div>
                <div class="col-6">
                    <p class="text-muted mb-1 text-uppercase small fw-bold">Room</p>
                    <p class="fw-bold mb-0"><?php echo htmlspecialchars($order['room_number']); ?>
                        <span class="badge bg-light text-muted text-capitalize ms-1" style="font-size:.65rem;"><?php echo $order['room_type']; ?></span>
                    </p>
                </div>
                <div class="col-6 text-end">
                    <p class="text-muted mb-1 text-uppercase small fw-bold">Status</p>
                    <span class="badge bg-<?php echo $badge; ?> px-3 py-2 rounded-pill text-capitalize">
                        <?php echo htmlspecialchars($order['status']); ?>
                    </span>
                </div>
            </div>

            <h2 class="fw-bold mb-3 fs-5 text-primary">Order Details</h2>
            <div class="table-responsive mb-4">
                <table class="table table-borderless table-sm mb-0">
                    <thead class="border-bottom">
                        <tr>
                            <th scope="col" class="text-muted">Item</th>
                            <th scope="col" class="text-center text-muted">Qty</th>
                            <th scope="col" class="text-end text-muted">Price</th>
                        </tr>
                    </thead>
                    <tbody class="border-bottom">
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="py-2"><?php echo htmlspecialchars($item[$name_col]); ?></td>
                            <td class="text-center py-2"><?php echo $item['quantity']; ?></td>
                            <td class="text-end py-2"><?php echo number_format($item['price_at_time'] * $item['quantity'], 2); ?> Birr</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-end py-3 text-muted">Total</td>
                            <td class="text-end py-3 fw-bold text-primary fs-5"><?php echo number_format($order['total_price'], 2); ?> Birr</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="bg-light p-3 rounded-3 mb-4 text-center border">
                <span class="d-block text-muted small text-uppercase fw-bold">Payment</span>
                <span class="fw-bold text-primary">Chapa</span>
                <?php if ($order['chapa_tx_ref']): ?>
                <div class="text-muted small mt-1">Ref: <?php echo htmlspecialchars($order['chapa_tx_ref']); ?></div>
                <?php endif; ?>
            </div>

            <div class="d-grid gap-2 d-md-flex justify-content-md-center no-print">
                <a href="menu.php?room=<?php echo urlencode($order['room_number']); ?>&lang=<?php echo $current_lang; ?>"
                   class="btn btn-outline-primary rounded-pill px-4 py-2">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?php echo $lang['back_to_menu']; ?>
                </a>
                <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 py-2">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i><?php echo $lang['print']; ?>
                </button>
            </div>
        </div>
    </div>
</div>

</body>
</html>
