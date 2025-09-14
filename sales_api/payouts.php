<?php
// /shop/sales_api/payouts.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// แก้ไขเส้นทางตรงนี้ให้ถูกต้อง
require_once __DIR__ . '/../connect.php'; 
date_default_timezone_set('Asia/Bangkok');
header('Content-Type: application/json');

// ... (โค้ดที่เหลือเหมือนเดิมทุกประการ) ...
$user_id = (int)($_SESSION['user_id'] ?? 0);
if (!$user_id) {
    echo json_encode(['ok' => false, 'message' => 'กรุณาเข้าสู่ระบบก่อน']);
    exit;
}
// ตรวจสอบ type 'seller'
$type = '';
if ($stmt = $connect->prepare("SELECT type FROM users WHERE user_id=? LIMIT 1")) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($type);
    $stmt->fetch();
    $stmt->close();
}
if (strtolower($type) !== 'seller') {
    echo json_encode(['ok' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลนี้']);
    exit;
}

// --- 3. ดึงข้อมูลจากตาราง Payouts ---
$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    try {
        // ดึงข้อมูล Payouts ทั้งหมดที่ตรงกับ user_id ของผู้ขาย
        $sql = "
            SELECT 
                payout_id,
                order_id,
                amount,
                status,
                due_date,
                paid_at,
                created_at,
                updated_at
            FROM payouts
            WHERE user_id = ?
            ORDER BY created_at DESC
        ";
        $stmt = $connect->prepare($sql);
        if (!$stmt) {
            throw new Exception("SQL prepare error: " . $connect->error);
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $payouts = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        echo json_encode(['ok' => true, 'data' => ['items' => $payouts]]);

    } catch (Exception $e) {
        http_response_code(500); // Internal Server Error
        echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(400); // Bad Request
    echo json_encode(['ok' => false, 'message' => 'Invalid action.']);
}

?>