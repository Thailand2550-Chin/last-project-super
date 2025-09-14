<?php
// /shop/screen_user_setting/order_action.php (ลบออเดอร์จริง, ไม่มี payouts)

session_start();
require_once __DIR__ . '/../connect.php'; 

header('Content-Type: application/json');

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit;
}
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action   = $_POST['action'] ?? '';
$order_id = intval($_POST['order_id'] ?? 0);

if ($order_id === 0) {
    echo json_encode(['success' => false, 'message' => 'หมายเลขออเดอร์ไม่ถูกต้อง']);
    exit;
}

$connect->begin_transaction();

try {
    if ($action === 'cancel') {
        // --- ยกเลิกการสั่งซื้อ: ลบ order_items + orders ---

        // ลบ order_items ก่อน
        $stmt_items = $connect->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $stmt_items->close();

        // ลบ order หลัก (เฉพาะของ user คนนี้ และสถานะที่ยังยกเลิกได้)
        $stmt_order = $connect->prepare("
            DELETE FROM orders 
            WHERE order_id = ? 
              AND user_id = ? 
              AND (status = 'pending' OR status = 'pending_payment_confirmation')
        ");
        $stmt_order->bind_param("is", $order_id, $user_id);
        $stmt_order->execute();
        $affected = $stmt_order->affected_rows;
        $stmt_order->close();

        if ($affected > 0) {
            $connect->commit();
            echo json_encode(['success' => true, 'message' => 'ออเดอร์ถูกยกเลิกและลบออกจากระบบแล้ว']);
        } else {
            throw new Exception('ไม่สามารถยกเลิกออเดอร์ได้ (สถานะไม่อนุญาต หรือไม่พบออเดอร์)');
        }

    } elseif ($action === 'received') {
        // --- ยืนยันได้รับสินค้า ---
        $stmt_received = $connect->prepare("
            UPDATE orders 
            SET status = 'delivered', updated_at = CURRENT_TIMESTAMP 
            WHERE order_id = ? 
              AND user_id = ? 
              AND (status = 'shipped' OR status = 'processing')
        ");
        $stmt_received->bind_param("is", $order_id, $user_id);
        $stmt_received->execute();
        $affected = $stmt_received->affected_rows;
        $stmt_received->close();

        if ($affected > 0) {
            $connect->commit();
            echo json_encode(['success' => true, 'message' => 'ยืนยันได้รับสินค้าสำเร็จ']);
        } else {
            throw new Exception('ไม่สามารถยืนยันการได้รับสินค้าได้ (สถานะไม่ถูกต้อง หรือไม่พบออเดอร์)');
        }

    } else {
        throw new Exception('การกระทำไม่ถูกต้อง');
    }

} catch (Exception $e) {
    $connect->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if ($connect) {
        $connect->close();
    }
}
