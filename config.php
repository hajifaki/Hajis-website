<?php
session_start();

// ---------- Adjust these constants to match your MySQL environment ---------
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'gigomba_inventory');
define('DB_USER', 'root');
define('DB_PASS', '');
// -------------------------------------------------------------------------

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
}

function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

function currentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'role' => $_SESSION['role'] ?? 'user',
    ];
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function requireAdmin() {
    if (!isLoggedIn() || ($_SESSION['role'] ?? 'user') !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

function sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

define('ADMIN_EMAIL', 'hajimwana26@gmail.com');
define('ADMIN_PHONE', '0794267082');

// Email settings (adjust for your SMTP if needed)
ini_set('sendmail_from', ADMIN_EMAIL);

function sendEmail($to, $subject, $message) {
    $headers = "From: " . ADMIN_EMAIL . "\r\n";
    $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    return mail($to, $subject, $message, $headers);
}

function logActivity($action, $details = '') {
    global $pdo;
    $userId = $_SESSION['user_id'] ?? null;
    $stmt = $pdo->prepare('INSERT INTO activity_log (user_id, action, details) VALUES (:user_id, :action, :details)');
    $stmt->execute(['user_id' => $userId, 'action' => $action, 'details' => $details]);
}
