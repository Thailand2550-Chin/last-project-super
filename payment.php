<?php
/**
 * /shop/payment.php
 * ฉบับแก้: อัปเดต schema products.user_id -> products.seller_user_id
 */

session_start();
require_once 'connect.php';

// --- 1) ตรวจสอบข้อมูลที่ส่งมาจาก checkout.php ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || empty($_POST['items'])) {
    header('Location: cart.php');
    exit;
}

// --- 2) รับข้อมูลจากฟอร์ม ---
$buyer_user_id  = (string)$_SESSION['user_id']; // ผู้ซื้อ
$item_ids_str   = (string)$_POST['items'];      // เป็นรายการ cart_item_id คั่นด้วย comma
$grand_total    = filter_input(INPUT_POST, 'grand_total', FILTER_VALIDATE_FLOAT);

// --- 3) ดึงข้อมูลที่จำเป็น ---
$sender_info   = null;   // ชื่อ-นามสกุล ผู้ซื้อ (ผู้โอน)
$receiver_info = null;   // ชื่อ-ธนาคาร-เลขบัญชี ผู้ขาย (ผู้รับ)
$seller_id     = null;   // user_id ของผู้ขาย

// 3.1 ผู้ซื้อ
$stmt_sender = $connect->prepare("SELECT firstname, lastname FROM users WHERE user_id = ? LIMIT 1");
$stmt_sender->bind_param("s", $buyer_user_id);
$stmt_sender->execute();
$result_sender = $stmt_sender->get_result();
if ($row = $result_sender->fetch_assoc()) {
    $sender_info = ['fullname' => trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''))];
}
$stmt_sender->close();

if (!$sender_info) {
    $connect->close();
    die("เกิดข้อผิดพลาด: ไม่พบข้อมูลผู้ซื้อ");
}

// 3.2 ดึงผู้ขายจากสินค้าชิ้นแรกใน items (สมมติว่าออเดอร์นี้เป็นของผู้ขายคนเดียว)
$item_ids = array_values(array_filter(array_map('intval', explode(',', $item_ids_str))));
if (empty($item_ids)) {
    $connect->close();
    die("เกิดข้อผิดพลาด: ไม่พบรหัสสินค้าในตะกร้า");
}
$first_cart_item_id = (int)$item_ids[0];

// ✅ เปลี่ยน p.user_id -> p.seller_user_id
$stmt_seller = $connect->prepare("
    SELECT p.seller_user_id
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.product_id
    WHERE ci.cart_item_id = ? 
    LIMIT 1
");
$stmt_seller->bind_param("i", $first_cart_item_id);
$stmt_seller->execute();
$stmt_seller->bind_result($seller_id);
$stmt_seller->fetch();
$stmt_seller->close();

if (!$seller_id) {
    $connect->close();
    die("เกิดข้อผิดพลาด: ไม่พบผู้ขายของสินค้าที่เลือก");
}

// 3.3 ดึงข้อมูลบัญชีผู้ขาย (ยังคงใช้ users.user_id และ user_seller.user_id ตามโครงสร้างเดิม)
$stmt_receiver = $connect->prepare("
    SELECT u.firstname, u.lastname, us.bank_name, us.bank_account_number
    FROM users u
    JOIN user_seller us ON u.user_id = us.user_id
    WHERE u.user_id = ?
    LIMIT 1
");
$stmt_receiver->bind_param("s", $seller_id);
$stmt_receiver->execute();
$result_receiver = $stmt_receiver->get_result();
if ($row = $result_receiver->fetch_assoc()) {
    $receiver_info = [
        'fullname' => trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? '')),
        'bank'     => (string)$row['bank_name'],
        'account'  => (string)$row['bank_account_number'],
    ];
}
$stmt_receiver->close();

$connect->close();

if (!$receiver_info) {
    die("เกิดข้อผิดพลาด: ไม่สามารถดึงข้อมูลผู้ขายได้");
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ยืนยันการชำระเงิน</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="payment.css?v=<?php echo time(); ?>">
    <link rel="icon" href="../shop/img/logo-real.png">
</head>
<body>
    <div class="transfer-container">
        <div class="transfer-header">
            <h1>ยืนยันการชำระเงิน</h1>
            <p>กรุณาตรวจสอบข้อมูลก่อนกดยืนยัน</p>
        </div>
        <div class="transfer-body">
            <div class="party-info">
                <h2>จาก (ผู้โอน)</h2>
                <div class="party-details">
                    <div class="party-icon"><i class="fa-solid fa-circle-user"></i></div>
                    <div class="details">
                        <p class="name"><?= htmlspecialchars($sender_info['fullname']) ?></p>
                        <p class="bank-info">ผู้ซื้อ</p> 
                    </div>
                </div>
            </div>
            <div class="party-info">
                <h2>ไปยัง (ผู้รับ)</h2>
                <div class="party-details">
                    <div class="party-icon"><i class="fa-solid fa-landmark"></i></div>
                    <div class="details">
                        <p class="name"><?= htmlspecialchars($receiver_info['fullname']) ?></p>
                        <p class="bank-info"><?= htmlspecialchars($receiver_info['bank']) ?> - <?= htmlspecialchars($receiver_info['account']) ?></p>
                    </div>
                </div>
            </div>
            <div class="transfer-amount">
                <p class="amount-label">จำนวนเงินที่ต้องชำระ</p>
                <p class="amount-value">฿<?= number_format((float)$grand_total, 2) ?></p>
            </div>
        </div>
        
        <div class="transfer-footer">
            <form action="create_order_process.php" method="POST" style="width:100%;">
                <input type="hidden" name="items" value="<?= htmlspecialchars($item_ids_str) ?>">
                <input type="hidden" name="seller_user_id" value="<?= htmlspecialchars($seller_id) ?>">
                <input type="hidden" name="total_amount" value="<?= htmlspecialchars((string)$grand_total) ?>">
                <input type="hidden" name="sub_total" value="<?= htmlspecialchars((string)($_POST['sub_total'] ?? '0')) ?>">
                <input type="hidden" name="shipping_cost" value="<?= htmlspecialchars((string)($_POST['shipping_cost'] ?? '0')) ?>">
                <input type="hidden" name="tax" value="<?= htmlspecialchars((string)($_POST['tax'] ?? '0')) ?>">

                <button type="submit" class="transfer-btn">
                    <i class="fa-solid fa-check-circle"></i> ยืนยันและดำเนินการต่อ
                </button>
            </form>
            
            <button type="button" class="cancel-btn" onclick="window.location.href='cart.php'">
                <i class="fa-solid fa-times-circle"></i> ยกเลิก
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.querySelector("form[action='create_order_process.php']").addEventListener("submit", function(e){
        e.preventDefault();
        Swal.fire({
            title: "ยืนยันการสั่งซื้อ?",
            text: "เมื่อกดยืนยัน ระบบจะสร้างออเดอร์ทันที",
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "ใช่, ดำเนินการต่อ",
            cancelButtonText: "ยกเลิก"
        }).then((result) => {
            if (result.isConfirmed) {
                e.target.submit();
            }
        });
    });
    </script>
</body>
</html>