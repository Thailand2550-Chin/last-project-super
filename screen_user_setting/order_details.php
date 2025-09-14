<?php
// /shop/screen_user_setting/order_details.php
session_start();
require_once __DIR__ . '/../connect.php';

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}
$user_id = $_SESSION['user_id']; // user_id จาก session
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id === 0) {
    echo "<div class='error-message'><p>ไม่พบหมายเลขออเดอร์</p></div>";
    exit;
}

$order_info = null; // เริ่มต้นเป็น null
$order_items = [];

// --- ดึงข้อมูล Order หลัก ---
$sql_order_info = "
    SELECT
        o.order_id,
        o.total_amount,
        o.status,
        o.created_at
    FROM orders AS o
    WHERE o.order_id = ? AND o.user_id = ?  -- ตรวจสอบ user_id
    LIMIT 1
";
$stmt_order_info = $connect->prepare($sql_order_info);
$stmt_order_info->bind_param("is", $order_id, $user_id);  // int, string
$stmt_order_info->execute();
$result_order_info = $stmt_order_info->get_result();
if ($row = $result_order_info->fetch_assoc()) {
    $order_info = $row;
}
$stmt_order_info->close();

// ตรวจสอบว่าเป็นออเดอร์ของผู้ใช้นี้จริงหรือไม่
if (!$order_info) {
    echo "<div class='error-message'><p>ไม่พบออเดอร์ที่คุณต้องการดู หรือคุณไม่มีสิทธิ์เข้าถึง</p></div>";
    exit;
}

// --- กำหนดตัวแปรสถานะปัจจุบัน (fix undefined variable) ---
$current_status = isset($order_info['status']) ? $order_info['status'] : 'unknown';

// --- ดึงข้อมูลรายการสินค้าใน Order ---
$sql_order_items = "
    SELECT
        oi.order_item_id,
        oi.product_id,
        oi.qty,
        oi.price,
        p.name AS product_name,
        p.main_image_url
    FROM order_items AS oi
    JOIN products AS p ON oi.product_id = p.product_id
    JOIN orders AS o ON oi.order_id = o.order_id
    WHERE oi.order_id = ? AND o.user_id = ?  -- ตรวจสอบ user_id ใน orders
";
$stmt_order_items = $connect->prepare($sql_order_items);

// bind_param: order_id int, user_id string => "is"
$stmt_order_items->bind_param("is", $order_id, $user_id);
$stmt_order_items->execute();
$result_order_items = $stmt_order_items->get_result();
while ($row = $result_order_items->fetch_assoc()) {
    $order_items[] = $row;
}
$stmt_order_items->close();
$connect->close();

// Helper functions
function order_detail_img_url($path) {
    $path = (string)$path;
    if ($path === '' || $path === null) return '/shop/img/placeholder.png';
    if ($path[0] === '/') return $path;
    return '../../' . ltrim($path, './');
}

