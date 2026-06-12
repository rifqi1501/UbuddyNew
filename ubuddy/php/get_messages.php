<?php
require_once 'config.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { respond(false, 'Sila log masuk dahulu.', ['redirect' => '../login.html']); }
$me = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiver_id = (int)($_POST['receiver_id'] ?? 0);
    $product_id  = isset($_POST['product_id']) ? (int)$_POST['product_id'] : null;
    $body        = trim($_POST['body'] ?? '');
    if (!$receiver_id || !$body) { respond(false, 'Penerima dan mesej diperlukan.'); }
    if ($receiver_id === $me) { respond(false, 'Anda tidak boleh menghantar mesej kepada diri sendiri.'); }
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, product_id, body) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiis', $me, $receiver_id, $product_id, $body);
    $stmt->execute();
    $new_id = $stmt->insert_id;
    $stmt->close();
    respond(true, 'Mesej dihantar!', ['message_id' => $new_id]);
}
$stmt = $conn->prepare("SELECT m.id, m.body, m.is_read, m.created_at, m.sender_id, m.receiver_id, s.first_name AS sender_first, s.last_name AS sender_last, r.first_name AS receiver_first, r.last_name AS receiver_last, p.title AS product_title FROM messages m JOIN users s ON m.sender_id = s.id JOIN users r ON m.receiver_id = r.id LEFT JOIN products p ON m.product_id = p.id WHERE m.sender_id = ? OR m.receiver_id = ? ORDER BY m.created_at DESC LIMIT 50");
$stmt->bind_param('ii', $me, $me);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->query("UPDATE messages SET is_read = 1 WHERE receiver_id = $me AND is_read = 0");
respond(true, 'OK', ['messages' => $messages]);
$conn->close();
?>
