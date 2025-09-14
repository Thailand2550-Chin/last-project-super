<?php
// search.php (Fixed + hide own products in results)
session_start();
require_once 'connect.php';
$connect->set_charset('utf8mb4');

// --- 1) ดึงข้อมูลผู้ใช้สำหรับ Header ---
$user = null;
$profile_img = "../shop/img/profile_default.png";
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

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
}

// --- 2) รับพารามิเตอร์ค้นหา ---
$search_query = isset($_GET['query']) ? trim($_GET['query']) : '';
$cat_param    = isset($_GET['cat'])   ? trim($_GET['cat'])   : '';

// mapping slug -> category (ชื่อใน DB)
$slug_map = [
    'beauty'      => 'ความงามและของใช้ส่วนตัว',
    'electronics' => 'เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์',
    'home'        => 'บ้าน & ของตกแต่ง',
    'food'        => 'อาหาร & เครื่องดื่ม',
    'sport'       => 'กีฬา & กิจกรรมกลางแจ้ง',
    'toy'         => 'เด็ก & ของเล่น',
    'book'        => 'หนังสือ & ความบันเทิง',
    'pet'         => 'สัตว์เลี้ยง',
    'car'         => 'ยานยนต์ & อุปกรณ์เสริม',
    'health'      => 'ผลิตภัณฑ์เพื่อสุขภาพ',
    'game'        => 'เกม & อุปกรณ์เสริม',
    'mother'      => 'สินค้าแม่ & เด็ก',
    'other'       => 'สินค้าประเภทอื่น ๆ'
];

// ตรวจว่า cat เป็น slug หรือชื่อหมวดตรง ๆ
$selected_db_name = '';
if ($cat_param !== '') {
    if (isset($slug_map[$cat_param])) {
        $selected_db_name = $slug_map[$cat_param];
    } else {
        $selected_db_name = $cat_param; // ชื่อหมวดตรง ๆ (ไทย)
    }
}

// --- 3) ดึงหมวดที่มีสินค้า active (สำหรับทำ option ถ้าต้องใช้) ---
$db_categories = [];
$res_cat = $connect->query("SELECT DISTINCT category FROM products WHERE status='active' AND deleted_at IS NULL");
while ($row_cat = $res_cat->fetch_assoc()) {
    $db_categories[] = $row_cat['category'];
}

// ทำให้ cat ที่ส่งมาถูกต้อง/หรือ invalid
$selected_slug   = '';
$valid_category  = true;

if ($cat_param !== '') {
    if (isset($slug_map[$cat_param])) {
        $selected_slug   = $cat_param;
        $selected_db_name = $slug_map[$cat_param];
    } else {
        if (in_array($cat_param, $db_categories, true)) {
            $selected_db_name = $cat_param;
            $k = array_search($cat_param, $slug_map, true);
            if ($k !== false) $selected_slug = $k;
        } else {
            $valid_category = false;
        }
    }
}

