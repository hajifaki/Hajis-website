<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_STRING);
if (!$id) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $stock = filter_var($_POST['stock'] ?? 0, FILTER_VALIDATE_FLOAT);
    $reorder = filter_var($_POST['reorder_level'] ?? 0, FILTER_VALIDATE_FLOAT);
    $priceUsd = filter_var($_POST['price_usd'] ?? 0, FILTER_VALIDATE_FLOAT);

    if ($name === '' || $sku === '' || $category === '' || $stock === false || $reorder === false || $priceUsd === false) {
        $error = 'Please fill in all fields correctly.';
    } else {
        $stmt = $pdo->prepare('UPDATE products SET name = :name, sku = :sku, category = :category, stock = :stock, reorder_level = :reorder, price_usd = :price, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            'name' => $name,
            'sku' => $sku,
            'category' => $category,
            'stock' => $stock,
            'reorder' => $reorder,
            'price' => $priceUsd,
            'id' => $id,
        ]);

        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Edit Product - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="assets/js/app.js" defer></script>
</head>
<body class="form-page">
<div class="form-container">
    <h1>Edit Product</h1>
    <a href="dashboard.php" class="btn btn-secondary small">Back to Dashboard</a>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error); ?></div>
    <?php endif; ?>

    <form id="product-form" method="post" novalidate>
        <div class="form-group">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" required value="<?= sanitize($product['name']); ?>" />
        </div>

        <div class="form-group">
            <label for="sku">SKU</label>
            <input type="text" id="sku" name="sku" required value="<?= sanitize($product['sku']); ?>" />
        </div>

        <div class="form-group">
            <label for="category">Category</label>
            <input type="text" id="category" name="category" required value="<?= sanitize($product['category']); ?>" />
        </div>

        <div class="form-group">
            <label for="supplier">Supplier</label>
            <select id="supplier" name="supplier" required>
                <option value="">Select Supplier</option>
                <?php
                $suppliers = $pdo->query('SELECT name FROM suppliers ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
                foreach ($suppliers as $sup) {
                    $selected = ($sup === $product['supplier']) ? 'selected' : '';
                    echo '<option value="' . sanitize($sup) . '" ' . $selected . '>' . sanitize($sup) . '</option>';
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="stock">Stock</label>
            <input type="number" id="stock" name="stock" min="0" step="1" required value="<?= sanitize($product['stock']); ?>" />
        </div>

        <div class="form-group">
            <label for="reorder_level">Reorder Level</label>
            <input type="number" id="reorder_level" name="reorder_level" min="0" step="1" required value="<?= sanitize($product['reorder_level']); ?>" />
        </div>

        <div class="form-group">
            <label for="price_usd">Price (USD)</label>
            <input type="number" id="price_usd" name="price_usd" min="0" step="0.01" required value="<?= sanitize($product['price_usd']); ?>" />
        </div>

        <div class="form-group">
            <label for="price_kes">Price (KES)</label>
            <input type="text" id="price_kes" readonly value="<?= number_format($product['price_usd'] * 155, 2); ?>" />
        </div>

        <button type="submit" class="btn btn-primary">Update Product</button>
    </form>
</div>
</body>
</html>