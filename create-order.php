<?php
require __DIR__ . '/config.php';
$pdo = db();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) json(['error'=>'Invalid JSON'], 400);

$customer = $input['customer'] ?? [];
$items    = $input['items'] ?? [];
$method   = $input['payment_method'] ?? 'card';
$delivery_method = $input['delivery_method'] ?? 'delivery';
$address  = $input['address'] ?? [];
$notes    = substr($input['notes'] ?? '', 0, 250);

if (!$items || !is_array($items)) json(['error'=>'No items'], 400);

$pdo->beginTransaction();
try {
  // upsert customer by email
  $email = isset($customer['email']) ? strtolower(trim($customer['email'])) : null;
  $phone = $customer['phone'] ?? null;
  $name  = $customer['full_name'] ?? null;

  $cid = null;
  if ($email) {
    $q = $pdo->prepare("SELECT id FROM customers WHERE email=?");
    $q->execute([$email]);
    $cid = $q->fetchColumn();
  }
  if (!$cid) {
    $ins = $pdo->prepare("INSERT INTO customers(email,phone,full_name) VALUES(?,?,?)");
    $ins->execute([$email,$phone,$name]);
    $cid = (int)$pdo->lastInsertId();
  }

  // compute totals
  $subtotal = 0;
  $details = [];
  foreach ($items as $it) {
    $pid = (int)($it['product_id'] ?? 0);
    $qty = max(1, (int)($it['qty'] ?? 1));
    $p = $pdo->prepare("SELECT id, price FROM products WHERE id=? AND is_active=1");
    $p->execute([$pid]);
    $row = $p->fetch();
    if (!$row) continue;
    $subtotal += $row['price'] * $qty;
    $details[] = ['product_id'=>$pid,'qty'=>$qty,'price'=>$row['price']];
  }
  if (!$details) json(['error'=>'Invalid items'], 400);

  $delivery_fee = ($delivery_method === 'delivery' && $subtotal < 80) ? 12.00 : 0.00;
  $discount = 0.00;
  $total = max(0, $subtotal + $delivery_fee - $discount);

  // order
  $ins = $pdo->prepare("INSERT INTO orders(customer_id,subtotal,delivery_fee,discount,total,payment_method,status,created_at)
                        VALUES (?,?,?,?,?,?, 'awaiting_payment', NOW())");
  $ins->execute([$cid,$subtotal,$delivery_fee,$discount,$total,$method]);
  $order_id = (int)$pdo->lastInsertId();

  // items
  $itIns = $pdo->prepare("INSERT INTO order_items(order_id,product_id,qty,price) VALUES (?,?,?,?)");
  foreach ($details as $d) $itIns->execute([$order_id,$d['product_id'],$d['qty'],$d['price']]);

  // payment init
  $provider = null; $redirect = null;
  if (in_array($method, ['card','apple_pay','google_pay'])) {
    $provider = 'checkout_redirect';
    $redirect = "pay/redirect.php?order_id=".$order_id;
  } elseif ($method === 'bnpl') {
    $provider = 'bnpl';
    $redirect = "pay/bnpl.php?order_id=".$order_id;
  } else { // cod
    $provider = 'cod';
  }

  // payment row
  $pay = $pdo->prepare("INSERT INTO payments(order_id,provider,status,amount,currency) VALUES (?,?,?,?,?)");
  $status = ($method==='cod') ? 'succeeded' : 'initiated';
  $pay->execute([$order_id,$provider,$status,$total,'AED']);

  if ($method === 'cod') {
    $pdo->prepare("UPDATE orders SET status='paid' WHERE id=?")->execute([$order_id]);
  }

  $pdo->commit();
  json(['order_id'=>$order_id,'total'=>$total,'next_action'=>$redirect?'redirect':'none','redirect_url'=>$redirect]);
} catch(Exception $e){
  $pdo->rollBack();
  json(['error'=>$e->getMessage()], 500);
}
?>