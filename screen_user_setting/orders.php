<?php
// /shop/screen_user_setting/orders.php

session_start();
require_once __DIR__ . '/../connect.php';

// --- Guards & Setup ---
if (!isset($_SESSION['user_id'])) {
    echo "<div class='order-list-empty' style='min-height: 360px; display: flex; align-items: center; justify-content: center;'><p>กรุณาเข้าสู่ระบบเพื่อดูประวัติการสั่งซื้อ</p></div>";
    exit;
}
$user_id = $_SESSION['user_id'];

// --- Data Fetching ---
$orders = [];
$sql = "
    SELECT
        o.order_id,
        o.total_amount,
        o.status,
        o.created_at AS purchase_time,
        (SELECT GROUP_CONCAT(p.main_image_url) 
         FROM order_items oi 
         JOIN products p ON oi.product_id = p.product_id 
         WHERE oi.order_id = o.order_id) AS product_images,
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.order_id) AS total_items
    FROM orders AS o
    WHERE o.user_id = ? AND o.status <> 'cancelled'
    ORDER BY o.created_at DESC
";

$stmt = $connect->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $row['product_images_array'] = !empty($row['product_images']) ? explode(',', $row['product_images']) : [];
    $orders[] = $row;
}
$stmt->close();
$connect->close();

// --- Helper Functions ---
function get_status_thai($status_en) {
    $status_map = [
        'pending' => 'รอดำเนินการ',
        'pending_payment_confirmation' => 'รอชำระเงิน',
        'processing' => 'กำลังจัดส่ง',
        'shipped' => 'จัดส่งแล้ว',
        'delivered' => 'สำเร็จ',
        'cancelled' => 'ยกเลิก',
        'refunded' => 'คืนเงิน'
    ];
    return $status_map[$status_en] ?? ucfirst($status_en);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการสั่งซื้อ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../shop/screen_user_setting/order.css?v=<?php echo time(); ?>">
</head>
<body>

<div class="order-management-container">
    <h2 style="text-align: center;">รายการสินค้าที่ซื้อ</h2>
    <?php if (empty($orders)): ?>
        <div class="order-list-empty">
            <i class="fa-solid fa-box-open"></i>
            <p>คุณยังไม่มีประวัติการสั่งซื้อ</p>
            <a href="/shop/" class="btn-primary">เลือกซื้อสินค้า</a>
        </div>

    <?php else: ?>
        <table class="order-table" aria-label="ประวัติการสั่งซื้อ">
            <thead>
                <tr>
                    <th>รหัสออเดอร์</th>
                    <th>สินค้า</th>
                    <th>ยอดรวม</th>
                    <th>สถานะ</th>
                    <th>วันที่สั่งซื้อ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td data-label="รหัสออเดอร์">#<?= htmlspecialchars($order['order_id']) ?></td>
                        <td data-label="สินค้า">
                            <div class="product-thumbnail-list">
                                <?php 
                                $image_count = 0;
                                foreach ($order['product_images_array'] as $img_path):
                                    if ($image_count >= 3) break;
                                ?>
                                    <img style="height: 50px;width: 50px;" src="<?= htmlspecialchars(trim($img_path)) ?>" alt="Product Thumbnail" loading="lazy">
                                <?php 
                                    $image_count++;
                                endforeach; 
                                
                                if ($order['total_items'] > 3): ?>
                                    <span class="more-items-count">+<?= ($order['total_items'] - 3) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="ยอดรวม">฿<?= number_format($order['total_amount'], 2) ?></td>
                        <td data-label="สถานะ">
                            <span class="status-badge status-<?= htmlspecialchars($order['status']) ?>">
                                <?= get_status_thai($order['status']) ?>
                            </span>
                        </td>
                        <td data-label="วันที่สั่งซื้อ"><?= date('d/m/Y H:i', strtotime($order['purchase_time'])) ?></td>
                        <td data-label="จัดการ">
                            <a href="/shop/screen_user_setting/order_details.php?order_id=<?= htmlspecialchars($order['order_id']) ?>" class="btn-detail">
                                <i class="fa-solid fa-eye"></i> <span>รายละเอียด</span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>