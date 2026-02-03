<?php
require_once __DIR__ . "/core/init.php";

$errors = [];
$success = false;
$welcomeMsg = '';

$old = [
    'username' => '',
    'email' => ''
];

/**
 * CSRF TOKEN
 */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF CHECK
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf']) {
        $errors['general'] = "Invalid form submission.";
    }

    // Preserve old values
    $old['username'] = trim($_POST['username'] ?? '');
    $old['email']    = trim($_POST['email'] ?? '');

    /**
     * USERNAME VALIDATION
     */
    if (empty($old['username'])) {
        $errors['username'] = "A username is required";
    } elseif (!preg_match("/^[a-zA-Z0-9_]{3,20}$/", $old['username'])) {
        $errors['username'] = "Username must be 3–20 characters (letters, numbers, underscores)";
    } else {
        $query = "SELECT id FROM users WHERE username = :username LIMIT 1";
        if (query($query, ['username' => $old['username']])) {
            $errors['username'] = "This username is already taken";
        }
    }

    /**
     * EMAIL VALIDATION
     */
    if (empty($old['email'])) {
        $errors['email'] = "An email is required";
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Email is not valid";
    } else {
        $query = "SELECT id FROM users WHERE email = :email LIMIT 1";
        if (query($query, ['email' => $old['email']])) {
            $errors['email'] = "This email is already in use";
        }
    }

    /**
     * PASSWORD VALIDATION
     */
    if (empty($_POST['password'])) {
        $errors['password'] = "A password is required";
    } elseif (strlen($_POST['password']) < 8) {
        $errors['password'] = "Password must be at least 8 characters";
    } elseif (
        !preg_match('/[A-Z]/', $_POST['password']) ||
        !preg_match('/[a-z]/', $_POST['password']) ||
        !preg_match('/[0-9]/', $_POST['password'])
    ) {
        $errors['password'] = "Password must include uppercase, lowercase, and a number";
    } elseif ($_POST['password'] !== ($_POST['retype_password'] ?? '')) {
        $errors['password'] = "Passwords do not match";
    }

    /**
     * TERMS
     */
    if (empty($_POST['terms'])) {
        $errors['terms'] = "Please accept the terms and conditions";
    }

    /**
     * SAVE USER
     */
    if (empty($errors)) {

        $data = [
            'username' => $old['username'],
            'email'    => $old['email'],
            'role'     => 'user',
            'password' => password_hash($_POST['password'], PASSWORD_DEFAULT),
        ];

        $query = "INSERT INTO users (username, email, password, role)
                  VALUES (:username, :email, :password, :role)";

        if (query($query, $data)) {
            $success = true;
            $welcomeMsg = "Welcome, " . htmlspecialchars($old['username']) .
                "! Your account has been created successfully. Redirecting to login...";

            $old = ['username' => '', 'email' => ''];

            header("refresh:3;url=login.php");
            exit;
        } else {
            $errors['general'] = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Account</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- CUSTOM CSS -->
    <link rel="stylesheet" href="./signup.css">
</head>
<body>

<section class="register d-flexx">

    <div class="reg_details d-flexx">
        <div class="reg_del_cont">

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $welcomeMsg ?></div>
            <?php endif; ?>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger"><?= $errors['general'] ?></div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="post">

                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">

                <h1>Get Started Now</h1>
                <h4>Create your account to continue</h4>

                <div class="mb-3">
                    <label>Username</label>
                    <input type="text" name="username"
                        value="<?= htmlspecialchars($old['username']) ?>"
                        class="form-control <?= !empty($errors['username']) ? 'is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= $errors['username'] ?? '' ?></div>
                </div>

                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="email"
                        value="<?= htmlspecialchars($old['email']) ?>"
                        class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= $errors['email'] ?? '' ?></div>
                </div>

                <div class="mb-3">
                    <label>Password</label>
                    <input type="password" name="password"
                        class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>">
                    <div class="invalid-feedback"><?= $errors['password'] ?? '' ?></div>
                </div>

                <div class="mb-3">
                    <label>Retype Password</label>
                    <input type="password" name="retype_password"
                        class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>">
                </div>

                <div class="mb-3">
                    <input type="checkbox" name="terms"> I agree to the terms & policy
                    <div class="text-danger"><?= $errors['terms'] ?? '' ?></div>
                </div>

                <button class="btn btn-primary w-100">Create Account</button>

            </form>
            <?php endif; ?>

            <p class="mt-3">Already have an account?
                <a href="login" class="link">Sign in</a>
            </p>

        </div>
    </div>

        <div class="reg_img">
          <img src="assets/images/nanny.jpg" alt="">
        </div>
</section>

</body>
</html>
