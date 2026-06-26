<?php
require_once 'config/database.php';

// Accept both ?room= and legacy ?table= parameter
$room = trim($_GET['room'] ?? $_GET['table'] ?? '');
$room = htmlspecialchars($room, ENT_QUOTES, 'UTF-8');

if (empty($room)) {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Room Not Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="d-flex align-items-center justify-content-center min-vh-100 bg-light">
    <div class="text-center p-4"><div class="display-1 mb-3">&#127968;</div>
    <h2 class="fw-bold">Room Not Identified</h2>
    <p class="text-muted">Please scan the QR code in your room to access the menu.</p>
    </div></body></html>';
    exit;
}

// Verify room exists — auto-create if not found so any room number works
$stmt = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ? AND is_active = 1");
$stmt->execute([$room]);
if (!$stmt->fetch()) {
    // Auto-insert the room so customers can always order
    try {
        $pdo->prepare("INSERT IGNORE INTO rooms (room_number, floor, room_type, is_active) VALUES (?, 1, 'standard', 1)")
            ->execute([$room]);
    } catch (Exception $e) {
        // Ignore duplicate key errors
    }
}

$menuItems = $pdo->query("SELECT * FROM menu_items WHERE is_available = 1 ORDER BY category ASC, id ASC")->fetchAll();

$categories = [];
foreach ($menuItems as $item) {
    if (!in_array($item['category'], $categories)) $categories[] = $item['category'];
}

