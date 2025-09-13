<?php
require __DIR__ . '/../config.php';
$pdo = db();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) { http_response_code(400); echo "Invalid order_id"; exit; }

$stmt = $pdo->prepare("SELECT o.id, o.total, o.status, c.full_name, c.email
                       FROM orders o LEFT JOIN customers c ON c.id=o.customer_id WHERE o.id=?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); echo 'Order not found'; exit; }
$total = number_format((float)$order['total'],2);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>BNPL Checkout • Candy Café</title>
  <style>
    body{font-family:Inter,Arial,sans-serif;background:#fdfcff;margin:0}
    .wrap{max-width:560px;margin:48px auto;padding:24px}
    .card{background:#fff;border:1px solid #eee;border-radius:16px;box-shadow:0 8px 22px rgba(0,0,0,.05);padding:20px}
    h1{font-size:1.3rem;margin:0 0 10px}
    .row{display:flex;justify-content:space-between;margin:8px 0}
    .total{border-top:1px dashed #ddd;padding-top:8px;margin-top:6px;font-weight:bold}
    .btn{padding:12px 16px;border-radius:999px;cursor:pointer;font-weight:600;border:0}
    .btn-approve{background:#16a34a;color:#fff}
    .btn-decline{background:#dc2626;color:#fff}
    .result{margin-top:14px;padding:12px;border-radius:12px;display:none}
    a{color:#7b5cff;text-decoration:none}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>Pay Later with Tabby / Tamara</h1>
      <div class="row"><span>Order #</span><strong><?= (int)$order['id'] ?></strong></div>
      <div class="row total"><span>Total</span><strong>AED <?= $total ?></strong></div>

      <div style="display:flex;gap:12px;margin-top:16px;">
        <button class="btn btn-approve" id="approve">Approve</button>
        <button class="btn btn-decline" id="decline">Decline</button>
      </div>

      <div id="result" class="result"></div>
      <p style="margin-top:10px;"><a href="../order-status.php?order_id=<?= (int)$order['id'] ?>">View Order Status</a></p>
    </div>
    <p style="text-align:center;margin-top:12px;"><a href="../index.html">← Back to store</a></p>
  </div>

<script>
const orderId = <?= (int)$order_id ?>;
function postWebhook(status){
  const ref = 'bnpl_' + Math.random().toString(36).slice(2,10);
  return fetch('../api/payment-webhook.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ order_id: orderId, status, provider_ref: ref })
  }).then(r=>r.ok ? r.json() : Promise.reject(new Error('Webhook failed')));
}
function show(msg, ok=true){
  const box = document.getElementById('result');
  box.style.display='block';
  box.style.background=ok?'#ecfdf5':'#fef2f2';
  box.style.color=ok?'#065f46':'#991b1b';
  box.innerHTML=msg;
}
document.getElementById('approve').onclick=async()=>{
  try{ await postWebhook('succeeded'); show('✅ BNPL Approved & Order Paid'); }
  catch(e){ show('❌ Could not confirm payment', false); }
};
document.getElementById('decline').onclick=async()=>{
  try{ await postWebhook('failed'); show('❌ BNPL Declined', false); }
  catch(e){ show('❌ Error updating order', false); }
};
</script>
</body>
</html>
<?php exit; ?>