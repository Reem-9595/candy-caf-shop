<?php
require __DIR__ . '/config.php';
$pdo = db();

$stmt = $pdo->query("
  SELECT p.id, p.name, p.description, p.price,
         (SELECT url FROM product_images WHERE product_id=p.id AND is_primary=1 LIMIT 1) AS image
  FROM products p
  WHERE p.is_active=1
  ORDER BY p.id DESC
  LIMIT 100
");
json(['products'=>$stmt->fetchAll()]);
