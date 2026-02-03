<?php
// C:\xampp\htdocs\iaomai_healthcare_services\app\login.php

require_once __DIR__ . "/core/init.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors  = [];
$success = false;
$old     = ['email' => ''];

/*
|--------------------------------------------------------------------------
| CSRF TOKEN
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/*
|--------------------------------------------------------------------------
| HANDLE FORM SUBMISSION
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* CSRF CHECK */
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf']) {
        die('Invalid CSRF token');
    }

    $old['email'] = trim($_POST['email'] ?? '');

    /* EMAIL VALIDATION */
    if (empty($old['email'])) {
        $errors['email'] = "Email is required";
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email address";
    }

    /* PASSWORD VALIDATION */
    if (empty($_POST['password'])) {
        $errors['password'] = "Password is required";
    }

    if (empty($errors)) {

        $query = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $user  = query($query, ['email' => $old['email']]);

        /* BRUTE FORCE PROTECTION */
        sleep(1);

        if (!$user || !password_verify($_POST['password'], $user[0]['password'])) {

            $errors['general'] = "Wrong email or password";

        } else {

            /* AUTHENTICATE USER */
            authenticate($user[0]);
            $success = true;

            /*
            |--------------------------------------------------------------------------
            | REMEMBER ME (30 DAYS)
            |--------------------------------------------------------------------------
            */
            if (!empty($_POST['remember'])) {

                $token = bin2hex(random_bytes(32));
                $hashedToken = password_hash($token, PASSWORD_DEFAULT);
                $expiry = date('Y-m-d H:i:s', strtotime('+30 days'));

                query(
                    "UPDATE users SET remember_token = :token, remember_expiry = :expiry WHERE id = :id",
                    [
                        'token'  => $hashedToken,
                        'expiry'=> $expiry,
                        'id'    => $user[0]['id']
                    ]
                );

                setcookie(
                    'remember_me',
                    $user[0]['id'] . ':' . $token,
                    time() + (86400 * 30),
                    '/',
                    '',
                    true,
                    true
                );
            }

            header("refresh:2;url=/healthcare_blog/app/pages/home.php");
            exit;
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
</head>

<body>

<section class="register d-flexx">
<div class="reg_details d-flexx">
<div class="reg_del_cont">

<?php if ($success): ?>
    <div class="alert alert-success">
        Login successful! Redirecting...
    </div>
<?php endif; ?>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-danger">
        <?= $errors['general'] ?>
    </div>
<?php endif; ?>

<?php if (!$success): ?>
<form method="post">

<input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">

<h1>Welcome back!</h1>
<h4>Enter your credentials to access your account</h4>

<div class="form-group">
    <label>Email address</label>
    <input type="email" name="email"
        value="<?= htmlspecialchars($old['email']) ?>"
        class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>">
    <?php if (!empty($errors['email'])): ?>
        <div class="invalid-feedback"><?= $errors['email'] ?></div>
    <?php endif; ?>
</div>

<div class="form-group">
    <label>Password</label>
    <input type="password" name="password"
        class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>">
    <?php if (!empty($errors['password'])): ?>
        <div class="invalid-feedback"><?= $errors['password'] ?></div>
    <?php endif; ?>
</div>

<div class="form-group d-flexx" style="justify-content:start;">
    <input type="checkbox" name="remember" class="me-2">
    <label>Remember me for 30 days</label>
</div>

<button class="btn btn-primary w-100">Login</button>

</form>
<?php endif; ?>

</div>
</div>

<div class="reg_img">
    <img src="assets/images/nurse_supporrt.jpg" alt="">
</div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
