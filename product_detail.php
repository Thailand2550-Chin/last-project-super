<?php
declare(strict_types=1);
session_start();

/* ===== บังคับให้ล็อกอินก่อนเสมอ (ไม่มี output ก่อน header) ===== */
if (empty($_SESSION['user_id'])) {
    $ret = 'product_detail.php';
    if (isset($_GET['id'])) $ret .= '?id='.(int)$_GET['id'];
    header('Location: sign-in.php?return='.rawurlencode($ret));
    exit;
}

require_once 'connect.php';
$connect->set_charset('utf8mb4');

/* --- 1) ดึงข้อมูลผู้ใช้สำหรับ Header --- */
$user = null;
$profile_img = "../shop/img/profile_default.png";
$user_id = (string)$_SESSION['user_id'];

if ($st = $connect->prepare("SELECT user_id, gender, profile_img FROM users WHERE user_id = ? LIMIT 1")) {
    $st->bind_param("s", $user_id);
    $st->execute();
    $res = $st->get_result();
    if ($row = $res->fetch_assoc()) {
        $user = $row;
        if (!empty($user['profile_img']) && file_exists("../shop/img-profile/".$user['profile_img'])) {
            $profile_img = "../shop/img-profile/".$user['profile_img'];
        } else {
            if (($user['gender'] ?? '') === 'ชาย')   $profile_img = "../shop/img/profile_man.jpg";
            elseif (($user['gender'] ?? '') === 'หญิง') $profile_img = "../shop/img/profile_girl.jpg";
        }
    }
    $st->close();
}

/* --- 2) รับ ID สินค้าและดึงข้อมูล --- */
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
$product_images = [];
$product_variants = [];

