<?php
// /shop/sales_api/add_to_cart.php (กันซื้อของตัวเอง + ตรวจสถานะสินค้า/ตัวเลือก + แก้ NULL variant)

declare(strict_types=1);
session_start();
require_once '../connect.php';
header('Content-Type: application/json; charset=utf-8');
$connect->set_charset('utf8mb4');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$user_id   = (string)$_SESSION['user_id'];         // ผู้ซื้อ
$product_id = (int)($_POST['product_id'] ?? 0);
$variant_id = (isset($_POST['variant_id']) && $_POST['variant_id'] !== '' && $_POST['variant_id'] !== 'null')
              ? (int)$_POST['variant_id'] : null;
$qty = max(1, (int)($_POST['qty'] ?? 1));

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ถูกต้อง: Product ID ไม่ถูกต้อง']);
    exit;
}

// ---------- 0) ตรวจสินค้า + กันซื้อของตัวเอง ----------
try {
    // 0.1 ตรวจว่าสินค้ามีอยู่จริง และยัง active
    $stmt = $connect->prepare("
        SELECT seller_user_id
        FROM products
        WHERE product_id = ? AND status = 'active' AND deleted_at IS NULL
        LIMIT 1
    ");
    if (!$stmt) throw new Exception("Prepare check product failed: ".$connect->error);
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $stmt->bind_result($seller_id);
    $found = $stmt->fetch();
    $stmt->close();

    if (!$found) {
        echo json_encode(['success' => false, 'message' => 'ไม่พบสินค้า หรือปิดการขายแล้ว']);
        exit;
    }

    // 0.2 กันซื้อสินค้าของตัวเอง
    if ((string)$seller_id === (string)$user_id) {
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถซื้อสินค้าของตนเองได้']);
        exit;
    }

    // 0.3 ถ้ามี variant_id ให้ตรวจว่าเป็นของสินค้านี้จริง และพร้อมขาย
    if ($variant_id !== null) {
        $stmt = $connect->prepare("
            SELECT 1
            FROM product_variants
            WHERE variant_id = ? AND product_id = ? AND status = 'active' AND in_stock = 1
            LIMIT 1
        ");
        if (!$stmt) throw new Exception("Prepare check variant failed: ".$connect->error);
        $stmt->bind_param('ii', $variant_id, $product_id);
        $stmt->execute();
        $hasVar = $stmt->get_result()->fetch_row();
        $stmt->close();

        if (!$hasVar) {
            echo json_encode(['success' => false, 'message' => 'ตัวเลือกสินค้านี้ไม่พร้อมขาย']);
            exit;
        }
    }
} catch (Exception $e) {
    error_log("add_to_cart precheck error: ".$e->getMessage());
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดขณะตรวจสอบสินค้า']);
    exit;
}

// ---------- 1) ทำงานกับตะกร้า ----------
$connect->begin_transaction();

try {
    // 1.1 หา cart ที่ยัง active
    $cart_id = null;
    $stmt = $connect->prepare("SELECT cart_id FROM cart WHERE user_id = ? AND status = 'active' LIMIT 1");
    if (!$stmt) throw new Exception("Prepare find_cart failed: ".$connect->error);
    $stmt->bind_param('s', $user_id);
    $stmt->execute();
    $rs = $stmt->get_result();
    if ($row = $rs->fetch_assoc()) $cart_id = (int)$row['cart_id'];
    $stmt->close();

    // 1.2 ถ้าไม่มี cart ให้สร้างใหม่
    if (!$cart_id) {
        $stmt = $connect->prepare("INSERT INTO cart (user_id, status) VALUES (?, 'active')");
        if (!$stmt) throw new Exception("Prepare create_cart failed: ".$connect->error);
        $stmt->bind_param('s', $user_id);
        $stmt->execute();
        $cart_id = (int)$connect->insert_id;
        $stmt->close();
    }

    // 1.3 ตรวจมี item เดิมไหม (แยกเคส variant_id เป็น NULL / มีค่า)
    $cart_item_id = null;

    if ($variant_id === null) {
        $stmt = $connect->prepare("
            SELECT cart_item_id
            FROM cart_items
            WHERE cart_id = ? AND product_id = ? AND variant_id IS NULL
            LIMIT 1
        ");
        if (!$stmt) throw new Exception("Prepare check_item (NULL variant) failed: ".$connect->error);
        $stmt->bind_param('ii', $cart_id, $product_id);
    } else {
        $stmt = $connect->prepare("
            SELECT cart_item_id
            FROM cart_items
            WHERE cart_id = ? AND product_id = ? AND variant_id = ?
            LIMIT 1
        ");
        if (!$stmt) throw new Exception("Prepare check_item (with variant) failed: ".$connect->error);
        $stmt->bind_param('iii', $cart_id, $product_id, $variant_id);
    }
    $stmt->execute();
    $rs = $stmt->get_result();
    if ($row = $rs->fetch_assoc()) $cart_item_id = (int)$row['cart_item_id'];
    $stmt->close();

    // 1.4 อัปเดตจำนวนถ้ามีอยู่แล้ว มิฉะนั้นแทรกใหม่ (แยก SQL เคส NULL variant)
    if ($cart_item_id) {
        $stmt = $connect->prepare("UPDATE cart_items SET qty = qty + ? WHERE cart_item_id = ?");
        if (!$stmt) throw new Exception("Prepare update_item failed: ".$connect->error);
        $stmt->bind_param('ii', $qty, $cart_item_id);
        $stmt->execute();
        $stmt->close();
    } else {
        if ($variant_id === null) {
            // ไม่มี variant => ไม่ใส่คอลัมน์ variant_id
            $stmt = $connect->prepare("
                INSERT INTO cart_items (cart_id, product_id, qty)
                VALUES (?, ?, ?)
            ");
            if (!$stmt) throw new Exception("Prepare insert_item (no variant) failed: ".$connect->error);
            $stmt->bind_param('iii', $cart_id, $product_id, $qty);
        } else {
            $stmt = $connect->prepare("
                INSERT INTO cart_items (cart_id, product_id, variant_id, qty)
                VALUES (?, ?, ?, ?)
            ");
            if (!$stmt) throw new Exception("Prepare insert_item (with variant) failed: ".$connect->error);
            $stmt->bind_param('iiii', $cart_id, $product_id, $variant_id, $qty);
        }
        $stmt->execute();
        $cart_item_id = (int)$connect->insert_id;
        $stmt->close();
    }

    $connect->commit();
    echo json_encode(['success' => true, 'message' => 'เพิ่มลงตะกร้าเรียบร้อย', 'cart_item_id' => $cart_item_id]);
} catch (Exception $e) {
    $connect->rollback();
    error_log("Error in add_to_cart.php: ".$e->getMessage());
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage()]);
}