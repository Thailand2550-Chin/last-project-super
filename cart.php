<?php
// cart.php (ฉบับสมบูรณ์)

session_start();
require_once 'connect.php'; // 1. เปิดการเชื่อมต่อแค่ครั้งเดียว

// --- ตรวจสอบการล็อกอิน ---
if (!isset($_SESSION['user_id'])) {
    header('Location: sign-in.php');
    exit;
}
$user_id = $_SESSION['user_id'];

// =============================================================
//  ส่วนที่ 1: ดึงข้อมูล User สำหรับ Header
// =============================================================
$user = null;
$profile_img = "../shop/img/profile_default.png"; 
$sql_user = "SELECT user_id, gender, profile_img FROM users WHERE user_id = ? LIMIT 1";
$stmt_user = $connect->prepare($sql_user);
$stmt_user->bind_param("s", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($row_user = $result_user->fetch_assoc()) {
    $user = $row_user;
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
//  ส่วนที่ 2: ดึงข้อมูลสินค้าในตะกร้า
// =============================================================
$cart_items = [];
$product_ids_in_cart = [];
$sql_cart = "
    SELECT 
        ci.cart_item_id, ci.product_id, ci.variant_id, ci.qty,
        p.name AS product_name, p.main_image_url,
        COALESCE(pv.price, p.price) AS price, pv.attributes_json
    FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.cart_id
    JOIN products p ON ci.product_id = p.product_id
    LEFT JOIN product_variants pv ON ci.variant_id = pv.variant_id
    WHERE c.user_id = ? AND c.status = 'active'
    ORDER BY ci.created_at DESC
";
$stmt_cart = $connect->prepare($sql_cart);
$stmt_cart->bind_param("s", $user_id);
$stmt_cart->execute();
$result_cart = $stmt_cart->get_result();
while ($row = $result_cart->fetch_assoc()) {
    $cart_items[] = $row;
    $product_ids_in_cart[] = $row['product_id'];
}
$stmt_cart->close();

// =============================================================
//  ส่วนที่ 3: ดึงข้อมูล "สินค้าที่คุณอาจชอบ"
// =============================================================
$related_products = [];
$sql_related = "
    SELECT p.*, COALESCE(SUM(oi.qty), 0) AS sold_count
    FROM products AS p
    LEFT JOIN order_items AS oi ON p.product_id = oi.product_id
    WHERE p.status = 'active' AND p.deleted_at IS NULL ";

if (!empty($product_ids_in_cart)) {
    $placeholders = implode(',', array_fill(0, count($product_ids_in_cart), '?'));
    $sql_related .= " AND p.product_id NOT IN ($placeholders) ";
}
$sql_related .= " GROUP BY p.product_id ORDER BY RAND() LIMIT 12";

$stmt_related = $connect->prepare($sql_related);
if (!empty($product_ids_in_cart)) {
    $types = str_repeat('s', count($product_ids_in_cart));
    $stmt_related->bind_param($types, ...$product_ids_in_cart);
}
$stmt_related->execute();
$result_related = $stmt_related->get_result();
while ($row = $result_related->fetch_assoc()) {
    $related_products[] = $row;
}
$stmt_related->close();

// 4. ปิดการเชื่อมต่อหลังจากทำงานทุกอย่างเสร็จแล้ว
$connect->close(); 
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รถเข็นของฉัน</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="search.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="cart.css?v=<?php echo time(); ?>">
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
        <div class="search-page-bar">
            <div class="search-form-container">
                <input type="text" id="cart-search-input" placeholder="ค้นหาสินค้าในรถเข็น...">
                <button type="button" id="cart-search-btn"><i class="fa-solid fa-magnifying-glass"></i></button>
            </div>
        </div>

        <div class="cart-container">
            <h1><i class="fa-solid fa-cart-shopping"></i> รถเข็นของฉัน</h1>
            <div class="cart-header">
                <div class="header-product">สินค้า</div>
                <div class="header-price">ราคาต่อชิ้น</div>
                <div class="header-quantity">จำนวน</div>
                <div class="header-total">ราคารวม</div>
                <div class="header-action">แอคชั่น</div>
            </div>
            <div class="cart-items-list">
                <?php if (empty($cart_items)): ?>
                    <div class="cart-empty"><p>ยังไม่มีสินค้าในรถเข็นของคุณ</p></div>
                <?php else: ?>
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item" data-item-id="<?php echo $item['cart_item_id']; ?>" data-price="<?php echo $item['price']; ?>">
                            <div class="item-product">
                                <input type="checkbox" class="item-checkbox">
                                <img src="<?php echo htmlspecialchars($item['main_image_url']); ?>" alt="Product Image">
                                <div class="product-details">
                                    <p class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></p>
                                    <?php if ($item['attributes_json']): 
                                        $attrs = json_decode($item['attributes_json'], true);
                                    ?>
                                        <p class="product-variant">ตัวเลือก: <?php echo htmlspecialchars($attrs['ตัวเลือก'] ?? ''); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="item-price">฿<?php echo number_format($item['price'], 2); ?></div>
                            <div class="item-quantity">
                                <div class="quantity-selector">
                                    <button class="qty-btn" data-change="-1">-</button>
                                    <input type="number" class="qty-input" value="<?php echo $item['qty']; ?>" min="1">
                                    <button class="qty-btn" data-change="1">+</button>
                                </div>
                            </div>
                            <div class="item-total">฿<?php echo number_format($item['price'] * $item['qty'], 2); ?></div>
                            <div class="item-action">
                                <button class="delete-btn"><i class="fa-solid fa-trash-can"></i></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="cart-summary">
                <div class="summary-details">
                    <input type="checkbox" id="select-all-checkbox">
                    <label for="select-all-checkbox">เลือกทั้งหมด</label>
                </div>
                <div class="summary-checkout">
                    <span>รวม (<span id="selected-count">0</span> สินค้า):</span>
                    <span class="total-price" id="total-price">฿0.00</span>
                    <button id="checkout-btn">สั่งซื้อ</button>
                </div>
            </div>
        </div>
        <h2 class="text-topic-product" style="margin-top: 15px;">สินค้าที่คุณอาจชอบ</h2>
        <div class="related-products-section">
            <div class="product-table" id="related-product-list">
                <?php if (!empty($related_products)): ?>
                    <?php foreach ($related_products as $row): ?>
                        <?php
                            $link_url = isset($_SESSION['user_id']) 
                                ? 'product_detail.php?id=' . $row['product_id'] 
                                : 'sign-in.php';
                        ?>
                        <div class="product-card" onclick="window.location.href='<?php echo $link_url; ?>'">
                            <img src="<?php echo htmlspecialchars($row["main_image_url"]); ?>" alt="<?php echo htmlspecialchars($row["name"]); ?>">
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($row["name"]); ?></h3>
                                <p>หมวดหมู่: <?php echo htmlspecialchars($row["category"]); ?></p>
                                <p>ราคา: ฿<?php echo number_format($row["price"], 2); ?></p>
                                <p>ขายแล้ว: <?php echo number_format($row["sold_count"]); ?> ชิ้น</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div> 
        </div>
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
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="cart.js"></script> 
</body>
</html>