<?php
session_start();
$username = isset($_SESSION['welcome_user']) ? $_SESSION['welcome_user'] : 'Guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Welcome</title>
  <style>
    body { font-family: Arial, sans-serif; text-align: center; padding: 4rem; background: #f8f9fa; }
    .box { background: white; padding: 2rem; border-radius: 10px; display: inline-block; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
  </style>
</head>
<body>
  <div class="box">
    <h1>Welcome, <?php echo htmlspecialchars($username); ?>!</h1>
    <p>Your account has been created successfully.</p>
    <a href="login">Proceed to login</a>
  </div>
</body>
</html>
