<?php
require __DIR__ . '/config.php';
$pdo = db();

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) { http_response_code(400); echo json_encode(['error'=>'Invalid']); exit; }

$order_id = (int)($body['order_id'] ?? 0);
$status   = $body['status'] ?? 'failed';
$ref      = $body['provider_ref'] ?? null;

$pdo->prepare("UPDATE payments SET status=?, provider_ref=? WHERE order_id=?")
    ->execute([$status,$ref,$order_id]);

if ($status === 'succeeded') {
  $pdo->prepare("UPDATE orders SET status='paid' WHERE id=?")->execute([$order_id]);
} elseif ($status === 'failed') {
  $pdo->prepare("UPDATE orders SET status='failed' WHERE id=?")->execute([$order_id]);
}

header('Content-Type: application/json');
echo json_encode(['ok'=>true]);
exit;
?>