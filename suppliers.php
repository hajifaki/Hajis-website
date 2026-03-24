<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $supplierId = (int)($_POST['supplier_id'] ?? 0);

    if ($action === 'delete' && $supplierId) {
        // Check if supplier is used in products
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE supplier = (SELECT name FROM suppliers WHERE id = :id)');
        $stmt->execute(['id' => $supplierId]);
        if ($stmt->fetchColumn() == 0) {
            $pdo->prepare('DELETE FROM suppliers WHERE id = :id')->execute(['id' => $supplierId]);
            $message = 'Supplier deleted successfully.';
        } else {
            $message = 'Cannot delete supplier with associated products.';
        }
    }
    header('Location: suppliers.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Manage Suppliers - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="assets/js/app.js" defer></script>
</head>
<body class="dashboard-page">
<div class="top-nav">
    <div class="brand">Gigomba Inventory</div>
    <div class="nav-right">Logged in as <strong><?= sanitize(currentUser()['username']); ?></strong> (<?= sanitize(currentUser()['role']); ?>)
      <a href="dashboard.php" class="btn btn-secondary small">Dashboard</a>
      <a href="logout.php" class="btn btn-secondary small">Logout</a>
    </div>
</div>

<main class="content-container">
    <header class="dashboard-header">
        <h1>Manage Suppliers</h1>
        <a href="add_supplier.php" class="btn btn-primary">+ Add Supplier</a>
    </header>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= sanitize($message); ?></div>
    <?php endif; ?>

    <section>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$suppliers): ?>
                    <tr><td colspan="5">No suppliers yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($suppliers as $supplier): ?>
                    <tr>
                        <td><?= sanitize($supplier['name']); ?></td>
                        <td><?= sanitize($supplier['contact']); ?></td>
                        <td><a href="mailto:<?= sanitize($supplier['email']); ?>"><?= sanitize($supplier['email']); ?></a></td>
                        <td><a href="tel:<?= sanitize($supplier['phone']); ?>"><?= sanitize($supplier['phone']); ?></a></td>
                        <td>
                            <a href="edit_supplier.php?id=<?= $supplier['id']; ?>" class="btn btn-secondary small">Edit</a>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="supplier_id" value="<?= $supplier['id']; ?>" />
                                <button type="submit" name="action" value="delete" class="btn btn-danger small" onclick="return confirm('Delete this supplier?');">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>