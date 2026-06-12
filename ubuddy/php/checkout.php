<?php
// ══════════════════════════════════════════
//  UBuddy — php/checkout.php
//  Saves order + order_items to database
//  Matches orders + order_items tables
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
$pickup_location = trim($_POST['pickup_location'] ?? '');
$notes           = trim($_POST['notes']           ?? '');
$payment_method  = trim($_POST['payment_method']  ?? 'cash');
$payment_ref     = trim($_POST['payment_ref']     ?? '');

// cart_items from JS: JSON array [{id, price, qty, seller_id}, ...]
$cart_json = $_POST['cart'] ?? '[]';
$cart      = json_decode($cart_json, true);

if (empty($cart) || !is_array($cart)) {
    respond(false, 'Cart kosong. Tambah item sebelum checkout.');
}
if (!$pickup_location) {
    respond(false, 'Sila pilih lokasi pickup.');
}

// ── Calculate total from DB (never trust client price) ──
$total = 0.0;
$verified_items = [];

foreach ($cart as $item) {
    $pid = (int)($item['id'] ?? 0);
    if ($pid <= 0) continue;

    $pStmt = $conn->prepare("
        SELECT p.id, p.price, p.seller_id, p.is_sold, p.quantity
        FROM products p WHERE p.id = ? AND p.is_active = 1
    ");
    $pStmt->bind_param('i', $pid);
    $pStmt->execute();
    $row = $pStmt->get_result()->fetch_assoc();
    $pStmt->close();

    if (!$row || $row['is_sold']) {
        respond(false, 'Produk ID ' . $pid . ' tidak lagi tersedia.');
    }

    $qty = max(1, (int)($item['qty'] ?? 1));
    $verified_items[] = [
        'product_id' => $row['id'],
        'seller_id'  => $row['seller_id'],
        'unit_price' => (float)$row['price'],
        'quantity'   => $qty,
    ];
    $total += $row['price'] * $qty;
}

if (empty($verified_items)) {
    respond(false, 'Tiada item yang sah dalam cart.');
}

// ── Start transaction ──
$conn->begin_transaction();

try {
    $buyer_id = $_SESSION['user_id'];

    // Insert order
    $oStmt = $conn->prepare("
        INSERT INTO orders (buyer_id, total_amount, status, payment_method, payment_ref, pickup_location, notes)
        VALUES (?, ?, 'pending', ?, ?, ?, ?)
    ");
    $oStmt->bind_param('idssss',
        $buyer_id, $total, $payment_method, $payment_ref,
        $pickup_location, $notes
    );
    $oStmt->execute();
    $order_id = $conn->insert_id;
    $oStmt->close();

    // Insert order_items + mark products as sold
    foreach ($verified_items as $item) {
        $iStmt = $conn->prepare("
            INSERT INTO order_items (order_id, product_id, seller_id, quantity, unit_price)
            VALUES (?, ?, ?, ?, ?)
        ");
        $iStmt->bind_param('iiiid',
            $order_id,
            $item['product_id'],
            $item['seller_id'],
            $item['quantity'],
            $item['unit_price']
        );
        $iStmt->execute();
        $iStmt->close();

        // Mark product as sold
        $sStmt = $conn->prepare("UPDATE products SET is_sold = 1 WHERE id = ?");
        $sStmt->bind_param('i', $item['product_id']);
        $sStmt->execute();
        $sStmt->close();
    }

    // Save cart to cart_items table (server backup)
    foreach ($verified_items as $item) {
        $cStmt = $conn->prepare("
            INSERT INTO cart_items (user_id, product_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)
        ");
        $cStmt->bind_param('iii', $buyer_id, $item['product_id'], $item['quantity']);
        $cStmt->execute();
        $cStmt->close();
    }

    // Update buyer total_bought
    $bStmt = $conn->prepare("UPDATE users SET total_bought = total_bought + 1 WHERE id = ?");
    $bStmt->bind_param('i', $buyer_id);
    $bStmt->execute();
    $bStmt->close();

    $conn->commit();

    respond(true, 'Pesanan berjaya disimpan!', [
        'order_id'   => $order_id,
        'total'      => number_format($total, 2),
        'redirect'   => '../profile.html?order=' . $order_id
    ]);

} catch (Exception $e) {
    $conn->rollback();
    respond(false, 'Ralat semasa checkout: ' . $e->getMessage());
}

$conn->close();
?>
