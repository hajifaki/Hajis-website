<?php
require_once 'config.php';
requireLogin();
requireAdmin();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="products_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Name', 'SKU', 'Category', 'Supplier', 'Stock', 'Reorder Level', 'Price USD', 'Price KES']);

$stmt = $pdo->query('SELECT * FROM products ORDER BY name');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['name'],
        $row['sku'],
        $row['category'],
        $row['supplier'],
        $row['stock'],
        $row['reorder_level'],
        $row['price_usd'],
        $row['price_usd'] * 155
    ]);
}
fclose($output);
exit;
