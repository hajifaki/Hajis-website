<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_STRING);
if (!$id) {
    header('Location: suppliers.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$supplier = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$supplier) {
    header('Location: suppliers.php');
    exit;
}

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
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM suppliers WHERE name = :name AND id != :id');
        $stmt->execute(['name' => $name, 'id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Supplier name already exists.';
        } else {
            $stmt = $pdo->prepare('UPDATE suppliers SET name = :name, contact = :contact, email = :email, phone = :phone WHERE id = :id');
            $stmt->execute(['name' => $name, 'contact' => $contact, 'email' => $email, 'phone' => $phone, 'id' => $id]);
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
<title>Edit Supplier - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="assets/js/app.js" defer></script>
</head>
<body class="form-page">
<div class="form-container">
    <h1>Edit Supplier</h1>
    <a href="suppliers.php" class="btn btn-secondary small">Back to Suppliers</a>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error); ?></div>
    <?php endif; ?>

    <form id="supplier-form" method="post" novalidate>
        <div class="form-group">
            <label for="name">Supplier Name</label>
            <input type="text" id="name" name="name" required value="<?= sanitize($supplier['name']); ?>" />
        </div>

        <div class="form-group">
            <label for="contact">Contact Person</label>
            <input type="text" id="contact" name="contact" required value="<?= sanitize($supplier['contact']); ?>" />
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= sanitize($supplier['email']); ?>" />
        </div>

        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" required value="<?= sanitize($supplier['phone']); ?>" />
        </div>

        <button type="submit" class="btn btn-primary">Update Supplier</button>
    </form>
</div>
</body>
</html>