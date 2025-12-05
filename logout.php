<?php
require_once 'config/config.php';
require_once 'includes/session.php';

if (isset($_SESSION['user_id'])) {
    $stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description, ip_address) VALUES (?, 'Logout', 'User logged out', ?)");
    $ip_address = $_SERVER['REMOTE_ADDR'];
    mysqli_stmt_bind_param($stmt, "is", $_SESSION['user_id'], $ip_address);
    mysqli_stmt_execute($stmt);
}

logout_user();
?>