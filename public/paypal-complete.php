<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/logging.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['orderID'], $data['itemId'], $data['amount'])) {
    http_response_code(400);
    exit('Bad request');
}

$orderId = $data['orderID'];
$itemId  = (int)$data['itemId'];
$amount  = (float)$data['amount'];

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Not logged in');
}

$userId = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare('INSERT INTO orders (user_id, item_id, paypal_order_id, status, amount) 
                       VALUES (?, ?, ?, ?, ?)');
$stmt->execute([$userId, $itemId, $orderId, 'completed', $amount]);

// Log action
// get item title
$it = $pdo->prepare('SELECT title FROM items WHERE id = ?');
$it->execute([$itemId]);
$itemRow = $it->fetch();

log_action($pdo, $config, $userId, 'order_create', 'order', (int)$pdo->lastInsertId(), [
    'amount'     => $amount,
    'item_id'    => $itemId,
    'item_title' => $itemRow['title'] ?? 'Unknown',
    'paypal_id'  => $orderId,
]);


http_response_code(200);
echo json_encode(['status' => 'ok']);
