<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$logs = $pdo->query('SELECT l.*, u.username FROM activity_log l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Activity Log - Gigomba Inventory</title>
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
        <h1>Activity Log</h1>
    </header>

    <section>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$logs): ?>
                    <tr><td colspan="4">No activity yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= sanitize($log['username'] ?? 'System'); ?></td>
                        <td><?= sanitize($log['action']); ?></td>
                        <td><?= sanitize($log['details']); ?></td>
                        <td><?= sanitize($log['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>