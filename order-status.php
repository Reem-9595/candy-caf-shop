<?php
require __DIR__ . '/config.php';
$pdo = db();

if (isset($_GET['json']) && (int)$_GET['json'] === 1) {
  $oid = (int)($_GET['order_id'] ?? 0);
  header('Content-Type: application/json');
  echo json_encode(fetch_order($pdo,$oid));
  exit;
}

$oid = (int)($_GET['order_id'] ?? 0);
$order = $oid > 0 ? fetch_order($pdo, $oid) : null;

function fetch_order(PDO $pdo, int $id) {
  if ($id<=0) return null;
  $stmt = $pdo->prepare("SELECT o.id, o.status, o.subtotal, o.delivery_fee, o.discount, o.total, o.payment_method, o.created_at,
                                c.full_name, c.email, c.phone
                         FROM orders o
                         LEFT JOIN customers c ON c.id=o.customer_id
                         WHERE o.id=?");
  $stmt->execute([$id]);
  $ord = $stmt->fetch();
  if (!$ord) return null;

  $items = $pdo->prepare("SELECT i.qty, i.price, p.name,
                                 (SELECT url FROM product_images WHERE product_id=p.id AND is_primary=1 LIMIT 1) AS image
                          FROM order_items i
                          JOIN products p ON p.id=i.product_id
                          WHERE i.order_id=?");
  $items->execute([$id]); $items = $items->fetchAll();

  $pay = $pdo->prepare("SELECT provider, provider_ref, status, amount, currency, updated_at
                        FROM payments WHERE order_id=? ORDER BY id DESC LIMIT 1");
  $pay->execute([$id]); $payment = $pay->fetch();

  return ['order'=>$ord, 'items'=>$items, 'payment'=>$payment];
}
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Order Status • Candy Café</title>
  <style>
    :root{--ink:#1e1e2a;--sub:#6b7280;--pink:#ff6fae;--grape:#7b5cff;--cream:#fff6f9;}
    *{box-sizing:border-box} body{margin:0;font-family:Inter,system-ui,Arial;background:#fff;color:var(--ink)}
    .wrap{max-width:900px;margin:40px auto;padding:0 16px}
    h1{font-size:1.6rem;margin:0 0 12px}
    .card{background:#fff;border:1px solid #f1e7ef;border-radius:16px;box-shadow:0 8px 22px rgba(0,0,0,.05);padding:18px}
    .muted{color:#6b7280}
    form.lookup{display:flex;gap:10px;align-items:center;margin-bottom:16px}
    form.lookup input{padding:10px 12px;border:1px solid #e5ddea;border-radius:10px;width:220px}
    form.lookup button{padding:10px 14px;border-radius:999px;border:1px solid transparent;background:linear-gradient(90deg,var(--pink),var(--grape));color:#fff;cursor:pointer}
    .grid{display:grid;grid-template-columns:1.2fr .8fr;gap:16px}
    .pill{display:inline-block;padding:4px 10px;border-radius:999px;font-size:.85rem;font-weight:700;border:1px solid #eee}
    .items{display:flex;flex-direction:column;gap:10px}
    .row{display:grid;grid-template-columns:64px 1fr auto;gap:10px;align-items:center;border:1px solid #f3e9f1;border-radius:12px;padding:8px}
    .row img{width:64px;height:64px;border-radius:10px;object-fit:cover;background:#fafafa}
    .totals{margin-top:10px;border-top:1px dashed #e5e7eb;padding-top:10px}
    .totals .line{display:flex;justify-content:space-between;margin:4px 0}
    .totals .strong{font-weight:800}
    .box{border:1px solid #f3e9f1;border-radius:12px;padding:10px}
    a{color:#7b5cff;text-decoration:none}
    .small{font-size:.9rem}
    .center{display:flex;justify-content:center;margin-top:10px}
    @media(max-width:900px){.grid{grid-template-columns:1fr}}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Order Status</h1>
    <form class="lookup" method="get" action="order-status.php">
      <input type="number" name="order_id" placeholder="Order number" value="<?= $oid ? (int)$oid : '' ?>" required />
      <button type="submit">Check</button>
      <a href="index.html" style="margin-left:6px">← Back to store</a>
    </form>

    <?php if (!$order && $oid): ?>
      <div class="card">Order <strong>#<?= (int)$oid ?></strong> not found.</div>
    <?php elseif ($order):
      $o = $order['order']; $items = $order['items']; $p = $order['payment']; ?>
      <div class="grid">
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <div>
              <strong>Order #<?= (int)$o['id'] ?></strong>
              <div class="small muted">Placed: <?= h($o['created_at']) ?></div>
            </div>
            <span class="pill"><?= strtoupper(str_replace('_',' ', strtolower($o['status']))) ?></span>
          </div>
          <div class="items">
            <?php foreach ($items as $it): ?>
              <div class="row">
                <img src="<?= h($it['image'] ?: 'img/products/placeholder.svg') ?>" alt="">
                <div>
                  <div><strong><?= h($it['name']) ?></strong></div>
                  <div class="small muted">AED <?= number_format((float)$it['price'],2) ?> × <?= (int)$it['qty'] ?></div>
                </div>
                <div><strong>AED <?= number_format((float)$it['price']*$it['qty'],2) ?></strong></div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="totals">
            <div class="line"><span>Subtotal</span><span>AED <?= number_format((float)$o['subtotal'],2) ?></span></div>
            <div class="line"><span>Delivery</span><span>AED <?= number_format((float)($o['delivery_fee'] ?? 0),2) ?></span></div>
            <div class="line"><span>Discount</span><span>- AED <?= number_format((float)($o['discount'] ?? 0),2) ?></span></div>
            <div class="line strong"><span>Total</span><span>AED <?= number_format((float)$o['total'],2) ?></span></div>
          </div>
        </div>

        <div class="card">
          <div class="box">
            <div><strong>Payment</strong> <span class="muted small">(<?= h(strtoupper(str_replace('_',' ',$o['payment_method']))) ?>)</span></div>
            <div>Status:
              <?php if ($p): ?>
                <span class="pill"><?= strtoupper(h($p['status'])) ?></span>
              <?php else: ?>
                <span class="pill">AWAITING</span>
              <?php endif; ?>
            </div>
            <?php if ($p): ?>
              <div class="small muted">Provider: <?= h($p['provider']) ?> • Ref: <?= h($p['provider_ref'] ?: '—') ?></div>
              <div class="small muted">Updated: <?= h($p['updated_at']) ?></div>
            <?php endif; ?>
          </div>

          <div class="center">
            <a href="index.html">← Continue shopping</a>
          </div>
        </div>
      </div>

      <script>
        (function(){
          const finalStates = new Set(['paid','failed','cancelled','refunded','completed']);
          const oid = <?= (int)$o['id'] ?>;
          function refresh(){
            fetch('order-status.php?json=1&order_id='+oid)
              .then(r=>r.json())
              .then(data=>{
                if(!data || !data.order) return;
                const st = (data.order.status||'').toLowerCase();
                if(finalStates.has(st)) return;
                location.reload();
              })
              .catch(()=>{});
          }
          setTimeout(refresh, 5000);
        })();
      </script>
    <?php else: ?>
      <div class="card"><p class="muted">Tip: after paying, click “View Order Status” to see updates.</p></div>
    <?php endif; ?>
  </div>
</body>
</html>
