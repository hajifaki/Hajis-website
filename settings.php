<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$message = '';
$rate = 155; // default

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['rate'])) {
        $newRate = filter_var($_POST['rate'] ?? 155, FILTER_VALIDATE_FLOAT);
        if ($newRate && $newRate > 0) {
            file_put_contents('exchange_rate.txt', $newRate);
            $message = 'Exchange rate updated.';
            $rate = $newRate;
        } else {
            $message = 'Invalid rate.';
        }
    } elseif (isset($_POST['test_email'])) {
        $subject = "Test Email - Gigomba Inventory";
        $message = "<h2>Test Email</h2><p>This is a test email from your inventory system.</p><p>Sent at: " . date('Y-m-d H:i:s') . "</p>";
        if (sendEmail(ADMIN_EMAIL, $subject, $message)) {
            $message = 'Test email sent successfully.';
        } else {
            $message = 'Failed to send test email.';
        }
    }
} else {
    if (file_exists('exchange_rate.txt')) {
        $rate = (float)file_get_contents('exchange_rate.txt');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Settings - Gigomba Inventory</title>
<link rel="stylesheet" href="assets/css/style.css" />
<script src="assets/js/app.js" defer></script>
</head>
<body class="form-page">
<div class="form-container">
    <h1>Settings</h1>
    <a href="dashboard.php" class="btn btn-secondary small">Back to Dashboard</a>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= sanitize($message); ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="form-group">
            <label for="rate">USD to KES Exchange Rate</label>
            <input type="number" id="rate" name="rate" min="1" step="0.01" value="<?= $rate; ?>" required />
        </div>

        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>

    <hr>

    <h2>Test Email</h2>
    <form method="post">
        <button type="submit" name="test_email" class="btn btn-secondary">Send Test Email</button>
    </form>
</div>
</body>
</html>