if ($product_id > 0) {
    $sql_product = "
        SELECT 
            p.*,
            u.username    AS seller_name,
            u.profile_img AS seller_profile_img,
            u.gender      AS seller_gender,
            u.last_login  AS seller_last_login,
            u.created_at  AS seller_join_date,
            (
                SELECT COUNT(*)
                FROM products AS pp
                WHERE pp.seller_user_id = p.seller_user_id
                  AND pp.status = 'active'
                  AND pp.deleted_at IS NULL
            ) AS seller_product_count,
            COALESCE(SUM(oi.qty), 0) AS sold_count
        FROM products AS p
        JOIN users   AS u  ON p.seller_user_id = u.user_id
        LEFT JOIN order_items AS oi ON p.product_id = oi.product_id
        WHERE p.product_id = ?
          AND p.status = 'active'
          AND p.deleted_at IS NULL
        GROUP BY p.product_id, u.user_id
    ";
    $stmt = $connect->prepare($sql_product);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $product = $result->fetch_assoc();

        // รูปทั้งหมดของสินค้า
        $stmt_images = $connect->prepare("SELECT image_url FROM product_images WHERE product_id = ? ORDER BY image_id ASC");
        $stmt_images->bind_param("i", $product_id);
        $stmt_images->execute();
        $result_images = $stmt_images->get_result();
        while($row = $result_images->fetch_assoc()) {
            if (!empty($row['image_url'])) $product_images[] = $row['image_url'];
        }
        $stmt_images->close();

        // ตัวเลือกที่พร้อมขาย (in_stock > 0)
        $stmt_variants = $connect->prepare("SELECT variant_id, attributes_json, price, in_stock FROM product_variants WHERE product_id = ? AND in_stock > 0 ORDER BY variant_id ASC");
        $stmt_variants->bind_param("i", $product_id);
        $stmt_variants->execute();
        $result_variants = $stmt_variants->get_result();
        while($row = $result_variants->fetch_assoc()) {
            $product_variants[] = $row;
        }
        $stmt_variants->close();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product ? htmlspecialchars($product['name']) : 'ไม่พบสินค้า'; ?></title>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="search.css">
    <link rel="stylesheet" href="product_detail.css?v=<?php echo time(); ?>">
    <link rel="icon" href="../shop/img/logo-real.png">
</head>
<body>
<header>
    <nav class="maincontainer">
        <img src="../shop/img/logo-real.png" width="100" height="100" onclick="window.location.href='index.php'" style="cursor:pointer;">
        <div class="icon-meun">
            <?php if (!empty($_SESSION['user_id']) && $user): ?>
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
        <form action="search.php" method="GET">
            <input type="text" name="query" placeholder="ค้นหาสินค้า..." required>
            <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
    </div>

    <?php if ($product): ?>
    <div class="product-detail-container">
        <div class="product-gallery">
            <div class="main-image-wrapper">
                <img id="main-product-image"
                     src="<?php echo htmlspecialchars($product_images[0] ?? ($product['main_image_url'] ?: '/shop/img/default-product.png')); ?>"
                     alt="Product Image">
            </div>
            <div class="thumbnail-strip">
                <?php foreach ($product_images as $img): ?>
                    <img src="<?php echo htmlspecialchars($img); ?>" class="thumbnail-item" onclick="changeMainImage(this)">
                <?php endforeach; ?>
            </div>
        </div>

        <div class="product-info-details">
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>
            <div class="product-meta">
                <div class="product-rating">
                    <span class="rating-score">0.0</span>
                    <i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i>
                </div>
                <div class="meta-divider"></div>
                <div class="product-reviews-count">
                    <span>0</span> รีวิว
                </div>
                <div class="meta-divider"></div>
                <div class="product-sold-count">
                    ขายแล้ว <span><?php echo number_format((float)$product['sold_count']); ?></span> ชิ้น
                </div>
            </div>

            <div class="product-price-section">
                <span id="product-price" class="current-price">฿<?php echo number_format((float)$product['price'], 2); ?></span>
            </div>

            <div class="product-shipping">
                <i class="fa-solid fa-truck"></i>
                <span>การจัดส่ง | คาดว่าจะได้รับสินค้าวันที่
                    <?php echo date("d M", strtotime("+3 days")) . ' - ' . date("d M", strtotime("+5 days")); ?>
                </span>
            </div>

            <?php if (!empty($product_variants)): ?>
            <div class="product-variants">
                <label class="variant-label">ตัวเลือก:</label>
                <div class="variant-options">
                    <?php foreach($product_variants as $variant): ?>
                        <label class="variant-option">
                            <input type="radio"
                                   name="variant_id"
                                   value="<?php echo (int)$variant['variant_id']; ?>"
                                   data-price="<?php echo htmlspecialchars((string)$variant['price']); ?>"
                                   data-stock="<?php echo (int)$variant['in_stock']; ?>">
                            <span>
                            <?php
                                $attrs = json_decode((string)$variant['attributes_json'], true);
                                if (is_array($attrs) && !empty($attrs)) {
                                    $vals = [];
                                    foreach ($attrs as $v) $vals[] = htmlspecialchars((string)$v);
                                    echo implode(', ', $vals);
                                } else {
                                    echo 'N/A';
                                }
                            ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="product-quantity">
                <label class="quantity-label">จำนวน:</label>
                <div class="quantity-selector">
                    <button onclick="changeQty(-1)">-</button>
                    <input type="number" id="quantity-input" value="1" min="1" max="999">
                    <button onclick="changeQty(1)">+</button>
                </div>
            </div>

            <div class="product-actions" data-product-id="<?php echo (int)$product['product_id']; ?>">
                <button id="add-to-cart-btn" class="btn btn-add-to-cart">
                    <i class="fa-solid fa-cart-plus"></i> เพิ่มไปยังรถเข็น
                </button>
                <button id="buy-now-btn" class="btn btn-buy-now">ซื้อสินค้า</button>
            </div>
        </div>
    </div>

    <div class="product-description-section">
        <h2>รายละเอียดสินค้า</h2>
        <p><?php echo nl2br(htmlspecialchars((string)$product['description'])); ?></p>
    </div>

    <div class="product-reviews-section">
        <h2>รีวิวสินค้า</h2>
        <div class="reviews-summary">
            <div class="summary-score">
                <span class="score">0.0</span>
                <span class="out-of">/ 5.0</span>
            </div>
            <div class="summary-stars">
                <i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i><i class="fa-regular fa-star"></i>
            </div>
            <span class="total-reviews">(จาก 0 รีวิว)</span>
        </div>
        <div class="review-list">
            <div class="no-reviews-placeholder">
                <i class="fa-solid fa-comments"></i>
                <p>ยังไม่มีรีวิวสำหรับสินค้านี้</p>
                <span>เป็นคนแรกที่รีวิว!</span>
            </div>
        </div>
    </div>

    <div class="seller-info-container">
        <div class="seller-profile">
            <?php
                $seller_img = "../shop/img/profile_default.png";
                if (!empty($product['seller_profile_img']) && file_exists("../shop/img-profile/".$product['seller_profile_img'])) {
                    $seller_img = "../shop/img-profile/".$product['seller_profile_img'];
                } else {
                    if (($product['seller_gender'] ?? '') === 'ชาย')   $seller_img = "../shop/img/profile_man.jpg";
                    elseif (($product['seller_gender'] ?? '') === 'หญิง') $seller_img = "../shop/img/profile_girl.jpg";
                }
            ?>
            <img src="<?php echo htmlspecialchars($seller_img); ?>" alt="Seller Profile">
            <div class="seller-name-status">
                <span class="seller-name"><?php echo htmlspecialchars((string)$product['seller_name']); ?></span>
                <span class="seller-last-seen" data-lastlogin="<?php echo htmlspecialchars((string)$product['seller_last_login']); ?>"></span>
            </div>
        </div>
        <div class="seller-stats">
            <div class="stat-item">
                <span class="stat-value"><?php echo number_format((int)$product['seller_product_count']); ?></span>
                <span class="stat-label">สินค้า</span>
            </div>
            <div class="stat-item">
                <span class="stat-value"><?php echo date("d M Y", strtotime((string)$product['seller_join_date'])); ?></span>
                <span class="stat-label">เข้าร่วม</span>
            </div>
        </div>
    </div>

    <div class="related-products-section">
        <h2>สินค้าที่คุณอาจชอบ</h2>
        <div class="product-table" id="related-product-list">
            <?php
                $user_id_sess = $_SESSION['user_id'] ?? null;
                if ($user_id_sess) {
                    $sql_related = "
                        SELECT p.*, p.seller_user_id, COALESCE(SUM(oi.qty), 0) AS sold_count
                        FROM products AS p
                        LEFT JOIN order_items AS oi ON p.product_id = oi.product_id
                        WHERE p.product_id != ?
                          AND p.status = 'active'
                          AND p.deleted_at IS NULL
                          AND p.seller_user_id <> ?
                        GROUP BY p.product_id
                        ORDER BY RAND()
                        LIMIT 12
                    ";
                    $stmt_related = $connect->prepare($sql_related);
                    $stmt_related->bind_param("is", $product_id, $user_id_sess);
                } else {
                    $sql_related = "
                        SELECT p.*, p.seller_user_id, COALESCE(SUM(oi.qty), 0) AS sold_count
                        FROM products AS p
                        LEFT JOIN order_items AS oi ON p.product_id = oi.product_id
                        WHERE p.product_id != ?
                          AND p.status = 'active'
                          AND p.deleted_at IS NULL
                        GROUP BY p.product_id
                        ORDER BY RAND()
                        LIMIT 12
                    ";
                    $stmt_related = $connect->prepare($sql_related);
                    $stmt_related->bind_param("i", $product_id);
                }
                $stmt_related->execute();
                $result_related = $stmt_related->get_result();
                while($row = $result_related->fetch_assoc()) {
                    $link_url = !empty($_SESSION['user_id'])
                        ? 'product_detail.php?id=' . (int)$row['product_id']
                        : 'sign-in.php';
                    $img = !empty($row["main_image_url"]) ? $row["main_image_url"] : '/shop/img/default-product.png';
                    echo '<div class="product-card" onclick="window.location.href=\'' . $link_url . '\'">';
                    echo '  <img src="' . htmlspecialchars($img) . '" alt="' . htmlspecialchars((string)$row["name"]) . '">';
                    echo '  <div class="product-info">';
                    echo '      <h3>' . htmlspecialchars((string)$row["name"]) . '</h3>';
                    echo '      <p>หมวดหมู่: ' . htmlspecialchars((string)$row["category"]) . '</p>';
                    echo '      <p>ราคา: ฿' . number_format((float)$row["price"], 2) . '</p>';
                    echo '      <p>ขายแล้ว: ' . number_format((float)$row["sold_count"]) . ' ชิ้น</p>';
                    echo '  </div>';
                    echo '</div>';
                }
                $stmt_related->close();
            ?>
        </div>
    </div>

    <?php else: ?>
        <div class="no-results-box">
            <i class="fa-solid fa-box-open"></i>
            <p>ไม่พบสินค้าที่คุณต้องการ</p>
        </div>
    <?php endif; ?>
</main>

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
        <img src="../shop/img-bank/kasikorn-bank.jpg" width="100" height="33.3" style="border-radius:5px;margin-top:10px;">
        <img src="../shop/img-bank/SCB.jpg" width="100" height="33.3" style="border-radius:5px;"><br>
        <img src="../shop/img-bank/ดาวน์โหลด.png" width="100" height="33.3" style="border-radius:5px;">
        <img src="../shop/img-bank/visa-logo-new.jpg" width="100" height="33.3" style="border-radius:5px;"><br>
        <img src="../shop/img-bank/ttb-commercial-logo-hori.jpg" width="100" height="33.3" style="border-radius:5px;"><br>
        <h4 style="font-size: 1.25rem;margin-top: 15px;">บริการจัดส่ง</h4>
        <img src="../shop/img-ขนส่ง/n-12_15116_5e0d6ef39cc92.webp" width="60" height="30" style="border-radius:5px;margin-top:10px;">
        <img src="../shop/img-ขนส่ง/flash.jpg" width="60" height="30" style="border-radius:5px;"><br>
        <img src="../shop/img-ขนส่ง/jtexpress.jpg" width="60" height="30" style="border-radius:5px;">
        <img src="../shop/img-ขนส่ง/kerry.jpg" width="60" height="30" style="border-radius:5px;"><br>
    </div>
    <div class="main-under-topic">
        <h4 style="font-size: 1.25rem;margin-top: 25px;">ติดตามเรา</h4>
        <li style="margin-top: 10px;"><i class="fa-brands fa-facebook"></i> facebook</li>
        <li style="margin-top: 7px;"><i class="fa-brands fa-instagram"></i> instagram</li>
        <li style="margin-top: 7px;"><i class="fa-brands fa-line"></i> line</li>
    </div>
    <div class="main-under-topic">
        <h4 style="font-size: 1.25rem;margin-top: 25px;">ดาวน์โหลดเเอปพลิเคชั่น</h4>
        <img src="../shop/img/logo-real.png" width="100" height="100" style="margin-top:10px;">
    </div>
</footer>

<footer class="main-under2">
    <hr>
    <h3 style="margin-top: 7px;">© 2025 Pure Q. All Rights Reserved</h3>
</footer>

<footer class="main-under-mini">
    <nav class="main-meun-under-mini">
        <div class="main-meun-under-mini-but-1">
            <?php if (!empty($_SESSION['user_id']) && $user): ?>
                <button class="meun-mini-but-1" onclick="window.location.href='index.php'">
                    <i class="fa-solid fa-house"></i><br><p>หน้าเเรก</p>
                </button>
                <button class="meun-mini-but-1" onclick="window.location.href='cart.php'">
                    <i class="fa-solid fa-cart-shopping"></i><br><p>ของที่สั่งซื้อ</p>
                </button>
                <button class="meun-mini-but-1">
                    <i class="fa-solid fa-headphones"></i><br><p>ศูนย์ช่วยเหลือ</p>
                </button>
                <button class="meun-mini-but-1">
                    <i class="fa-solid fa-bell"></i><br><p>การเเจ้งเตือน</p>
                </button>
            <?php else: ?>
                <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                    <i class="fa-solid fa-house"></i><br><p>หน้าเเรก</p>
                </button>
                <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                    <i class="fa-solid fa-cart-shopping"></i><br><p>ของที่สั่งซื้อ</p>
                </button>
                <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                    <i class="fa-solid fa-headphones"></i><br><p>ศูนย์ช่วยเหลือ</p>
                </button>
                <button class="meun-mini-but-1" onclick="window.location.href='sign-in.php'">
                    <i class="fa-solid fa-bell"></i><br><p>การเเจ้งเตือน</p>
                </button>
            <?php endif; ?>
            <button class="meun-mini-but-1">
                <?php if (!empty($_SESSION['user_id']) && $user): ?>
                    <p onclick="window.location.href='user_setting.php'">
                        <img src="<?php echo htmlspecialchars($profile_img); ?>" class="profile-img-mini" alt="">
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
            Samsung, Xiaomi และ OPPO ไม่มีรุ่นใดที่มีความกว้างหน้าจอต่ำกว่า 320 พิกเซลอีกแล้ว ...</h3>
    </div>
    <div class="img-error">
        <img src="../shop/img/logo-real.png">
    </div>
    <p class="last-text-error">© 2025 Pure Q. All Rights Reserved</p>
</nav>

<script src="product_detail.js"></script>
</body>
<?php $connect->close(); ?>
</html>