<?php
require_once 'config.php';
header('Content-Type: application/json');
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { respond(false, 'ID produk diperlukan.'); }
$stmt = $conn->prepare("SELECT p.id, p.title, p.description, p.price, p.condition_tag, p.quantity, p.is_sold, p.view_count, p.created_at, c.name AS category_name, c.emoji AS category_emoji, u.id AS seller_id, u.first_name, u.last_name, u.faculty, u.year_study, u.rating AS seller_rating, u.total_sold, u.avatar_url FROM products p JOIN categories c ON p.category_id = c.id JOIN users u ON p.seller_id = u.id WHERE p.id = ? AND p.is_active = 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) { respond(false, 'Produk tidak dijumpai.'); }
$conn->query("UPDATE products SET view_count = view_count + 1 WHERE id = $id");
$stmt2 = $conn->prepare("SELECT image_url, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC");
$stmt2->bind_param('i', $id);
$stmt2->execute();
$images = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt2->close();
$stmt3 = $conn->prepare("SELECT category_id FROM products WHERE id = ?");
$stmt3->bind_param('i', $id);
$stmt3->execute();
$row = $stmt3->get_result()->fetch_assoc();
$stmt3->close();
$cat_id = $row['category_id'] ?? 1;
$stmt4 = $conn->prepare("SELECT p.id, p.title, p.price, p.condition_tag, c.emoji, (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image_url FROM products p JOIN categories c ON p.category_id = c.id WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 AND p.is_sold = 0 LIMIT 4");
$stmt4->bind_param('ii', $cat_id, $id);
$stmt4->execute();
$related = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt4->close();
respond(true, 'OK', ['product' => $product, 'images' => $images, 'related' => $related]);
$conn->close();
?>
