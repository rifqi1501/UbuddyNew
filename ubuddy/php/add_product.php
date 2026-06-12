<?php
// ══════════════════════════════════════════
//  UBuddy — php/add_product.php
//  Inserts new product into products table
//  Also handles image upload → product_images
// ══════════════════════════════════════════
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}
if (!isLoggedIn()) {
    respond(false, 'Sila log masuk dahulu.', ['redirect' => '../login.html']);
}

// ── Inputs ──
$title       = trim($_POST['title']       ?? '');
$description = trim($_POST['description'] ?? '');
$price       = (float)($_POST['price']    ?? 0);
$condition   = trim($_POST['condition']   ?? 'Good');
$quantity    = max(1, (int)($_POST['quantity'] ?? 1));
$category_slug = trim($_POST['category'] ?? '');

// ── Validate ──
if (!$title)         respond(false, 'Tajuk produk diperlukan.');
if ($price <= 0)     respond(false, 'Harga mesti lebih dari RM 0.');
if (!$category_slug) respond(false, 'Sila pilih kategori.');

$allowed_conditions = ['Like New', 'Good', 'Fair', 'Poor'];
if (!in_array($condition, $allowed_conditions)) {
    respond(false, 'Kondisi tidak sah.');
}

// ── Get category id from slug ──
$cStmt = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
$cStmt->bind_param('s', $category_slug);
$cStmt->execute();
$cStmt->bind_result($category_id);
if (!$cStmt->fetch()) {
    respond(false, 'Kategori tidak dijumpai.');
}
$cStmt->close();

// ── Insert product ──
$seller_id = $_SESSION['user_id'];
$stmt = $conn->prepare("
    INSERT INTO products (seller_id, category_id, title, description, price, condition_tag, quantity)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param('iissdsi',
    $seller_id, $category_id, $title, $description,
    $price, $condition, $quantity
);

if (!$stmt->execute()) {
    respond(false, 'Gagal menyimpan produk. Sila cuba lagi.');
}
$product_id = $conn->insert_id;
$stmt->close();

// ── Handle image upload (optional) ──
if (!empty($_FILES['image']['name'])) {
    $uploadDir  = '../uploads/products/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $ext        = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed    = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($ext, $allowed) && $_FILES['image']['size'] <= 5 * 1024 * 1024) {
        $filename   = 'prod_' . $product_id . '_' . time() . '.' . $ext;
        $targetPath = $uploadDir . $filename;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $imgURL  = 'uploads/products/' . $filename;
            $imgStmt = $conn->prepare("
                INSERT INTO product_images (product_id, image_url, is_primary, sort_order)
                VALUES (?, ?, 1, 0)
            ");
            $imgStmt->bind_param('is', $product_id, $imgURL);
            $imgStmt->execute();
            $imgStmt->close();
        }
    }
}

respond(true, 'Produk berjaya ditambah!', [
    'redirect'   => '../product_detail.html?id=' . $product_id,
    'product_id' => $product_id
]);

$conn->close();
?>