$name_col = $current_lang === 'am' ? 'name_am' : 'name_en';
$desc_col  = $current_lang === 'am' ? 'description_am' : 'description_en';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0A3622">
    <title><?php echo htmlspecialchars($lang['our_menu'] ?? 'Menu'); ?> - <?php echo htmlspecialchars($lang['room_service'] ?? 'Room Service'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css?v=5">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">
            <i class="bi bi-cup-hot-fill me-2"></i><?php echo htmlspecialchars($lang['room_service'] ?? 'Room Service'); ?>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="?room=<?php echo urlencode($room); ?>&lang=<?php echo $current_lang === 'en' ? 'am' : 'en'; ?>"
               class="text-white text-decoration-none fw-bold border rounded px-2 py-1 small">
                <?php echo $current_lang === 'en' ? 'አማ' : 'EN'; ?>
            </a>
            <span class="badge bg-secondary px-2 py-1 rounded-pill small">
                <i class="bi bi-door-open me-1"></i><?php echo htmlspecialchars($lang['room'] ?? 'Room'); ?> <?php echo htmlspecialchars($room); ?>
            </span>
            <button class="btn btn-outline-light position-relative" data-bs-toggle="modal" data-bs-target="#cartModal">
                <i class="bi bi-cart3"></i>
                <span id="cart-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">0</span>
            </button>
        </div>
    </div>
</nav>

<div class="hero-banner text-center py-4 px-3">
    <h1 class="fw-bold mb-1"><?php echo htmlspecialchars($lang['our_menu'] ?? 'Our Menu'); ?></h1>
    <p class="mb-0" style="color:rgba(255,255,255,.75);"><?php echo htmlspecialchars($lang['tap_to_add'] ?? 'Tap to add items'); ?></p>
</div>

<div class="container mb-3 mt-3">
    <div class="d-flex flex-wrap gap-2 justify-content-center" id="category-filters">
        <button class="btn btn-primary btn-sm rounded-pill px-3 active" data-category="all">
            <?php echo htmlspecialchars($lang['all'] ?? 'All'); ?>
        </button>
        <?php foreach ($categories as $cat): ?>
        <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-category="<?php echo htmlspecialchars($cat); ?>">
            <?php echo htmlspecialchars($cat); ?>
        </button>
        <?php endforeach; ?>
    </div>
</div>

<main class="container pb-5">
    <div class="row g-3" id="menu-grid">
        <?php foreach ($menuItems as $item):
            $imgSrc = str_starts_with($item['image'], 'http')
                ? $item['image']
                : BASE_URL . '/' . ltrim($item['image'], '/');
        ?>
        <div class="col-6 col-md-4 col-lg-3 menu-item-col" data-category="<?php echo htmlspecialchars($item['category']); ?>">
            <div class="card h-100 shadow-sm border-0 menu-card overflow-hidden">
                <div style="height:160px;overflow:hidden;background:#f0f0f0;">
                    <img src="<?php echo htmlspecialchars($imgSrc); ?>"
                         class="w-100 h-100 object-fit-cover"
                         alt="<?php echo htmlspecialchars($item[$name_col]); ?>"
                         loading="lazy"
                         onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?w=400&auto=format&fit=crop&q=80'">
                </div>
                <div class="card-body d-flex flex-column text-center p-2 p-md-3">
                    <span class="badge bg-light text-muted mb-1" style="font-size:.65rem;"><?php echo htmlspecialchars($item['category']); ?></span>
                    <h2 class="card-title fw-bold mb-1 fs-6"><?php echo htmlspecialchars($item[$name_col]); ?></h2>
                    <p class="small text-muted mb-2 text-truncate"><?php echo htmlspecialchars($item[$desc_col] ?? ''); ?></p>
                    <p class="fw-bold text-primary mb-2"><?php echo number_format($item['price'], 2); ?> <?php echo htmlspecialchars($lang['birr'] ?? 'Birr'); ?></p>
                    <button class="btn btn-sm btn-primary mt-auto rounded-pill add-to-cart-btn"
                            data-id="<?php echo $item['id']; ?>"
                            data-name="<?php echo htmlspecialchars($item[$name_col]); ?>"
                            data-price="<?php echo $item['price']; ?>"
                            data-image="<?php echo htmlspecialchars($imgSrc); ?>">
                        <i class="bi bi-plus-lg"></i> <?php echo htmlspecialchars($lang['add'] ?? 'Add'); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<!-- Cart Modal -->
<div class="modal fade" id="cartModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow">
            <div class="modal-header border-bottom-0">
                <h2 class="modal-title fw-bold fs-5">
                    <i class="bi bi-cart-check-fill text-primary me-2"></i><?php echo htmlspecialchars($lang['your_order'] ?? 'Your Order'); ?>
                </h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pb-0">
                <div id="cart-items">
                    <div class="text-center text-muted py-4" id="empty-cart-msg">
                        <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
                        <?php echo htmlspecialchars($lang['cart_empty'] ?? 'Your cart is empty.'); ?>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3 pt-3 border-top d-none" id="cart-total-section">
                    <span class="fs-5 fw-bold"><?php echo htmlspecialchars($lang['total'] ?? 'Total:'); ?></span>
                    <span class="fs-4 fw-bold text-primary" id="cart-total-price">0.00 <?php echo htmlspecialchars($lang['birr'] ?? 'Birr'); ?></span>
                </div>
            </div>
            <div class="modal-footer border-top-0 flex-column pb-4">
                <button type="button" class="btn btn-primary w-100 rounded-pill py-2 d-none" id="checkout-btn"
                        data-bs-toggle="modal" data-bs-target="#checkoutModal" data-bs-dismiss="modal">
                    <?php echo htmlspecialchars($lang['proceed_checkout'] ?? 'Proceed to Checkout'); ?> <i class="bi bi-arrow-right ms-1"></i>
                </button>
                <button type="button" class="btn btn-light w-100 rounded-pill py-2 mt-2" data-bs-dismiss="modal">
                    <?php echo htmlspecialchars($lang['continue_browsing'] ?? 'Continue Browsing'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Checkout Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">
            <div class="modal-header bg-primary text-white rounded-top">
                <h2 class="modal-title fw-bold fs-5"><?php echo htmlspecialchars($lang['checkout_payment'] ?? 'Checkout & Payment'); ?></h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form id="orderForm" novalidate>
                    <input type="hidden" name="room_number" value="<?php echo htmlspecialchars($room); ?>">
                    <input type="hidden" name="cart_data" id="cart_data_input">

                    <div class="bg-light p-3 rounded-3 text-center mb-4 border">
                        <span class="d-block text-muted small text-uppercase fw-bold"><?php echo htmlspecialchars($lang['amount_to_pay'] ?? 'Amount to Pay'); ?></span>
                        <span class="fs-2 fw-bold text-primary" id="checkout-total-price">0.00 <?php echo htmlspecialchars($lang['birr'] ?? 'Birr'); ?></span>
                    </div>

                    <div class="mb-3">
                        <label for="customer_name" class="form-label fw-bold"><?php echo htmlspecialchars($lang['your_name'] ?? 'Your Name'); ?></label>
                        <input type="text" class="form-control" id="customer_name" name="customer_name"
                               placeholder="<?php echo htmlspecialchars($lang['name_placeholder'] ?? 'Full Name'); ?>"
                               required autocomplete="name">
                        <div class="invalid-feedback"><?php echo htmlspecialchars($lang['name_required'] ?? 'Please enter your name.'); ?></div>
                    </div>

                    <div class="mb-4">
                        <label for="customer_email" class="form-label fw-bold"><?php echo htmlspecialchars($lang['your_email'] ?? 'Email (for receipt)'); ?></label>
                        <input type="email" class="form-control" id="customer_email" name="customer_email"
                               placeholder="you@example.com" autocomplete="email">
                        <div class="form-text"><?php echo htmlspecialchars($lang['email_optional'] ?? 'Optional.'); ?></div>
                    </div>

                    <div class="chapa-badge d-flex align-items-center justify-content-center gap-2 p-3 rounded-3 border mb-4">
                        <div>
                            <div class="fw-bold text-dark small"><?php echo htmlspecialchars($lang['pay_with_chapa'] ?? 'Pay securely with Chapa'); ?></div>
                            <div class="text-muted" style="font-size:.7rem;">Telebirr &middot; CBE Birr &middot; Bank Transfer &middot; Card</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3 rounded-pill fw-bold" id="submitOrderBtn">
                        <span class="spinner-border spinner-border-sm d-none me-2" id="submitSpinner"></span>
                        <i class="bi bi-lock-fill me-1"></i>
                        <?php echo htmlspecialchars($lang['pay_now'] ?? 'Pay Now'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast-container position-fixed bottom-0 start-50 translate-middle-x p-3 mb-4" style="z-index:1100;">
    <div id="statusToast" class="toast align-items-center text-bg-success border-0 rounded-pill shadow">
        <div class="d-flex">
            <div class="toast-body fw-bold px-4">
                <i class="bi bi-check-circle me-1"></i> <?php echo htmlspecialchars($lang['item_added'] ?? 'Item added!'); ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/js/app.js?v=5" defer></script>
</body>
</html>
