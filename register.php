<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($username === '' || $password === '' || $confirm === '') {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Username is already taken.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role, created_at) VALUES (:username, :hash, :role, NOW())');
            $stmt->execute(['username' => $username, 'hash' => $hash, 'role' => 'user']);
            $success = 'Registration successful. Please log in.';

            // Notify admin
            $subject = "New User Registration - Gigomba Inventory";
            $message = "<h2>New User Registered</h2><p>Username: $username</p><p>Role: user</p><p>Time: " . date('Y-m-d H:i:s') . "</p>";
            sendEmail(ADMIN_EMAIL, $subject, $message);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Register - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="assets/js/app.js" defer></script>
</head>
<body class="auth-page">
<div class="auth-container">
    <h1>Create Account</h1>
    <p class="subtitle">Sign up for Gigomba Inventory</p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error) ?></div>
    <?php elseif ($success): ?>
        <div class="alert alert-success"><?= sanitize($success) ?></div>
    <?php endif; ?>

    <form id="register-form" method="post" novalidate>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required />
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6" />
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" />
        </div>

        <button type="submit" class="btn btn-primary">Register</button>
    </form>

    <p class="auth-links">Already have an account? <a href="index.php">Login</a></p>
</div>
</body>
</html>