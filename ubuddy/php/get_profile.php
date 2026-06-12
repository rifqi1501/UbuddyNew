<?php
require_once 'config.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { respond(false, 'Sila log masuk dahulu.', ['redirect' => '../login.html']); }
$id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, first_name, last_name, email, matric_no, phone, faculty, year_study, avatar_url, bio, rating, total_sold, total_bought, created_at FROM users WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) { respond(false, 'User tidak dijumpai.'); }
$stmt2 = $conn->prepare("SELECT p.id, p.title, p.price, p.condition_tag, p.is_sold, p.created_at, c.name AS category, c.emoji, (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image_url FROM products p JOIN categories c ON p.category_id = c.id WHERE p.seller_id = ? AND p.is_active = 1 ORDER BY p.created_at DESC LIMIT 20");
$stmt2->bind_param('i', $id);
$stmt2->execute();
$listings = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt2->close();
$stmt3 = $conn->prepare("SELECT o.id, o.total_amount, o.status, o.created_at, COUNT(oi.id) AS item_count FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE o.buyer_id = ? GROUP BY o.id ORDER BY o.created_at DESC LIMIT 10");
$stmt3->bind_param('i', $id);
$stmt3->execute();
$orders = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt3->close();
respond(true, 'OK', ['user' => $user, 'listings' => $listings, 'orders' => $orders]);
$conn->close();
?>
