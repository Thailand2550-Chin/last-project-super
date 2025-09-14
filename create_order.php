<?php
// create_order.php (ฉบับแก้ไขสมบูรณ์และปลอดภัย)
session_start();
require_once 'connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || empty($_POST['items'])) {
    echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ถูกต้อง']);
    exit;
}

$user_id = $_SESSION['user_id']; // ID ของผู้ซื้อ
$item_ids_str = $_POST['items'];
$item_ids = explode(',', $item_ids_str);
$item_ids = array_map('intval', $item_ids);

if (empty($item_ids)) {
    echo json_encode(['success' => false, 'message' => 'ไม่มีสินค้าที่เลือก']);
    exit;
}
$placeholders = implode(',', array_fill(0, count($item_ids), '?'));

$connect->begin_transaction();

try {
    // 1. ดึงข้อมูลสินค้า, ราคา, และ ID ผู้ขาย
    $sub_total = 0;
    $cart_items_data = [];
    $sql_items = "
        SELECT 
            ci.product_id, 
            p.user_id AS seller_user_id,
            ci.qty, 
            COALESCE(pv.price, p.price) AS price
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.product_id
        LEFT JOIN product_variants pv ON ci.variant_id = pv.variant_id
        WHERE ci.cart_item_id IN ($placeholders)
    ";
    $stmt_items = $connect->prepare($sql_items);
    $types = str_repeat('i', count($item_ids));
    $stmt_items->bind_param($types, ...$item_ids);
    $stmt_items->execute();
    $result_items = $stmt_items->get_result();
    while ($row = $result_items->fetch_assoc()) {
        $cart_items_data[] = $row;
        $sub_total += (float)$row['price'] * (int)$row['qty']; // แปลงเป็นตัวเลขก่อนคำนวณ
    }
    $stmt_items->close();

    // 2. คำนวณราคาสุทธิ
    $shipping_cost = 35.00;
    $tax = ceil($sub_total * 0.05);
    $grand_total = $sub_total + $shipping_cost + $tax;

    // 3. สร้าง Order หลัก
    $order_status = 'pending';
    $stmt_order = $connect->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, ?)");
    $stmt_order->bind_param("sds", $user_id, $grand_total, $order_status);
    $stmt_order->execute();
    $new_order_id = $connect->insert_id;
    $stmt_order->close();

    // 4. บันทึกรายการสินค้าลง order_items
    $stmt_order_item = $connect->prepare("
        INSERT INTO order_items 
            (order_id, product_id, user_id, qty, price, subtotal) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    foreach ($cart_items_data as $item) {
        // VVVVVV ทำให้การคำนวณ subtotal ปลอดภัยขึ้น VVVVVV
        $item_price = (float)($item['price'] ?? 0);
        $item_qty = (int)($item['qty'] ?? 0);
        $item_subtotal = $item_price * $item_qty;
        
        $stmt_order_item->bind_param("isiidd", 
            $new_order_id,          // i - integer
            $item['product_id'],      // s - string (สำหรับ bigint)
            $item['seller_user_id'],  // i - integer
            $item_qty,                // i - integer
            $item_price,              // d - double
            $item_subtotal            // d - double
        );
        $stmt_order_item->execute();
    }
    $stmt_order_item->close();

    // 5. ลบสินค้าออกจากตะกร้า
    $stmt_delete_cart = $connect->prepare("DELETE FROM cart_items WHERE cart_item_id IN ($placeholders)");
    $stmt_delete_cart->bind_param($types, ...$item_ids);
    $stmt_delete_cart->execute();
    $stmt_delete_cart->close();

    $connect->commit();
    echo json_encode(['success' => true, 'order_id' => $new_order_id]);

} catch (mysqli_sql_exception $exception) {
    $connect->rollback();
    // ถ้ายังเจอปัญหา ให้เปิดบรรทัดนี้เพื่อดู Error จริง
    // echo json_encode(['success' => false, 'message' => $exception->getMessage()]); 
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการสร้างออเดอร์']);
}
?>