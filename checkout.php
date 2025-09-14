<?php
// checkout.php (ฉบับแก้ไข: ไม่สร้างออเดอร์ แต่ส่งข้อมูลไปหน้า payment)

session_start();
require_once 'connect.php';

// --- (ส่วน PHP ด้านบนทั้งหมดใช้โค้ดเดิมได้เลย) ---
// --- ตรวจสอบการล็อกอินและข้อมูลที่ส่งมา ---
if (!isset($_SESSION['user_id']) || empty($_GET['items'])) {
    header('Location: cart.php');
    exit;
}
$user_id = $_SESSION['user_id'];
$item_ids_str = $_GET['items'];
$item_ids = explode(',', $item_ids_str);
$item_ids = array_map('intval', $item_ids);

// ... (โค้ดส่วนดึงข้อมูล user และ สินค้า เหมือนเดิมทุกประการ) ...
// =============================================================
//  1. ดึงข้อมูล User สำหรับ Header และ ที่อยู่
// =============================================================
$user = null;
$profile_img = "../shop/img/profile_default.png";
$user_address = null;

$sql_user = "
    SELECT * FROM users 
    WHERE user_id = ?
";
$stmt_user = $connect->prepare($sql_user);
$stmt_user->bind_param("s", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($row_user = $result_user->fetch_assoc()) {
    $user = $row_user;
    $user_address = $row_user; // เก็บข้อมูลที่อยู่ไว้ด้วย
    
    // Logic การแสดงรูปโปรไฟล์
    if (!empty($user['profile_img']) && file_exists("../shop/img-profile/".$user['profile_img'])) {
        $profile_img = "../shop/img-profile/".$user['profile_img'];
    } else {
        if ($user['gender'] === 'ชาย') {
            $profile_img = "../shop/img/profile_man.jpg";
        } elseif ($user['gender'] === 'หญิง') {
            $profile_img = "../shop/img/profile_girl.jpg";
        }
    }
}
$stmt_user->close();

// =============================================================
//  2. ดึงข้อมูลสินค้าที่เลือกจากตะกร้า
// =============================================================
$checkout_items = [];
$sub_total = 0;
if (!empty($item_ids)) {
    $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
    $sql_items = "
        SELECT 
            p.name AS product_name, p.main_image_url, 
            ci.qty, COALESCE(pv.price, p.price) AS price, pv.attributes_json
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
        $checkout_items[] = $row;
        $sub_total += $row['price'] * $row['qty'];
    }
    $stmt_items->close();
}

// =============================================================
//  3. คำนวณราคาสรุป
// =============================================================
$shipping_cost = 35.00;
$tax = ceil($sub_total * 0.05);
$grand_total = $sub_total + $shipping_cost + $tax;

