<?php
require __DIR__ . '/../config.php';
$pdo = db();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) { http_response_code(400); echo "Invalid order_id"; exit; }

$stmt = $pdo->prepare("SELECT o.id, o.total, o.status, o.payment_method, c.full_name, c.email
                       FROM orders o LEFT JOIN customers c ON c.id=o.customer_id WHERE o.id=?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); echo "Order not found"; exit; }

$total = number_format((float)$order['total'],2);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Secure Payment • Candy Café</title>
  <style>
    :root{--ink:#1e1e2a;--pink:#ff6fae;--grape:#7b5cff;}
    *{box-sizing:border-box} body{margin:0;font-family:Inter,system-ui,Arial;background:#fff}
    .wrap{max-width:560px;margin:48px auto;padding:24px}
    .card{background:#fff;border:1px solid #f1e7ef;border-radius:16px;box-shadow:0 8px 22px rgba(0,0,0,.05);padding:20px}
    h1{font-size:1.35rem;margin:0 0 8px;color:var(--ink)}
    .muted{color:#6b7280}
    .row{display:flex;justify-content:space-between;margin:8px 0}
    .total{border-top:1px dashed #e5ddea;margin-top:10px;padding-top:10px;font-weight:800}
    .paybox{margin-top:16px;display:grid;gap:10px}
    .btn{padding:12px 16px;border-radius:999px;border:1px solid transparent;cursor:pointer;font-weight:600}
    .btn-primary{background:linear-gradient(90deg,var(--pink),var(--grape));color:#fff}
    .btn-ghost{background:#fff;border-color:#e9e1ef;color:#7b5cff}
    .badges img{height:22px;margin-right:8px}
    .result{margin-top:14px;padding:12px;border:1px solid #e5e7eb;border-radius:12px;display:none}
    a{color:#7b5cff;text-decoration:none}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>Secure Payment</h1>
      <div class="row"><span>Order #</span><strong><?= (int)$order['id'] ?></strong></div>
      <div class="row"><span>Customer</span><strong><?= htmlspecialchars($order['full_name'] ?? 'Guest') ?></strong></div>
      <div class="row"><span>Email</span><strong><?= htmlspecialchars($order['email'] ?? '-') ?></strong></div>
      <div class="row"><span>Method</span><strong><?= htmlspecialchars(strtoupper(str_replace('_',' ',$order['payment_method']))) ?></strong></div>
      <div class="row total"><span>Total</span><strong>AED <?= $total ?></strong></div>

      <div class="badges" style="margin:12px 0;">
        <img src="../visa.svg" alt="Visa">
        <img src="../mastercard.svg" alt="Mastercard">
        <img src="../amex.svg" alt="American Express">
        <img src="../applepay.svg" alt="Apple Pay">
        <img src="../googlepay.svg" alt="Google Pay">
        <img src="../3ds.svg" alt="3-D Secure">
        <img src="../pci.svg" alt="PCI DSS">
      </div>

      <div class="paybox">
        <button class="btn btn-primary" id="payNow">Pay Now</button>
        <button class="btn btn-ghost" id="fail">Fail Payment</button>
        <button class="btn btn-ghost" id="cancel">Cancel</button>
      </div>

      <div id="result" class="result"></div>
      <p class="muted" style="margin-top:10px;">By proceeding you agree to our <a href="../terms.html">Terms</a> & <a href="../refunds.html">Refunds</a>.</p>
      <p style="text-align:center;margin-top:8px;"><a href="../order-status.php?order_id=<?= (int)$order['id'] ?>">View Order Status</a></p>
    </div>
    <p style="text-align:center;margin-top:12px;"><a href="../index.html">← Back to store</a></p>
  </div>

  <script>
    const orderId = <?= (int)$order_id ?>;
    function postWebhook(status){
      const ref = 'gw_' + Math.random().toString(36).slice(2,10);
      return fetch('../api/payment-webhook.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ order_id: orderId, status, provider_ref: ref })
      }).then(r=>r.ok ? r.json() : Promise.reject(new Error('Webhook failed')));
    }
    function showResult(msg, ok=true){
      const box = document.getElementById('result');
      box.style.display = 'block';
      box.style.borderColor = ok ? '#d1fae5' : '#fee2e2';
      box.style.background = ok ? '#ecfdf5' : '#fef2f2';
      box.style.color = ok ? '#065f46' : '#991b1b';
      box.innerHTML = msg;
    }
    document.getElementById('payNow').onclick=async()=>{
      try{ await postWebhook('succeeded');
        showResult('✅ Payment succeeded!<br><br><a href="../order-status.php?order_id='+orderId+'">View Order Status</a>', true);
      }catch(e){ showResult('❌ Could not confirm payment.', false); }
    };
    document.getElementById('fail').onclick=async()=>{
      try{ await postWebhook('failed'); showResult('❌ Payment failed.', false);
      }catch(e){ showResult('❌ Update error.', false); }
    };
    document.getElementById('cancel').onclick=()=>{ location.href='../index.html?canceled=1'; };
  </script>
</body>
</html>
