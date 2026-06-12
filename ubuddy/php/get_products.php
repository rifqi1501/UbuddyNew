<?php
// ══════════════════════════════════════════
//  UBuddy — php/get_products.php
//  Returns products as JSON for product_listing.html
//  Matches products + categories + users tables
// ══════════════════════════════════════════
require_once 'config.php';
header('Content-Type: application/json');

// ── Optional filters from query string ──
$category = trim($_GET['category'] ?? '');   // slug e.g. 'books'
$search   = trim($_GET['search']   ?? '');
$sort     = trim($_GET['sort']     ?? 'newest'); // newest | price_asc | price_desc
$limit    = min((int)($_GET['limit'] ?? 20), 50);
$offset   = max((int)($_GET['offset'] ?? 0), 0);

// ── Build query ──
$where  = ["p.is_active = 1", "p.is_sold = 0"];
$params = [];
$types  = '';

if ($category) {
    $where[]  = "c.slug = ?";
    $params[] = $category;
    $types   .= 's';
}

if ($search) {
    $where[]  = "(p.title LIKE ? OR p.description LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$orderSQL = match($sort) {
    'price_asc'  => 'ORDER BY p.price ASC',
    'price_desc' => 'ORDER BY p.price DESC',
    default      => 'ORDER BY p.created_at DESC',
};

$sql = "
    SELECT
        p.id,
        p.title,
        p.description,
        p.price,
        p.condition_tag AS condition_,
        p.quantity,
        p.view_count,
        p.created_at,
        c.slug  AS category_slug,
        c.name  AS category_name,
        c.emoji AS category_emoji,
        CONCAT(u.first_name, ' ', u.last_name) AS seller_name,
        u.rating AS seller_rating,
        u.faculty AS seller_faculty,
        (SELECT image_url FROM product_images
         WHERE product_id = p.id AND is_primary = 1 LIMIT 1) AS image_url
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN users u      ON p.seller_id   = u.id
    $whereSQL
    $orderSQL
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;
$types   .= 'ii';

$stmt = $conn->prepare($sql);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result   = $stmt->get_result();
$products = [];

while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();

// ── Total count (for pagination) ──
$countSQL  = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id JOIN users u ON p.seller_id = u.id $whereSQL";
$countParams = array_slice($params, 0, -2);
$countTypes  = substr($types, 0, -2);

$cStmt = $conn->prepare($countSQL);
if ($countTypes) {
    $cStmt->bind_param($countTypes, ...$countParams);
}
$cStmt->execute();
$cStmt->bind_result($total);
$cStmt->fetch();
$cStmt->close();

echo json_encode([
    'success'  => true,
    'total'    => (int)$total,
    'count'    => count($products),
    'products' => $products
]);

$conn->close();
?>