$connect->close();
?>
<!DOCTYPE html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันการสั่งซื้อ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../shop/search.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="checkout.css?v=<?php echo time(); ?>">
</head>
<body>
    <header>
        <nav class="maincontainer">
            <img src="../shop/img/logo-real.png" width="100px" height="100px" onclick="window.location.href='index.php'" style="cursor:pointer;">
            <div class="icon-meun">
                <?php if (isset($_SESSION['user_id']) && $user): ?>
                    <p onclick="window.location.href='cart.php'" class="icon-but"><i class="fa-solid fa-cart-shopping"></i></p>
                    <p onclick="window.location.href='sign-in.php'" class="icon-but"><i class="fa-solid fa-bell"></i></p>
                    <p onclick="window.location.href='user_setting.php'">
                        <img src="<?php echo htmlspecialchars($profile_img); ?>" class="profile-img" alt="Profile">
                    </p>
                <?php else: ?>
                    <p onclick="window.location.href='sign-in.php'" class="icon-but"><i class="fa-solid fa-cart-shopping"></i></p>
                    <p onclick="window.location.href='sign-in.php'" class="icon-but"><i class="fa-solid fa-bell"></i></p>
                    <p onclick="window.location.href='sign-in.php'" class="icon-but-1"><i class="fa-solid fa-circle-user"></i></p>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main class="container">
        <div class="checkout-container">
            <h1><i class="fa-solid fa-file-invoice-dollar"></i> ยืนยันการสั่งซื้อ</h1>
            
            <form action="payment.php" method="POST" class="checkout-layout">
                
                <input type="hidden" name="items" value="<?php echo htmlspecialchars($item_ids_str); ?>">
                <input type="hidden" name="sub_total" value="<?php echo $sub_total; ?>">
                <input type="hidden" name="shipping_cost" value="<?php echo $shipping_cost; ?>">
                <input type="hidden" name="tax" value="<?php echo $tax; ?>">
                <input type="hidden" name="grand_total" value="<?php echo $grand_total; ?>">

                <div class="checkout-main">
                    <div class="checkout-section">
                         <h2><i class="fa-solid fa-location-dot"></i> ที่อยู่ในการจัดส่ง</h2>
                        <?php if ($user_address): ?>
                            <div class="address-details">
                                <p><strong>ผู้รับ:</strong> <?php echo htmlspecialchars($user_address['firstname'] . ' ' . $user_address['lastname']); ?></p>
                                <p><strong>เบอร์โทรศัพท์:</strong> <?php echo htmlspecialchars($user_address['phone']); ?></p>
                                <p><strong>ที่อยู่:</strong> 
                                    <?php 
                                        $full_address = "บ้านเลขที่ " . htmlspecialchars($user_address['house_number']);
                                        if (!empty($user_address['soi'])) $full_address .= " ซอย " . htmlspecialchars($user_address['soi']);
                                        if (!empty($user_address['street'])) $full_address .= " ถนน " . htmlspecialchars($user_address['street']);
                                        $full_address .= " แขวง/ตำบล " . htmlspecialchars($user_address['tambon_kwaeng']);
                                        $full_address .= " เขต/อำเภอ " . htmlspecialchars($user_address['district']);
                                        $full_address .= " จังหวัด " . htmlspecialchars($user_address['province']);
                                        $full_address .= " " . htmlspecialchars($user_address['postal_code']);
                                        echo $full_address;
                                    ?>
                                </p>
                                <a href="user_setting.php" class="edit-address-btn">แก้ไขที่อยู่</a>
                            </div>
                        <?php else: ?>
                            <p>ไม่พบข้อมูลที่อยู่ กรุณาเพิ่มที่อยู่ของคุณในหน้าตั้งค่าบัญชี</p>
                        <?php endif; ?>
                    </div>

                    <div class="checkout-section">
                        <h2><i class="fa-solid fa-box-archive"></i> รายการสินค้า</h2>
                        <div class="checkout-items-list">
                            <?php foreach ($checkout_items as $item): ?>
                                <div class="checkout-item">
                                    <img src="<?php echo htmlspecialchars($item['main_image_url']); ?>" alt="Product Image">
                                    <div class="item-info">
                                        <p class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></p>
                                        <?php if ($item['attributes_json']): 
                                            $attrs = json_decode($item['attributes_json'], true);
                                        ?>
                                            <p class="product-variant">ตัวเลือก: <?php echo htmlspecialchars($attrs['ตัวเลือก'] ?? ''); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-price">฿<?php echo number_format($item['price'], 2); ?></div>
                                    <div class="item-qty">x <?php echo $item['qty']; ?></div>
                                    <div class="item-total">฿<?php echo number_format($item['price'] * $item['qty'], 2); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="checkout-sidebar">
                    <div class="checkout-summary">
                        <h2>สรุปคำสั่งซื้อ</h2>
                        <div class="summary-row">
                            <span>ราคาสินค้ารวม</span>
                            <span>฿<?php echo number_format($sub_total, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>ค่าจัดส่ง</span>
                            <span>฿<?php echo number_format($shipping_cost, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>ภาษี (5%)</span>
                            <span>฿<?php echo number_format($tax, 2); ?></span>
                        </div>
                        <div class="summary-total">
                            <span>ยอดที่ต้องชำระ</span>
                            <span>฿<?php echo number_format($grand_total, 2); ?></span>
                        </div>
                        <button type="submit" class="place-order-btn">ดำเนินการต่อ</button>
                    </div>
                </div>
            </form> </div>
    </main>
    <footer class="main-under">
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">ศูนย์ช่วยเหลือ</h4>
            <li style="margin-top: 10px;" onclick="window.Location.href=''">สั่งซื้อสิ้นค้าอย่างไร</li>
            <li onclick="window.Location.href=''">เริ่มขายสินค้าอย่างไร</li>
            <li onclick="window.Location.href=''">ช่องทางการชำระเงิน</li>
            <li onclick="window.Location.href=''">การคืนสินค้าเเละการคืนเงิน</li>
            <li onclick="window.Location.href=''">การร้องเรียนร้านค้า</li>
            <li onclick="window.Location.href=''">ลืมรหัสผ่าน</li>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">เกี่ยวกับร้านค้า</h4>
            <li style="margin-top: 10px;" onclick="window.Location.href=''">เกี่ยวกับเรา</li>
            <li onclick="window.Location.href=''">นโยบาย</li>
            <li onclick="window.Location.href=''">นโยบายความเป็นส่วนตัว</li>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">วิธีชำระเงิน</h4>
            <img src="../shop/img-bank/kasikorn-bank.jpg" width="100px" height="33.3px" style="border-radius: 5px;margin-top: 10px;">
            <img src="../shop/img-bank/SCB.jpg" width="100px" height="33.3px" style="border-radius: 5px;"><br>
            <img src="../shop/img-bank/ดาวน์โหลด.png" width="100px" height="33.3px" style="border-radius: 5px;">
            <img src="../shop/img-bank/visa-logo-new.jpg" width="100px" height="33.3px" style="border-radius: 5px;"><br>
            <img src="../shop/img-bank/ttb-commercial-logo-hori.jpg" width="100px" height="33.3px" style="border-radius: 5px;"><br>
            <h4 style="font-size: 1.25rem;margin-top: 15px;">บริการจัดส่ง</h4>
            <img src="../shop/img-ขนส่ง/n-12_15116_5e0d6ef39cc92.webp" width="60px" height="30px" style="border-radius: 5px;margin-top: 10px;">
            <img src="../shop/img-ขนส่ง/flash.jpg" width="60px" height="30px" style="border-radius: 5px;"><br>
            <img src="../shop/img-ขนส่ง/jtexpress.jpg" width="60px" height="30px" style="border-radius: 5px;">
            <img src="../shop/img-ขนส่ง/kerry.jpg" width="60px" height="30px" style="border-radius: 5px;"><br>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">ติดตามเรา</h4>
            <li style="margin-top: 10px;" onclick="window.Location.href=''">
                <i class="fa-brands fa-facebook"></i> fackbook
            </li>
            <li style="margin-top: 7px;" onclick="window.Location.href=''">
                <i class="fa-brands fa-instagram"></i> instagram
            </li>
            <li style="margin-top: 7px;" onclick="window.Location.href=''">
                <i class="fa-brands fa-line"></i> line
            </li>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">ดาวน์โหลดเเอปพลิเคชั่น</h4>
            <img src="../shop/img/logo-real.png" width="100px" height="100px" style="margin-top: 10px;">
        </div>
    </footer>
    <footer class="main-under2">
        <hr>
        <h3 style="margin-top: 7px;">© 2025 Pure Q. All Rights Reserved</h3>
    </footer>
    <footer class="main-under-mini">
        <nav class="main-meun-under-mini">
            <div class="main-meun-under-mini-but-1">
                <?php if (isset($_SESSION['user_id']) && $user): ?>
                    <button class="meun-mini-but-1" onclick="window.location.href='index.php'">
                        <i class="fa-solid fa-house"></i><br>
                        <p>หน้าเเรก</p>
                    </button>
                    <button class="meun-mini-but-1" onclick="window.location.href='cart.php'">
                        <i class="fa-solid fa-cart-shopping"></i><br>
                        <p>ของที่สั่งซื้อ</p>
                    </button>
                    <button class="meun-mini-but-1">
                        <i class="fa-solid fa-headphones"></i><br>
                        <p>ศูนย์ช่วยเหลือ</p>
                    </button>
                    <button class="meun-mini-but-1">
                        <i class="fa-solid fa-bell"></i><br>
                        <p>การเเจ้งเตือน</p>
                    </button>
                <?php else: ?>
                    <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                        <i class="fa-solid fa-house"></i><br>
                        <p>หน้าเเรก</p>
                    </button>
                    <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                        <i class="fa-solid fa-cart-shopping"></i><br>
                        <p>ของที่สั่งซื้อ</p>
                    </button>
                    <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                        <i class="fa-solid fa-headphones"></i><br>
                        <p>ศูนย์ช่วยเหลือ</p>
                    </button>
                    <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                        <i class="fa-solid fa-bell"></i><br>
                        <p>การเเจ้งเตือน</p>
                    </button>
                <?php endif; ?>
                <button class="meun-mini-but-1">
                    <?php if (isset($_SESSION['user_id']) && $user): ?>
                        <p onclick="window.location.href='user_setting.php'">
                            <img src="<?php echo $profile_img; ?>" class="profile-img-mini" alt="">
                        </p>
                    <?php else: ?>
                        <p onclick="window.location.href='sign-in.php'" class="icon-but-1"><i class="fa-solid fa-circle-user"></i></p>
                    <?php endif; ?>
                    <p>ฉัน</p>
                </button>
            </div>
        </nav>
    </footer>
    <nav class="screen-error">
        <div class="text-error">
            <h1>ขออภัยเว็บนี้ไม่รองรับขนาดหน้าจอที่ต่ำกว่า 300px</h1><br>
            <h2>จากผลสำรวจล่าสุดปี2025</h2><br>
            <h3>ปัจจุบันสมาร์ตโฟนรุ่นหลักจากค่ายต่าง ๆ เช่น iPhone,
                 Samsung, Xiaomi และ OPPO ไม่มีรุ่นใดที่มีความกว้าง
                 หน้าจอต่ำกว่า 320 พิกเซล อีกแล้ว โดย iPhone SE
                 รุ่นที่ 2 และ 3 มีความกว้างหน้าจอ 375 พิกเซล ขณะ
                 ที่สมาร์ตโฟนฝั่ง Android ส่วนใหญ่เริ่มต้นที่ 360 พิกเซล
                 ขึ้นไป ส่วนรุ่นเก่าอย่าง iPhone 5, 5s และ SE
                 รุ่นแรก ที่มีหน้าจอ 320 พิกเซล ได้เลิกผลิตไปนานแล้ว
                 และมีผู้ใช้งานเหลืออยู่เพียงส่วนน้อยมาก จึงไม่ใช่ขนาดที่
                 ต้องคำนึงถึงในการออกแบบเว็บไซต์อีกต่อไป</h3>
        </div>
        <div class="img-error">
            <img src="../shop/img/logo-real.png">
        </div>
        <p class="last-text-error">© 2025 Pure Q. All Rights Reserved</p>
    </nav>
</body>
</html>