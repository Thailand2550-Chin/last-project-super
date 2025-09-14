<?php
session_start();
include("connect.php");

$is_logged_in = isset($_SESSION['user_id']);
$user = null;
$profile_img = "../shop/img/profile_default.png"; // default

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // --- อัปโหลดรูปโปรไฟล์ใหม่ ---
    if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === 0) {
        $file = $_FILES['profile_img'];
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png','gif'];

        if (in_array(strtolower($ext), $allowed)) {
            $uploadDir = '../shop/img-profile/';

            // ลบไฟล์เก่าทั้งหมดในโฟลเดอร์ img-profile ของผู้ใช้คนนี้
            $oldFiles = glob($uploadDir.'profile_'.$user_id.'_*.*');
            foreach ($oldFiles as $old) {
                if (file_exists($old)) unlink($old);
            }

            // ตั้งชื่อไฟล์ใหม่
            $newName = 'profile_'.$user_id.'_'.time().'.'.$ext;
            $uploadPath = $uploadDir.$newName;

            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                // อัปเดตฐานข้อมูล
                $stmt = $connect->prepare("UPDATE users SET profile_img=? WHERE user_id=?");
                $stmt->bind_param("ss", $newName, $user_id);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    // --- ดึงข้อมูลผู้ใช้จาก DB ---
    $sql = "SELECT user_id, gender, profile_img FROM users WHERE user_id = ? LIMIT 1";
    $stmt = $connect->prepare($sql);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $user = $row;

        // เลือกรูปโปรไฟล์
        if (!empty($user['profile_img']) && file_exists("../shop/img-profile/".$user['profile_img'])) {
            $profile_img = "../shop/img-profile/".$user['profile_img'];
        } else {
            if ($user['gender'] === 'ชาย') {
                $profile_img = "../shop/img/profile_man.jpg";
            } elseif ($user['gender'] === 'หญิง') {
                $profile_img = "../shop/img/proflie_girl.jpg";
            } else {
                $profile_img = "../shop/img/profile_default.png";
            }
        }
    }
    $stmt->close();
}

$connect->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">
    <link rel="stylesheet" href="../shop/index.css?v=<?php echo time(); ?>">
    <link rel="icon" href="../shop/img/logo-real.png">
    <title>หน้าเเรก</title>
