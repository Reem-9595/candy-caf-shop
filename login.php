<?php
require __DIR__ . '/config.php';
session_start();
$pdo = db();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $email = $_POST['email'] ?? '';
  $pass  = $_POST['password'] ?? '';

  $stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
  $stmt->execute([$email]);
  $user = $stmt->fetch();

  if($user && password_verify($pass, $user['password'])){
    $_SESSION['user'] = $user['name'];
    echo "<p>✅ Welcome, ".htmlspecialchars($user['name'])."! <a href='index.html'>Go to Homepage</a></p>";
    exit;
  } else {
    echo "<p>❌ Invalid login.</p>";
  }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login</title></head>
<body>
<h2>Login</h2>
<form method="post">
  <input type="email" name="email" placeholder="Email" required><br><br>
  <input type="password" name="password" placeholder="Password" required><br><br>
  <button type="submit">Login</button>
</form>
<p>No account? <a href="register.php">Register here</a></p>
<p><a href="index.html">← Back to store</a></p>
</body></html>
<?php exit; ?>
- --- IGNORE ---