// --- 4) โหลดสินค้า (ซ่อนสินค้าของตัวเอง) ---
$products = [];
if ($valid_category) {
    $sql = "
        SELECT 
            p.product_id, p.name, p.category, p.price, p.main_image_url,
            COALESCE(SUM(oi.qty), 0) AS sold_count
        FROM products p
        LEFT JOIN order_items oi ON oi.product_id = p.product_id
        WHERE p.status = 'active'
          AND p.deleted_at IS NULL
    ";

    $params = [];
    $types  = '';

    // ค้นหาจากข้อความ
    if ($search_query !== '') {
        $sql   .= " AND (p.name LIKE CONCAT('%', ?, '%') OR p.category LIKE CONCAT('%', ?, '%') OR p.sku LIKE CONCAT('%', ?, '%'))";
        $types .= 'sss';
        $params[] = $search_query; $params[] = $search_query; $params[] = $search_query;
    }

    // กรองหมวด
    if ($selected_db_name !== '') {
        $sql   .= " AND p.category = ?";
        $types .= 's';
        $params[] = $selected_db_name;
    }

    // ★ กรอง “สินค้าของตัวเอง” ออก ถ้าล็อกอิน
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] !== '') {
        $sql   .= " AND p.seller_user_id <> ?";
        $types .= 's';
        $params[] = (string)$_SESSION['user_id'];
    }

    $sql .= " GROUP BY p.product_id ORDER BY p.created_at DESC";

    $stmt = $connect->prepare($sql);
    if (!$stmt) { die("Prepare failed: ".$connect->error); }
    if ($types !== '') { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $rs = $stmt->get_result();
    while ($r = $rs->fetch_assoc()) {
        $products[] = $r; // ไม่ต้องเช็คซ้ำ เพราะตัดใน SQL แล้ว
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ค้นหาสินค้า</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"> 
    <link rel="stylesheet" href="search.css?v=<?php echo time(); ?>">
    <link rel="icon" href="../shop/img/logo-real.png">
</head>
<body>
    <!-- Header -->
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

    <!-- Main -->
    <main class="container">
        <div class="search-page-bar" style="margin:16px 0;">
            <form action="search.php" method="GET" style="display:flex; gap:8px; align-items:center;">
                <input type="text" name="query" placeholder="ค้นหาสินค้า..." value="<?php echo htmlspecialchars($search_query); ?>" style="padding:8px; width:320px;">
                <button type="submit" style="padding:8px 12px;"><i class="fa-solid fa-magnifying-glass"></i> ค้นหา</button>
            </form>
        </div>

        <div class="product">
            <?php if (!empty($search_query) || !empty($selected_db_name)): ?>
                <h2 style="margin-left:10px;">
                    <?php if ($search_query): ?>
                        ผลการค้นหาสำหรับ: "<?php echo htmlspecialchars($search_query); ?>"
                    <?php endif; ?>
                    <?php if ($selected_db_name): ?>
                        <?php if ($search_query) echo ' '; ?>
                        ในหมวดหมู่: "<?php echo htmlspecialchars($selected_db_name); ?>"
                    <?php endif; ?>
                </h2>
            <?php endif; ?>

            <div class="product-list" id="product-list" style="padding:12px;">
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $row): ?>
                        <?php
                            $link_url = isset($_SESSION['user_id']) ? 'product_detail.php?id=' . $row['product_id'] : 'sign-in.php';
                            $img = !empty($row['main_image_url']) ? $row['main_image_url'] : '/shop/img/default-product.png';
                        ?>
                        <div class="product-card" onclick="window.location.href='<?php echo $link_url; ?>'">
                            <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                                <p>หมวดหมู่: <?php echo htmlspecialchars($row['category']); ?></p>
                                <p>ราคา: ฿<?php echo number_format($row['price'], 2); ?></p>
                                <p>ขายแล้ว: <?php echo number_format($row['sold_count']); ?> ชิ้น</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-results-box">
                        <i class="fa-solid fa-store-slash" style="font-size:40px;"></i>
                        <p style="margin-top:10px;">ไม่พบสินค้าที่ตรงกับการค้นหา</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer (ของเดิม) -->
    <footer class="main-under">
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">ศูนย์ช่วยเหลือ</h4>
            <li style="margin-top: 10px;">สั่งซื้อสิ้นค้าอย่างไร</li>
            <li>เริ่มขายสินค้าอย่างไร</li>
            <li>ช่องทางการชำระเงิน</li>
            <li>การคืนสินค้าเเละการคืนเงิน</li>
            <li>การร้องเรียนร้านค้า</li>
            <li>ลืมรหัสผ่าน</li>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">เกี่ยวกับร้านค้า</h4>
            <li style="margin-top: 10px;">เกี่ยวกับเรา</li>
            <li>นโยบาย</li>
            <li>นโยบายความเป็นส่วนตัว</li>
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
            <li style="margin-top: 10px;"><i class="fa-brands fa-facebook"></i> facebook</li>
            <li style="margin-top: 7px;"><i class="fa-brands fa-instagram"></i> instagram</li>
            <li style="margin-top: 7px;"><i class="fa-brands fa-line"></i> line</li>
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
<?php $connect->close(); ?>
</html>
