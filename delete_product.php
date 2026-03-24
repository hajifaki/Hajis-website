<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_STRING);
if ($id) {
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    logActivity('Deleted product', "Product ID: $id");
}

header('Location: dashboard.php');
exit;
