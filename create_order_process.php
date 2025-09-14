<?php
/**
 * /shop/create_order_process.php
 * เวอร์ชันแก้ไขตรงกับโครงสร้างฐานข้อมูลจริง
 */

session_start();
require_once 'connect.php';

// --- 1. ตรวจสอบข้อมูลและสิทธิ์ ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || empty($_POST['items'])) {
    header('Location: cart.php');
    exit;
}

// --- 2. รับข้อมูลจากฟอร์ม ---
$buyer_user_id   = $_SESSION['user_id'];
$seller_user_id  = $_POST['seller_user_id'] ?? null;
$item_ids_str    = $_POST['items'];
$item_ids        = array_map('intval', array_filter(explode(',', $item_ids_str)));

$total_amount    = filter_input(INPUT_POST, 'total_amount', FILTER_VALIDATE_FLOAT);
$shipping_fee    = filter_input(INPUT_POST, 'shipping_cost', FILTER_VALIDATE_FLOAT);
$discount_amount = 0.00;
$net_amount      = $total_amount;

if (empty($item_ids) || empty($seller_user_id) || $total_amount === false) {
    $_SESSION['error_message'] = "ข้อมูลสำหรับสร้างออเดอร์ไม่ครบถ้วน";
    header('Location: cart.php');
    exit;
}

// --- 3. เริ่ม Transaction ---
$connect->begin_transaction();

try {
    // --- A: สร้างออเดอร์ใหม่ใน `orders` ---
    $initial_status = 'pending';

    $stmt_create_order = $connect->prepare("
        INSERT INTO orders (user_id, seller_user_id, status, total_amount, discount_amount, shipping_fee, net_amount, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt_create_order->bind_param(
        "sssdddd",
        $buyer_user_id,
        $seller_user_id,
        $initial_status,
        $total_amount,
        $discount_amount,
        $shipping_fee,
        $net_amount
    );

    if (!$stmt_create_order->execute()) {
        throw new Exception("SQL Error (orders): " . $stmt_create_order->error);
    }
    $new_order_id = $connect->insert_id;
    $stmt_create_order->close();

    // --- B: ดึงสินค้าใน cart และย้ายไป `order_items` ---
    $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
    $sql_select_cart = "
        SELECT ci.product_id,
               ci.variant_id,
               ci.qty,
               p.price AS product_price,
               v.price AS variant_price
        FROM cart_items ci
        JOIN cart c ON ci.cart_id = c.cart_id
        LEFT JOIN products p ON ci.product_id = p.product_id
        LEFT JOIN product_variants v ON ci.variant_id = v.variant_id
        WHERE ci.cart_item_id IN ($placeholders) AND c.user_id = ?
    ";

    $stmt_select_cart = $connect->prepare($sql_select_cart);
    $types = str_repeat('i', count($item_ids)) . 's';
    $params = array_merge($item_ids, [$buyer_user_id]);
    $stmt_select_cart->bind_param($types, ...$params);
    $stmt_select_cart->execute();
    $cart_items_result = $stmt_select_cart->get_result();

    $stmt_insert_item = $connect->prepare("
        INSERT INTO order_items (order_id, product_id, variant_id, qty, price, subtotal, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");

    while ($item = $cart_items_result->fetch_assoc()) {
        $price = !empty($item['variant_price']) ? $item['variant_price'] : $item['product_price'];
        $subtotal_item = $price * $item['qty'];

        $stmt_insert_item->bind_param(
            "iiiddd",
            $new_order_id,
            $item['product_id'],
            $item['variant_id'],
            $item['qty'],
            $price,
            $subtotal_item
        );

        if (!$stmt_insert_item->execute()) {
            throw new Exception("SQL Error (order_items): " . $stmt_insert_item->error);
        }
    }
    $stmt_select_cart->close();
    $stmt_insert_item->close();

    // --- C: ลบ cart_items ที่ถูกย้ายแล้ว ---
    $stmt_delete_cart = $connect->prepare("DELETE FROM cart_items WHERE cart_item_id IN ($placeholders)");
    $types_delete = str_repeat('i', count($item_ids));
    $stmt_delete_cart->bind_param($types_delete, ...$item_ids);
    $stmt_delete_cart->execute();
    $stmt_delete_cart->close();

    // --- 4. ยืนยัน Transaction ---
    $connect->commit();

    // --- 5. เสร็จแล้วกลับหน้าแรก ---
    header('Location: index.php');
    exit;

} catch (Exception $e) {
    $connect->rollback();
    die("Transaction Failed: " . $e->getMessage());
}