<?php
// /shop/screen_Sales_management_page/order_details.php

session_start();
require_once __DIR__ . '/connect.php';

// ตรวจสอบการล็อกอินและ order_id
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php'); // กลับหน้าหลักถ้าไม่ได้ล็อกอิน
    exit;
}
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    header('Location: order.php'); // กลับไปหน้า order list ถ้าไม่มี order_id
    exit;
}

$user_id = $_SESSION['user_id']; // ผู้ซื้อ
$order_id = intval($_GET['order_id']);

$order_details = null;
$order_items = [];

// --- ดึงข้อมูลรายละเอียด Order หลัก ---
$stmt_order = $connect->prepare("
    SELECT 
        o.order_id,
        o.total_amount,
        o.status,
        o.created_at,
        o.updated_at
    FROM orders AS o
    WHERE o.order_id = ? AND o.user_id = ?
");
$stmt_order->bind_param("is", $order_id, $user_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();
if ($row = $result_order->fetch_assoc()) {
    $order_details = $row;
}
$stmt_order->close();

if (!$order_details) {
    echo "<div class='order-details-empty'><p>ไม่พบรายละเอียดคำสั่งซื้อ หรือคุณไม่มีสิทธิ์เข้าถึง</p></div>";
    exit;
}

// --- ดึงข้อมูลรายการสินค้าใน Order นั้น ---
$stmt_items = $connect->prepare("
    SELECT 
        oi.order_item_id,
        oi.product_id,
        oi.variant_id,
        oi.qty,
        oi.price AS price_per_unit,
        p.name AS product_name,
        p.main_image_url,
        p.user_id AS seller_user_id,
        CONCAT(u_seller.firstname, ' ', u_seller.lastname) AS seller_name,
        pv.name AS variant_name -- ชื่อตัวเลือกสินค้า (ถ้ามี)
    FROM order_items AS oi
    JOIN products AS p ON oi.product_id = p.product_id
    JOIN users AS u_seller ON p.user_id = u_seller.user_id
    LEFT JOIN product_variants AS pv ON oi.variant_id = pv.variant_id
    WHERE oi.order_id = ?
");
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();
while ($row = $result_items->fetch_assoc()) {
    $order_items[] = $row;
}
$stmt_items->close();
$connect->close();

// helper รูป: ใช้เหมือนใน order.php
function order_img_url($path) {
    $path = (string)$path;
    if ($path === '') return '/shop/img/placeholder.png'; 
    if ($path[0] === '/') return $path; 
    return '../../' . ltrim($path, './'); 
}

// ฟังก์ชันแปลงสถานะเป็นภาษาไทย (ใช้เหมือนใน order.php)
function get_status_thai($status_en) {
    switch ($status_en) {
        case 'pending': return 'รอดำเนินการ';
        case 'pending_payment_confirmation': return 'รอการยืนยันชำระเงิน';
        case 'processing': return 'กำลังจัดส่ง';
        case 'shipped': return 'จัดส่งแล้ว';
        case 'delivered': return 'ได้รับสินค้าแล้ว';
        case 'cancelled': return 'ยกเลิกแล้ว';
        case 'refunded': return 'คืนเงินแล้ว';
        default: return ucfirst($status_en);
    }
}

// กำหนดเงื่อนไขสำหรับการแสดงปุ่ม "ยกเลิกการสั่งซื้อ"
$can_cancel = false;
if (isset($order_details['status'])) {
    $current_status = $order_details['status'];
    // ลูกค้าสามารถยกเลิกได้ถ้าสถานะยังเป็น 'pending' หรือ 'pending_payment_confirmation'
    if ($current_status === 'pending' || $current_status === 'pending_payment_confirmation') {
        $can_cancel = true;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายละเอียดคำสั่งซื้อ #<?php echo htmlspecialchars($order_id); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="order_details.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="order.css?v=<?php echo time(); ?>">
    <link rel="icon" href="../shop/img/logo-real.png">
</head>
<body>
    <div class="order-details-container">
        <h1><i class="fa-solid fa-receipt"></i> รายละเอียดคำสั่งซื้อ #<?php echo htmlspecialchars($order_id); ?></h1>

        <div class="order-summary">
            <p><strong>ยอดรวม:</strong> ฿<?php echo number_format($order_details['total_amount'], 2); ?></p>
            <p><strong>สถานะ:</strong> <span class="status-<?php echo htmlspecialchars($order_details['status']); ?>"><?php echo get_status_thai($order_details['status']); ?></span></p>
            <p><strong>วันที่สั่งซื้อ:</strong> <?php echo (new DateTime($order_details['created_at']))->format('d/m/Y H:i'); ?></p>
            <p><strong>อัปเดตล่าสุด:</strong> <?php echo (new DateTime($order_details['updated_at']))->format('d/m/Y H:i'); ?></p>
        </div>

        <h2>รายการสินค้า</h2>
        <table class="order-table" aria-label="รายการสินค้าในคำสั่งซื้อ">
            <thead>
                <tr>
                    <th>สินค้า</th>
                    <th>ผู้ขาย</th>
                    <th>ราคาต่อหน่วย</th>
                    <th>จำนวน</th>
                    <th>รวม</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                    <?php
                        $item_imgUrl = order_img_url($item['main_image_url'] ?? '');
                        $item_name = htmlspecialchars($item['product_name'] ?? '-');
                        if (!empty($item['variant_name'])) {
                            $item_name .= ' (' . htmlspecialchars($item['variant_name']) . ')';
                        }
                        $item_price_per_unit = number_format((float)($item['price_per_unit'] ?? 0), 2);
                        $item_qty = htmlspecialchars($item['qty'] ?? 0);
                        $item_total = number_format((float)($item['price_per_unit'] * $item['qty']), 2);
                        $seller_name = htmlspecialchars($item['seller_name'] ?? 'ไม่ระบุ');
                    ?>
                    <tr>
                        <td class="cell-product">
                            <img style="width: 50px;height: 50px;" src="<?php echo $item_imgUrl; ?>" alt="Product Image" loading="lazy">
                            <span class="prod-name"><?php echo $item_name; ?></span>
                        </td>
                        <td><?php echo $seller_name; ?></td>
                        <td>฿<?php echo $item_price_per_unit; ?></td>
                        <td><?php echo $item_qty; ?></td>
                        <td>฿<?php echo $item_total; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($can_cancel): ?>
        <div class="order-actions">
            <button class="btn-cancel" onclick="confirmCancelOrder(<?php echo $order_id; ?>)">
                <i class="fa-solid fa-times-circle"></i> ยกเลิกการสั่งซื้อ (คืนเงิน)
            </button>
        </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="order.php" class="btn-back-to-list"><i class="fa-solid fa-arrow-left"></i> กลับไปยังรายการสั่งซื้อ</a>
        </div>
    </div>

    <script>
        function confirmCancelOrder(orderId) {
            Swal.fire({
                title: 'คุณแน่ใจหรือไม่?',
                text: "การยกเลิกคำสั่งซื้อไม่สามารถย้อนกลับได้",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ใช่, ยกเลิกเลย!',
                cancelButtonText: 'ไม่, เก็บไว้ก่อน'
            }).then((result) => {
                if (result.isConfirmed) {
                    // ส่งคำร้องขอยกเลิกไปยัง API
                    fetch('cancel_order.php', { // จะสร้างไฟล์นี้ในขั้นตอนถัดไป
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'order_id=' + orderId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire(
                                'ยกเลิกแล้ว!',
                                'คำสั่งซื้อถูกยกเลิกเรียบร้อยแล้ว.',
                                'success'
                            ).then(() => {
                                window.location.reload(); // โหลดหน้านี้ใหม่เพื่ออัปเดตสถานะ
                            });
                        } else {
                            Swal.fire(
                                'เกิดข้อผิดพลาด!',
                                data.message || 'ไม่สามารถยกเลิกคำสั่งซื้อได้',
                                'error'
                            );
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire(
                            'เกิดข้อผิดพลาด!',
                            'การเชื่อมต่อล้มเหลว',
                            'error'
                        );
                    });
                }
            });
        }
    </script>
</body>
</html>