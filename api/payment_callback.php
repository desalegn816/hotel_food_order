<?php
// api/payment_callback.php - Chapa webhook handler
require_once '../config/database.php';

header('Content-Type: application/json');

// Chapa sends a POST webhook with JSON body
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

// Also support GET redirect from Chapa (return_url)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['trx_ref'])) {
    $tx_ref = $_GET['trx_ref'];
    verifyAndUpdate($pdo, $tx_ref);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Webhook: Chapa sends { event, data: { tx_ref, status, ... } }
    $tx_ref = $data['data']['tx_ref'] ?? ($data['tx_ref'] ?? null);
    if ($tx_ref) {
        verifyAndUpdate($pdo, $tx_ref);
    } else {
        echo json_encode(['success' => false, 'message' => 'Missing tx_ref']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);

function verifyAndUpdate(PDO $pdo, string $tx_ref): void {
    // Verify with Chapa API
    $ch = curl_init(CHAPA_API_URL . '/transaction/verify/' . urlencode($tx_ref));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . CHAPA_SECRET_KEY],
        CURLOPT_TIMEOUT        => 30,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result['status']) && $result['status'] === 'success' &&
        isset($result['data']['status']) && $result['data']['status'] === 'success') {

        $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE chapa_tx_ref = ? AND status = 'pending'");
        $stmt->execute([$tx_ref]);
        echo json_encode(['success' => true, 'message' => 'Payment verified and recorded']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Payment verification failed']);
    }
}
