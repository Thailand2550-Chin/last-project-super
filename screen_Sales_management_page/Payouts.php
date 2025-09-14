<?php
// /shop/screen_Sales_management_page/Payouts.php (ปรับปรุงใหม่ตามข้อมูลที่ต้องการจากตาราง orders)
declare(strict_types=1);

// --- 1. เตรียมการเริ่มต้น (Session, Connect DB) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../connect.php'; 
date_default_timezone_set('Asia/Bangkok');

// --- 2. ตรวจสอบสิทธิ์ผู้ใช้ (Seller) ---
$user_id = (int)($_SESSION['user_id'] ?? 0);
if (!$user_id) {
    echo '<div class="sm-card" style="color:red;font-weight:bold;padding:15px;background:#ffe0e0;border:1px solid red;margin:10px auto;max-width:800px;">
            กรุณาเข้าสู่ระบบก่อน. ไม่พบ user_id ใน session.
         </div>';
    exit;
}

// ตรวจสอบว่าเป็นผู้ขายหรือไม่
$type = '';
if ($stmt_type = $connect->prepare("SELECT type FROM users WHERE user_id=? LIMIT 1")) {
    $stmt_type->bind_param("i", $user_id);
    $stmt_type->execute();
    $stmt_type->bind_result($type);
    $stmt_type->fetch();
    $stmt_type->close();
}

if (strtolower($type) !== 'seller') {
    echo '<div class="sm-card" style="color:red;font-weight:bold;padding:15px;background:#ffe0e0;border:1px solid red;margin:10px auto;max-width:800px;">
            คุณล็อกอินด้วย user_id ' . htmlspecialchars((string)$user_id) .
            ' ซึ่งมีประเภทเป็น "' . htmlspecialchars($type) .
            '". คุณไม่มีสิทธิ์เข้าถึงหน้านี้ โปรดล็อกอินด้วยบัญชีผู้ขาย.
         </div>';
    exit;
}

// --- 3. ดึงข้อมูลออเดอร์ที่เกี่ยวข้องกับผู้ขาย (จากตาราง orders) ---
// ใช้ DISTINCT เพราะอาจมีหลาย order_items ใน order เดียวกัน
// ใช้ JOIN order_items เพื่อกรองออเดอร์ที่ผู้ขายคนนี้มีส่วนเกี่ยวข้อง
$sql = "
    SELECT DISTINCT 
        o.order_id,
        o.user_id,      -- user_id ของลูกค้า
        o.total_amount,
        o.created_at
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    WHERE oi.user_id = ? -- user_id นี้คือของผู้ขายที่รับเงินใน order_items
    ORDER BY o.created_at DESC
";
$stmt = $connect->prepare($sql);

if (!$stmt) {
    echo '<div class="sm-card" style="color:red;font-weight:bold;padding:15px;background:#ffe0e0;border:1px solid red;margin:10px auto;max-width:800px;">
            ไม่สามารถเตรียม SQL เพื่อดึงข้อมูลออเดอร์: ' . htmlspecialchars($connect->error) .
         '</div>';
    exit;
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders_data = $result->fetch_all(MYSQLI_ASSOC); // เปลี่ยนชื่อตัวแปรเป็น orders_data เพื่อไม่ให้สับสน
$stmt->close();

?>

<div class="sm-card">
    <h3 style="margin:0 0 10px">รายการการโอนเงิน</h3>
    <table class="sm-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>User ID (ลูกค้า)</th>
                <th>ยอดโอน</th>
                <th>วันที่สั่ง</th>
            </tr>
        </thead>
        <tbody id="payouts-table-body">
            <?php
            if (!empty($orders_data)) { // ใช้ $orders_data แทน $payouts
                foreach ($orders_data as $order) { // ใช้ $order แทน $payout
                    echo "<tr>
                            <td>" . htmlspecialchars((string)$order['order_id']) . "</td>
                            <td>" . htmlspecialchars((string)$order['user_id']) . "</td>
                            <td>" . number_format((float)$order['total_amount'], 2) . "</td>
                            <td>" . (new DateTime($order['created_at']))->format('d/m/Y H:i') . "</td>
                          </tr>";
                }
            } else {
                echo "<tr><td colspan='4' style='color:#6b7280; text-align:center;'>ยังไม่มีออเดอร์ที่เกี่ยวข้อง</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<style>
    /* CSS ที่จำเป็นสำหรับตารางนี้ */
    .sm-card {
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        padding: 20px;
        margin: 20px auto; /* ถ้าใช้ใน SPA อาจจะไม่ต้องการ margin auto */
        max-width: 100%; /* ปรับให้เหมาะสมกับ SPA */
    }
    .sm-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    .sm-table th, .sm-table td {
        border: 1px solid #ddd;
        padding: 10px;
        text-align: left;
        vertical-align: top;
    }
    .sm-table th {
        background-color: #f8f8f8;
        font-weight: bold;
    }
    .sm-table tr:nth-child(even) {
        background-color: #f9f9f9;
    }
</style>