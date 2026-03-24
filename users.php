<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$users = $pdo->query('SELECT id, username, role, created_at FROM users ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'delete' && $userId) {
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = :id');
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && $user['role'] !== 'admin') {
            $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
            $message = 'User deleted successfully.';
        } else {
            $message = 'Cannot delete admin users.';
        }
    } elseif ($action === 'promote' && $userId) {
        $pdo->prepare('UPDATE users SET role = "admin" WHERE id = :id')->execute(['id' => $userId]);
        $message = 'User promoted to admin.';
    } elseif ($action === 'demote' && $userId) {
        $pdo->prepare('UPDATE users SET role = "user" WHERE id = :id')->execute(['id' => $userId]);
        $message = 'User demoted to user.';
    }
    // Redirect to refresh
    header('Location: users.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Manage Users - Gigomba Inventory</title>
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
        <h1>Manage Users</h1>
    </header>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= sanitize($message); ?></div>
    <?php endif; ?>

    <section>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= sanitize($user['username']); ?></td>
                        <td><?= sanitize($user['role']); ?></td>
                        <td><?= sanitize($user['created_at']); ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?= $user['id']; ?>" />
                                <?php if ($user['role'] === 'user'): ?>
                                    <button type="submit" name="action" value="promote" class="btn btn-secondary small">Promote</button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="demote" class="btn btn-secondary small">Demote</button>
                                <?php endif; ?>
                                <button type="submit" name="action" value="delete" class="btn btn-danger small" onclick="return confirm('Delete this user?');">Delete</button>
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