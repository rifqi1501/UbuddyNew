<?php
// ══════════════════════════════════════════
//  UBuddy — php/send_message.php
//  Saves message to messages table
//  Used by contact_seller.html
// ══════════════════════════════════════════
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}
if (!isLoggedIn()) {
    respond(false, 'Sila log masuk untuk hantar mesej.', ['redirect' => '../login.html']);
}

$receiver_id = (int)($_POST['receiver_id'] ?? 0);
$product_id  = (int)($_POST['product_id']  ?? 0) ?: null;
$body        = trim($_POST['message']      ?? '');
$sender_id   = $_SESSION['user_id'];

if (!$receiver_id)    respond(false, 'Penerima tidak sah.');
if (!$body)           respond(false, 'Mesej tidak boleh kosong.');
if (strlen($body) > 1000) respond(false, 'Mesej terlalu panjang (max 1000 aksara).');
if ($sender_id === $receiver_id) respond(false, 'Anda tidak boleh hantar mesej kepada diri sendiri.');

// Verify receiver exists
$rStmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND is_active = 1");
$rStmt->bind_param('i', $receiver_id);
$rStmt->execute();
$rStmt->store_result();
if ($rStmt->num_rows === 0) respond(false, 'Penerima tidak dijumpai.');
$rStmt->close();

// Insert message
$mStmt = $conn->prepare("
    INSERT INTO messages (sender_id, receiver_id, product_id, body)
    VALUES (?, ?, ?, ?)
");
$mStmt->bind_param('iiis', $sender_id, $receiver_id, $product_id, $body);

if ($mStmt->execute()) {
    respond(true, 'Mesej berjaya dihantar!');
} else {
    respond(false, 'Gagal menghantar mesej. Sila cuba lagi.');
}

$mStmt->close();
$conn->close();
?>
