<?php
/**
 * /shop/create_order_process.php
 * ฉบับแก้ไขเด็ดขาด: แก้ไข Data Type ของ user_id ใน order_items ให้เป็น String
 */

session_start();
require_once 'connect.php';

// --- 1. ตรวจสอบข้อมูลและสิทธิ์ ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || empty($_POST['items'])) {
    header('Location: cart.php');
    exit;
}

// --- 2. รับข้อมูลจากฟอร์ม ---
$buyer_user_id  = $_SESSION['user_id'];
$seller_user_id = $_POST['seller_user_id'] ?? null;
$item_ids_str   = $_POST['items'];
$item_ids       = array_map('intval', array_filter(explode(',', $item_ids_str)));

$total_amount   = filter_input(INPUT_POST, 'total_amount', FILTER_VALIDATE_FLOAT);
$sub_total      = filter_input(INPUT_POST, 'sub_total', FILTER_VALIDATE_FLOAT);
$shipping_cost  = filter_input(INPUT_POST, 'shipping_cost', FILTER_VALIDATE_FLOAT);
$tax            = filter_input(INPUT_POST, 'tax', FILTER_VALIDATE_FLOAT);

if (empty($item_ids) || empty($seller_user_id) || $total_amount === false) {
    $_SESSION['error_message'] = "ข้อมูลสำหรับสร้างออเดอร์ไม่ครบถ้วน";
    header('Location: cart.php');
    exit;
}

// --- 3. เริ่มกระบวนการ Transaction ---
$connect->begin_transaction();

try {
    // --- ขั้นตอน A: สร้างออเดอร์ใหม่ในตาราง `orders` ---
    $initial_status = 'pending';
    $stmt_create_order = $connect->prepare(
        "INSERT INTO orders (user_id, seller_user_id, total_amount, sub_total, shipping_cost, tax, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
    );
    $stmt_create_order->bind_param("ssdddds", 
        $buyer_user_id, $seller_user_id, $total_amount, $sub_total, $shipping_cost, $tax, $initial_status
    );
    if (!$stmt_create_order->execute()) {
        throw new Exception("SQL Error (orders): " . $stmt_create_order->error);
    }
    $new_order_id = $connect->insert_id;
    if ($new_order_id === 0) {
        throw new Exception("ไม่สามารถสร้างรายการสั่งซื้อหลักได้");
    }
    $stmt_create_order->close();

    // --- ขั้นตอน B: ย้ายสินค้าจาก `cart_items` ไปยัง `order_items` ---
    $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
    $sql_select_cart = "
        SELECT product_id, variant_id, qty, price, user_id
        FROM cart_items
        WHERE cart_item_id IN ($placeholders) AND user_id = ?
    ";
    $stmt_select_cart = $connect->prepare($sql_select_cart);
    $types = str_repeat('i', count($item_ids)) . 's';
    $params = array_merge($item_ids, [$buyer_user_id]);
    $stmt_select_cart->bind_param($types, ...$params);
    $stmt_select_cart->execute();
    $cart_items_result = $stmt_select_cart->get_result();

    $stmt_insert_item = $connect->prepare(
        "INSERT INTO order_items (order_id, product_id, variant_id, user_id, quantity, price, subtotal)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    while ($item = $cart_items_result->fetch_assoc()) {
        $subtotal_item = $item['price'] * $item['qty'];
        $variant_id_to_insert = !empty($item['variant_id']) ? $item['variant_id'] : NULL;
        
        // <<<<<<<<<<<<<<< [จุดแก้ไขที่แท้จริง] แก้ไข Type ของ user_id ให้เป็น "s" (String) >>>>>>>>>>>>>>>
        $stmt_insert_item->bind_param("iiisidd",
            $new_order_id,             // order_id   (i - integer)
            $item['product_id'],       // product_id (i - integer)
            $variant_id_to_insert,     // variant_id (i - integer)
            $item['user_id'],          // user_id    (s - string)  <-- แก้ไขตรงนี้
            $item['qty'],              // quantity   (i - integer)
            $item['price'],            // price      (d - double)
            $subtotal_item             // subtotal   (d - double)
        );
        if (!$stmt_insert_item->execute()) {
             throw new Exception("SQL Error (order_items): " . $stmt_insert_item->error);
        }
    }
    $stmt_select_cart->close();
    $stmt_insert_item->close();

    // --- ขั้นตอน C: ลบสินค้าที่ย้ายแล้วออกจากตะกร้า `cart_items` ---
    $stmt_delete_cart = $connect->prepare(
        "DELETE FROM cart_items WHERE cart_item_id IN ($placeholders) AND user_id = ?"
    );
    $stmt_delete_cart->bind_param($types, ...$params);
    $stmt_delete_cart->execute();

    // --- 4. ยืนยัน Transaction ---
    $connect->commit();

    // --- 5. ส่งต่อไปยังหน้าแสดงข้อมูลการโอนเงินจริง ---
    header('Location: payment_final.php?order_id=' . $new_order_id);
    exit;

} catch (Exception $e) {
    $connect->rollback();
    
    // **สำหรับ Debugging:** หากยังเจอปัญหา ให้ลองเปิดคอมเมนต์บรรทัดนี้เพื่อดู Error จริงๆ
    die("Transaction Failed: " . $e->getMessage()); 
    
    // $_SESSION['error_message'] = "เกิดข้อผิดพลาดร้ายแรงในการสร้างออเดอร์ กรุณาลองใหม่อีกครั้ง";
    // header('Location: cart.php');
    // exit;
}
?>