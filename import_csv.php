<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv'])) {
    $file = $_FILES['csv']['tmp_name'];
    if (($handle = fopen($file, 'r')) !== false) {
        $header = fgetcsv($handle);
        $count = 0;
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) >= 6) {
                $name = trim($data[0]);
                $sku = trim($data[1]);
                $category = trim($data[2]);
                $supplier = trim($data[3]);
                $stock = (float)$data[4];
                $price = (float)$data[5];
                $reorder = isset($data[6]) ? (float)$data[6] : 5;

                if ($name && $sku) {
                    try {
                        $stmt = $pdo->prepare('INSERT INTO products (name, sku, category, supplier, stock, reorder_level, price_usd) VALUES (:name, :sku, :cat, :sup, :stock, :reorder, :price)');
                        $stmt->execute(['name' => $name, 'sku' => $sku, 'cat' => $category, 'sup' => $supplier, 'stock' => $stock, 'reorder' => $reorder, 'price' => $price]);
                        $count++;
                        logActivity('Imported product', "Product: $name (SKU: $sku)");
                    } catch (Exception $e) {
                        // Skip duplicates or errors
                    }
                }
            }
        }
        fclose($handle);
        $message = "Imported $count products.";
    } else {
        $message = 'Error reading file.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Import CSV - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="assets/js/app.js" defer></script>
</head>
<body class="form-page">
<div class="form-container">
    <h1>Import Products from CSV</h1>
    <a href="dashboard.php" class="btn btn-secondary small">Back to Dashboard</a>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= sanitize($message); ?></div>
    <?php endif; ?>

    <p>CSV format: Name,SKU,Category,Supplier,Stock,PriceUSD,ReorderLevel (optional)</p>

    <form method="post" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="csv">Select CSV File</label>
            <input type="file" id="csv" name="csv" accept=".csv" required />
        </div>

        <button type="submit" class="btn btn-primary">Import</button>
    </form>
</div>
</body>
</html>