<?php
// cart_action.php
session_start();
require_once 'connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$item_id = intval($_POST['item_id'] ?? 0);

if ($item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID สินค้าไม่ถูกต้อง']);
    exit;
}

try {
    if ($action === 'update_qty') {
        $qty = intval($_POST['qty'] ?? 1);
        if ($qty < 1) $qty = 1;

        $stmt = $connect->prepare("
            UPDATE cart_items ci
            JOIN cart c ON ci.cart_id = c.cart_id
            SET ci.qty = ?
            WHERE ci.cart_item_id = ? AND c.user_id = ?
        ");
        $stmt->bind_param("iis", $qty, $item_id, $user_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'อัปเดตจำนวนเรียบร้อย']);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่พบสินค้าในตะกร้า']);
        }
        $stmt->close();

    } elseif ($action === 'delete') {
        $stmt = $connect->prepare("
            DELETE ci FROM cart_items ci
            JOIN cart c ON ci.cart_id = c.cart_id
            WHERE ci.cart_item_id = ? AND c.user_id = ?
        ");
        $stmt->bind_param("is", $item_id, $user_id);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'ลบสินค้าออกจากตะกร้าแล้ว']);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่พบสินค้าในตะกร้า']);
        }
        $stmt->close();

    } else {
        echo json_encode(['success' => false, 'message' => 'Action ไม่ถูกต้อง']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
}

$connect->close();
?>