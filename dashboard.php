<?php
require_once 'config.php';
requireLogin();

$stmt = $pdo->query('SELECT * FROM products ORDER BY created_at DESC');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalProducts = count($products);
$totalStock = array_reduce($products, fn($carry, $item) => $carry + (float)$item['stock'], 0);
$lowStockItems = array_filter($products, fn($item) => (float)$item['stock'] <= (float)$item['reorder_level']);
$lowCount = count($lowStockItems);

$totalValueUsd = array_reduce($products, fn($carry, $item) => $carry + ((float)$item['stock'] * (float)$item['price_usd']), 0);
$totalValueKes = $totalValueUsd * 155;

$categoryData = [];
$valueData = [];
foreach ($products as $p) {
    $cat = $p['category'];
    $val = (float)$p['stock'] * (float)$p['price_usd'];
    $categoryData[$cat] = ($categoryData[$cat] ?? 0) + (float)$p['stock'];
    $valueData[$p['name']] = $val;
}
arsort($valueData);
$valueData = array_slice($valueData, 0, 5, true); // Top 5

// Send low stock email if needed
if ($lowCount > 0) {
    $lastSent = file_exists('last_low_stock_email.txt') ? file_get_contents('last_low_stock_email.txt') : '';
    $today = date('Y-m-d');
    if ($lastSent !== $today) {
        $subject = "Low Stock Alert - Gigomba Inventory";
        $message = "<h2>Low Stock Alert</h2><p>The following items are low on stock:</p><ul>";
        foreach ($lowStockItems as $item) {
            $message .= "<li>{$item['name']} - {$item['stock']} left (Reorder: {$item['reorder_level']})</li>";
        }
        $message .= "</ul><p>Please restock soon.</p>";
        sendEmail(ADMIN_EMAIL, $subject, $message);
        file_put_contents('last_low_stock_email.txt', $today);
    }
}

$stmt = $pdo->query('SELECT COUNT(*) FROM users');
$totalUsers = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Dashboard - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/app.js" defer></script>
</head>
<body class="dashboard-page">
<div id="toast-container"></div>
<div class="top-nav">
    <div class="brand">Gigomba Inventory</div>
    <div class="nav-right">Logged in as <strong><?= sanitize(currentUser()['username']); ?></strong> (<?= sanitize(currentUser()['role']); ?>)
      <a href="logout.php" class="btn btn-secondary small">Logout</a>
    </div>
</div>

<main class="content-container">
    <header class="dashboard-header">
        <h1>Dashboard</h1>
        <div>
            <?php if (currentUser()['role'] === 'admin'): ?>
                <a href="users.php" class="btn btn-secondary">Manage Users</a>
                <a href="suppliers.php" class="btn btn-secondary">Manage Suppliers</a>
                <a href="activity_log.php" class="btn btn-secondary">Activity Log</a>
                <a href="settings.php" class="btn btn-secondary">Settings</a>
                <a href="add_product.php" class="btn btn-primary">+ Add Product</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="cards-grid">
        <article class="metric-card">
            <h3>Total Products</h3>
            <p><?= $totalProducts; ?></p>
        </article>
        <article class="metric-card">
            <h3>Total In Stock</h3>
            <p><?= $totalStock; ?></p>
        </article>
        <article class="metric-card">
            <h3>Low Stock</h3>
            <p><?= $lowCount; ?></p>
        </article>
        <article class="metric-card">
            <h3>Users</h3>
            <p><?= $totalUsers; ?></p>
        </article>
    </section>

    <section class="alert-panel <?= $lowCount > 0 ? 'alert-warning' : 'alert-success'; ?>">
        <?php if ($lowCount > 0): ?>
            <strong><?= $lowCount; ?> item(s) low stock:</strong>
            <?php foreach ($lowStockItems as $item): ?>
                <?= sanitize($item['name']); ?> (<?= sanitize($item['stock']); ?> left),
            <?php endforeach; ?>
        <?php else: ?>
            All good, no low-stock items at the moment.
        <?php endif; ?>
    </section>

    <section class="charts-row">
        <div class="chart-container">
            <h3>Stock by Category</h3>
            <canvas id="categoryChart"></canvas>
        </div>
        <div class="chart-container">
            <h3>Top Products by Value</h3>
            <canvas id="valueChart"></canvas>
        </div>
    </section>

    <section class="value-summary">
        <div class="metric-card">
            <h3>Total Value (USD)</h3>
            <p>$<?= number_format($totalValueUsd, 2); ?></p>
        </div>
        <div class="metric-card">
            <h3>Total Value (KES)</h3>
            <p>KES <?= number_format($totalValueKes, 2); ?></p>
        </div>
    </section>

    <section>
        <h2>Products</h2>
        <div class="section-actions">
            <div class="search-bar">
                <input type="text" id="product-search" placeholder="Search products..." />
            </div>
                <div>
                    <button id="bulk-delete" class="btn btn-danger small" style="display:none;">Delete Selected</button>
                    <a href="import_csv.php" class="btn btn-secondary small">Import CSV</a>
                    <a href="export_csv.php" class="btn btn-secondary small">Export CSV</a>
                </div>
        </div>
        <div class="table-responsive">
            <table class="data-table" id="products-table">
                <thead>
                    <tr>
                        <?php if (currentUser()['role'] === 'admin'): ?><th><input type="checkbox" id="select-all" /></th><?php endif; ?>
                        <th>Name</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <th>Reorder</th>
                        <th>Price USD</th>
                        <th>Price KES</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="products-tbody">
                <?php if (!$products): ?>
                    <tr><td colspan="9">No products yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <?php if (currentUser()['role'] === 'admin'): ?><td><input type="checkbox" class="product-checkbox" value="<?= $product['id']; ?>" /></td><?php endif; ?>
                        <td><?= sanitize($product['name']); ?></td>
                        <td><?= sanitize($product['sku']); ?></td>
                        <td><?= sanitize($product['category']); ?></td>
                        <td><?= sanitize($product['stock']); ?></td>
                        <td><?= sanitize($product['reorder_level']); ?></td>
                        <td>$<?= number_format($product['price_usd'], 2); ?></td>
                        <td>KES <?= number_format($product['price_usd'] * 155, 2); ?></td>
                        <td>
                            <?php if (currentUser()['role'] === 'admin'): ?>
                                <a href="edit_product.php?id=<?= $product['id']; ?>" class="btn btn-secondary small">Edit</a>
                                <a href="delete_product.php?id=<?= $product['id']; ?>" class="btn btn-danger small" onclick="return confirm('Delete this product?');">Delete</a>
                            <?php else: ?>
                                View Only
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<footer class="footer">
    <p>&copy; 2026 Gigomba Inventory System. Built with PHP & MySQL.</p>
</footer>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Toast function
    window.showToast = (message, type = 'success') => {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => container.removeChild(toast), 300);
        }, 3000);
    };

    // Category chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_keys($categoryData)); ?>,
            datasets: [{
                data: <?= json_encode(array_values($categoryData)); ?>,
                backgroundColor: ['#0f3b6f', '#1f9fa8', '#41c3b9', '#93c9d0', '#f4a261']
            }]
        },
        options: { responsive: true }
    });

    // Value chart
    const valueCtx = document.getElementById('valueChart').getContext('2d');
    new Chart(valueCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_keys($valueData)); ?>,
            datasets: [{
                label: 'Value (USD)',
                data: <?= json_encode(array_values($valueData)); ?>,
                backgroundColor: '#1f9fa8'
            }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });

    showToast('Welcome back, <?= sanitize(currentUser()['username']); ?>!', 'success');
});
</script>
</body>
</html>