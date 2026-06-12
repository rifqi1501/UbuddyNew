<?php
require_once 'config.php';

if (isLoggedIn()) {
    $stmt = $conn->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();
}

$_SESSION = [];
session_destroy();
setcookie('remember_token', '', time() - 3600, '/');

echo json_encode(['success' => true]);
exit;
?>