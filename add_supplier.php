<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($name === '' || $contact === '' || $email === '' || $phone === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM suppliers WHERE name = :name');
        $stmt->execute(['name' => $name]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Supplier name already exists.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO suppliers (name, contact, email, phone) VALUES (:name, :contact, :email, :phone)');
            $stmt->execute(['name' => $name, 'contact' => $contact, 'email' => $email, 'phone' => $phone]);
            header('Location: suppliers.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Add Supplier - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="assets/js/app.js" defer></script>
</head>
<body class="form-page">
<div class="form-container">
    <h1>Add Supplier</h1>
    <a href="suppliers.php" class="btn btn-secondary small">Back to Suppliers</a>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error); ?></div>
    <?php endif; ?>

    <form id="supplier-form" method="post" novalidate>
        <div class="form-group">
            <label for="name">Supplier Name</label>
            <input type="text" id="name" name="name" required />
        </div>

        <div class="form-group">
            <label for="contact">Contact Person</label>
            <input type="text" id="contact" name="contact" required />
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required />
        </div>

        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" required />
        </div>

        <button type="submit" class="btn btn-primary">Save Supplier</button>
    </form>
</div>
</body>
</html>