</head>
<body>
    <header>
        <nav class="maincontainer">
            <img src="../shop/img/logo-real.png" width="100px" height="100px" onclick="window.location.href='../shop/index.php'">
            <div class="main-meun">
                <form action="search.php" method="GET" class="ค้นหา">
                    <input type="text" name="query" class="ช่อง-ค้นหา" placeholder="ค้นหาในร้านค้า" required>
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
                <div class="icon-meun">
                    <p class="sp-1"><i class="fa-solid fa-magnifying-glass" id="search-icon"></i></p>
                    <?php if (isset($_SESSION['user_id']) && $user): ?>
                        <p onclick="window.location.href='cart.php'" class="icon-but"><i class="fa-solid fa-cart-shopping"></i></p>
                        <p onclick="window.location.href='sign-in.php'" class="icon-but"><i class="fa-solid fa-bell"></i></p>
                        <p onclick="window.location.href='user_setting.php'">
                            <img src="<?php echo $profile_img; ?>" class="profile-img" alt="">
                        </p>
                    <?php else: ?>
                        <p onclick="window.location.href='sign-in.php'" class="icon-but"><i class="fa-solid fa-cart-shopping"></i></p>
                        <p onclick="window.location.href='sign-in.php'" class="icon-but"><i class="fa-solid fa-bell"></i></p>
                        <p onclick="window.location.href='sign-in.php'" class="icon-but-1"><i class="fa-solid fa-circle-user"></i></p>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>
    <nav class="container">
        <div class="เเท็บdropdrown1">
        <form action="search.php" method="GET" class="ค้นหา2">
            <input type="text" class="ช่อง-ค้นหา" name="query" placeholder="ค้นหาในร้านค้า" required>
            <button><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>
        </div>
        <div class="main-ads">
            <div class="carousel">
                <div class="slides">
                    <img src="../shop/img/ads1.jpg" alt="ad1">
                    <img src="../shop/img/ads2.jpg" alt="ad2">
                    <img src="../shop/img/ads3.jpg" alt="ad3">
                    <img src="../shop/img/ads4.jpg" alt="ad4">
                    <img src="../shop/img/ads5.jpg" alt="ad5">
                </div>
            </div>
        </div>
        <div class="cards-container">
    <h2>หมวดหมู่ สินค้า</h2>
    <div class="card-table">
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('ความงามและของใช้ส่วนตัว'); ?>'">
        <div class="img-card">
            <img src="../shop/img-type-store/beauty.png">
        </div>
        <div class="text-type">
            <p>ความงามเเละของใช้ส่วนตัว</p>
        </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/electronics.png">
            </div>
            <div class="text-type">
                <p>เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('บ้าน & ของตกแต่ง'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/home.png">
            </div>
            <div class="text-type">
                <p>บ้าน & ของตกแต่ง</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('อาหาร & เครื่องดื่ม'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/food.png">
            </div>
            <div class="text-type">
                <p>อาหาร & เครื่องดื่ม</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('กีฬา & กิจกรรมกลางแจ้ง'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/football.png">
            </div>
            <div class="text-type">
                <p>กีฬา & กิจกรรมกลางแจ้ง</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('เด็ก & ของเล่น'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/toy.png">
            </div>
            <div class="text-type">
                <p>เด็ก & ของเล่น</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('หนังสือ & ความบันเทิง'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/book.png">
            </div>
            <div class="text-type">
                <p>หนังสือ & ความบันเทิง</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('สัตว์เลี้ยง'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/pet.png">
            </div>
            <div class="text-type">
                <p>สัตว์เลี้ยง</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('ยานยนต์ & อุปกรณ์เสริม'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/car.png">
            </div>
            <div class="text-type">
                <p>ยานยนต์ & อุปกรณ์เสริม</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('ผลิตภัณฑ์เพื่อสุขภาพ'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/drug.png">
            </div>
            <div class="text-type">
                <p>ผลิตภัณฑ์เพื่อสุขภาพ</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('เกม & อุปกรณ์เสริม'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/game.png">
            </div>
            <div class="text-type">
                <p>เกม & อุปกรณ์เสริม</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('สินค้าแม่ & เด็ก'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/mother.png">
            </div>
            <div class="text-type">
                <p>สินค้าแม่ & เด็ก</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('สินค้าประเภทอื่น ๆ'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/other.png">
            </div>
            <div class="text-type">
                <p>สินค้าประเภทอื่น ๆ</p>
            </div>
        </div>
        <div class="card" onclick="window.location.href='search.php?cat=<?php echo urlencode('สินค้าลดราคาพิเศษ'); ?>'">
            <div class="img-card">
                <img src="../shop/img-type-store/sale.png">
            </div>
            <div class="text-type">
                <p>สินค้าลดราคาพิเศษ</p>
            </div>
        </div>
    </div>
</div>
        <div class="ads-1">
            <img src="../shop/img-ads/ส่วนลด1.png">
        </div>
        <div class="product">
    <h2 class="topic-product-text">สินค้าสำหรับคุณ</h2>
    <div class="product-table">
        <div id="product-list">
            <div class="no-product">
                <i class="fa-solid fa-face-frown"></i><br>
                <p>อภัย ไม่มีสินค้าขณะนี้</p>
            </div>
        </div>
    </div>
</div>
    </nav>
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
    <script>
        const userIsLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
        const CURRENT_USER_ID = <?php echo json_encode($_SESSION['user_id'] ?? null); ?>
    </script>
    <script>
        const sp1 = document.querySelector('.sp-1');
        const dropdown = document.querySelector('.เเท็บdropdrown1');
        sp1.addEventListener('click', (event) => {
        event.stopPropagation(); // กันไม่ให้ไปถึง document
        if (dropdown.style.display === "flex") {
            dropdown.style.display = "none";
        } else {
            dropdown.style.display = "flex";
        }
        });
        // ถ้าคลิกนอก dropdown ให้ซ่อน
        document.addEventListener('click', () => {
            dropdown.style.display = "none";
        });
        // ถ้าคลิกข้างใน dropdown ไม่ให้หายไป
        dropdown.addEventListener('click', (event) => {
            event.stopPropagation();
        });
    </script>
    <script>
// แปลงยอดขายเป็นหน่วยไทย: 2.5 แสน, 1.0 ล้าน ฯลฯ
function formatSoldQtyThai(n){
  n = Number(n) || 0;
  const tidy = x => (Math.round(x*10)/10).toString();
  if (n < 1_000)     return ''+n;
  if (n < 10_000)    return tidy(n/1_000).replace(/\.0$/,'') + ' พัน';
  if (n < 100_000)   return tidy(n/10_000).replace(/\.0$/,'') + ' หมื่น';
  if (n < 1_000_000) return tidy(n/100_000).replace(/\.0$/,'') + ' แสน';
  return tidy(n/1_000_000).replace(/\.0$/,'') + ' ล้าน';
}
function esc(s){
  return String(s ?? '').replace(/[&<>"']/g,
    m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

async function loadProducts(){
  const list = document.getElementById('product-list');
  try {
    // ★ ถ้าล็อกอิน ส่งสัญญาณให้ API ตัดสินค้าของเราออกตั้งแต่ SQL
    const url = userIsLoggedIn
      ? '/shop/sales_api/get_products.php?exclude_self=1'
      : '/shop/sales_api/get_products.php';

    const res  = await fetch(url, { credentials:'same-origin' });

    const text = await res.text();
    let data;
    try { data = JSON.parse(text); }
    catch { throw new Error('Invalid JSON from API'); }

    if (!data.ok) throw new Error(data.message || 'โหลดสินค้าล้มเหลว');

    let items = Array.isArray(data.items) ? data.items : [];

    // ★ กันซ้ำชั้นสอง: ถ้า API ส่งฟิลด์ seller_user_id มา ให้กรองอีกที
    if (userIsLoggedIn && CURRENT_USER_ID) {
      items = items.filter(p => String(p.seller_user_id ?? '') !== String(CURRENT_USER_ID));
    }

    if (!items.length){
      list.innerHTML = `
        <div class="no-product">
          <i class="fa-solid fa-face-frown"></i><br>
          <p>อภัย ไม่มีสินค้าขณะนี้</p>
        </div>`;
      return;
    }

    list.innerHTML = '';
    items.forEach(p=>{
      const img   = p.main_image_url || '/shop/img/placeholder.png';
      const sold  = formatSoldQtyThai(p.sold_qty);
      const price = (Number(p.price) || 0).toFixed(2);

      const card = document.createElement('div');
      card.className = 'product-card';
      card.style.cursor = 'pointer';
      card.setAttribute('role', 'link');
      card.setAttribute('tabindex', '0');

      // ★ กันเข้าหน้าซื้อของตัวเอง (เผื่อ API ยังไม่กรอง)
      const isOwner = userIsLoggedIn && CURRENT_USER_ID && String(p.seller_user_id ?? '') === String(CURRENT_USER_ID);
      if (isOwner) return; // ข้ามการ์ดนี้ไปเลย

      card.addEventListener('click', () => {
        if (userIsLoggedIn) {
          location.href = `product_detail.php?id=${p.product_id}`;
        } else {
          location.href = 'sign-in.php';
        }
      });
      card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          card.click();
        }
      });

      card.innerHTML = `
        <img src="${esc(img)}" alt="Product">
        <div class="product-info">
          <h3>${esc(p.name)}</h3>
          <p>หมวดหมู่: ${esc(p.category || '-')}</p>
          <p>ราคา: ฿${price}</p>
          <p>ขายแล้ว: ${sold} ชิ้น</p>
        </div>
      `;
      list.appendChild(card);
    });
  } catch (e){
    console.error(e);
    const list = document.getElementById('product-list');
    list.innerHTML = `
      <div class="no-product">
        <i class="fa-solid fa-face-frown"></i><br>
        <p>โหลดสินค้าล้มเหลว</p>
      </div>`;
  }
}

window.addEventListener('DOMContentLoaded', loadProducts);
</script>
</body>
</html>