function get_status_thai_details($status_en) {
    $s = strtolower((string)$status_en);
    switch ($s) {
        case 'pending':
            return ['text' => 'รอดำเนินการ', 'class' => 'status-pending'];
        case 'pending_payment_confirmation':
            return ['text' => 'รอการยืนยันชำระเงิน', 'class' => 'status-pending-payment'];
        case 'processing':
            return ['text' => 'กำลังดำเนินการ', 'class' => 'status-processing'];
        case 'ready_to_ship':
            return ['text' => 'เตรียมสินค้าจัดส่ง', 'class' => 'status-ready-to-ship'];
        case 'shipped':
            return ['text' => 'จัดส่งแล้ว', 'class' => 'status-shipped'];
        case 'delivered':
            return ['text' => 'ได้รับสินค้าแล้ว', 'class' => 'status-delivered'];
        case 'canceled':      // enum ในฐานข้อมูลอาจเป็น 'canceled'
        case 'cancelled':     // บางที่อาจสะกดสองแบบ
            return ['text' => 'ยกเลิกแล้ว', 'class' => 'status-cancelled'];
        case 'refund':
        case 'refunded':
            return ['text' => 'คืนเงินแล้ว', 'class' => 'status-refunded'];
        default:
            return ['text' => ucfirst($s), 'class' => 'status-unknown'];
    }
}
$order_status_display = get_status_thai_details($order_info['status']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดออเดอร์ #<?php echo htmlspecialchars($order_id); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="order_details.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="order-detail-container">
        <h1><i class="fa-solid fa-file-invoice"></i> รายละเอียดออเดอร์ #<?php echo htmlspecialchars($order_info['order_id']); ?></h1>

        <div class="order-summary-box">
            <div class="summary-item">
                <strong>สถานะ:</strong>
                <span class="status-badge <?php echo htmlspecialchars($order_status_display['class']); ?>">
                    <?php echo htmlspecialchars($order_status_display['text']); ?>
                </span>
            </div>
            <div class="summary-item">
                <strong>ยอดรวม:</strong> <span>฿<?php echo number_format((float)$order_info['total_amount'], 2); ?></span>
            </div>
            <div class="summary-item">
                <strong>วันที่สั่งซื้อ:</strong> <span><?php echo (new DateTime($order_info['created_at']))->format('d/m/Y H:i'); ?></span>
            </div>
        </div>

        <div class="order-items-list">
            <h2><i class="fa-solid fa-boxes-stacked"></i> รายการสินค้า</h2>
            <?php if (empty($order_items)): ?>
                <p>ไม่พบรายการสินค้าในออเดอร์นี้</p>
            <?php else: ?>
                <?php foreach ($order_items as $item): ?>
                    <div class="order-item-card">
                        <img src="<?php echo order_detail_img_url($item['main_image_url']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                        <div class="item-details">
                            <p class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></p>
                            <p class="item-qty-price">
                                <?php echo number_format((int)$item['qty']); ?> ชิ้น x ฿<?php echo number_format((float)$item['price'], 2); ?>
                            </p>
                        </div>
                        <div class="item-total">
                            ฿<?php echo number_format((int)$item['qty'] * (float)$item['price'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="order-actions-footer">
            <?php if ($current_status === 'pending' || $current_status === 'pending_payment_confirmation'): ?>
                <button type="button" class="btn-cancel" onclick="confirmCancelOrder(<?php echo $order_id; ?>)">
                    <i class="fa-solid fa-times-circle"></i> ยกเลิกการสั่งซื้อ (คืนเงิน)
                </button>
            <?php endif; ?>

            <?php if ($current_status === 'shipped' || $current_status === 'processing'): ?>
                <button type="button" class="btn-confirm-received" onclick="confirmReceivedOrder(<?php echo $order_id; ?>)">
                    <i class="fa-solid fa-check-circle"></i> ยืนยันได้รับสินค้าแล้ว
                </button>
            <?php endif; ?>
            <a href="../user_setting.php" class="btn-back-to-list">
                <i class="fa-solid fa-arrow-left"></i> กลับหน้ารายการ
            </a>
        </div>
    </div>

    <script>
        function confirmCancelOrder(orderId) {
            Swal.fire({
                title: 'คุณแน่ใจหรือไม่?',
                text: "คุณต้องการยกเลิกออเดอร์ #" + orderId + " นี้ใช่หรือไม่? การยกเลิกจะทำให้ข้อมูลนี้หายไปจากรายการ",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'ใช่, ยกเลิกเลย!',
                cancelButtonText: 'ไม่, เก็บไว้ก่อน'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('order_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=cancel&order_id=' + orderId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('ยกเลิกแล้ว!', 'ออเดอร์ #' + orderId + ' ถูกยกเลิกเรียบร้อย', 'success')
                                .then(() => {
                                    window.location.href = '../user_setting.php'; // Redirect กลับหน้ารายการ
                                });
                        } else {
                            Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถยกเลิกออเดอร์ได้', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('เกิดข้อผิดพลาด', 'การเชื่อมต่อล้มเหลว', 'error');
                    });
                }
            });
        }

        function confirmReceivedOrder(orderId) {
            Swal.fire({
                title: 'คุณแน่ใจหรือไม่?',
                text: "คุณยืนยันว่าได้รับสินค้าในออเดอร์ #" + orderId + " นี้แล้วใช่หรือไม่?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'ใช่, ได้รับแล้ว!',
                cancelButtonText: 'ไม่, ยังไม่ได้รับ'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('order_action.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=received&order_id=' + orderId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('ยืนยันสำเร็จ!', 'ออเดอร์ #' + orderId + ' ได้รับการยืนยันว่าได้รับสินค้าแล้ว', 'success')
                                .then(() => {
                                    window.location.reload(); // รีโหลดหน้าเพื่ออัปเดตสถานะ
                                });
                        } else {
                            Swal.fire('เกิดข้อผิดพลาด', data.message || 'ไม่สามารถยืนยันการได้รับสินค้าได้', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire('เกิดข้อผิดพลาด', 'การเชื่อมต่อล้มเหลว', 'error');
                    });
                }
            });
        }
    </script>
</body>
</html>
