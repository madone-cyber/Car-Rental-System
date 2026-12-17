<?php
// Customer-only access control for customer pages and actions.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== 'customer') {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        $_SESSION = [];
        header("Location: index.php");
    }
    exit();
}
?>
