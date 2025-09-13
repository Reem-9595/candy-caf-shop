<?php
require '/config.php'; 
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($name && $email && $pass) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users(name,email,password) VALUES(?,?,?)");

        try {
            $stmt->execute([$name,$email,$hash]);
            echo "<p>✅ Registration successful. <a href='login.php'>Login here</a></p>";
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // unique constraint (duplicate email)
                echo "<p>⚠️ This email is already registered.</p>";
            } else {
                echo "<p>❌ Error: ".$e->getMessage()."</p>";
            }
        }
    } else {
        echo "<p>⚠️ Please fill in all fields.</p>";
    }
}
?>

<h2>Create an Account</h2>
<form method="post">
  <input type="text" name="name" placeholder="Full Name" required><br><br>
  <input type="email" name="email" placeholder="Email Address" required><br><br>
  <input type="password" name="password" placeholder="Password" required><br><br>
  <button type="submit">Register</button>
</form>

<p>Already have an account? <a href="login.php">Login here</a></p>