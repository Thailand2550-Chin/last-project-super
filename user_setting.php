<?php
session_start();
require_once __DIR__ . '/connect.php';
date_default_timezone_set('Asia/Bangkok');

if (!isset($_SESSION['user_id'])) {
    header("Location: sign-in.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// --- ดึงข้อมูลผู้ใช้ ---
$sql = "SELECT * FROM users WHERE user_id = ? LIMIT 1";
$stmt = $connect->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$row = $result->fetch_assoc()) {
    // ให้แจ้งเตือนด้วย JS ในหน้าแทน echo HTML ก่อน header
    $stmt->close();
    $connect->close();
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body>
    <script>Swal.fire('เกิดข้อผิดพลาด!','ไม่พบข้อมูลผู้ใช้!','error').then(()=>location.href='sign-in.php');</script>
    </body></html>";
    exit();
}

$user = $row;
$stmt->close();

// --- เตรียมรูปโปรไฟล์ sidebar ---
// *ไฟล์จริงบนดิสก์* ใช้ __DIR__
// *URL ให้เบราว์เซอร์* ให้เป็นพาธสัมพัทธ์จากไฟล์นี้
$profileDirDisk = __DIR__ . '/img-profile/';
$profileDirUrl  = 'img-profile/';

$profile_img_url = 'img/profile_default.png';
if (!empty($user['gender'])) {
    if ($user['gender'] === 'ชาย')  $profile_img_url = 'img/profile_man.jpg';
    elseif ($user['gender'] === 'หญิง') $profile_img_url = 'img/profile_girl.jpg';
}

if (!empty($user['profile_img'])) {
    $candidate = $profileDirDisk . $user['profile_img'];
    if (file_exists($candidate)) {
        $profile_img_url = $profileDirUrl . $user['profile_img'];
    }
}

// --- อัปโหลดรูปโปรไฟล์ (AJAX POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] === 0) {
    $file = $_FILES['profile_img'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif'];
    $maxSize = 2 * 1024 * 1024; // 2 MB

    header('Content-Type: application/json; charset=UTF-8');

    if (!in_array($ext, $allowed)) {
        echo json_encode(['status'=>'error','message'=>'ไฟล์ต้องเป็นรูปภาพ (jpg, jpeg, png, gif)']);
        exit();
    }
    if ($file['size'] > $maxSize) {
        echo json_encode(['status'=>'error','message'=>'ขนาดไฟล์ต้องไม่เกิน 2 MB']);
        exit();
    }

    // ลบไฟล์เก่าของผู้ใช้
    foreach (glob($profileDirDisk . 'profile_' . $user_id . '_*.*') as $old) {
        @unlink($old);
    }

    $newName    = 'profile_' . $user_id . '_' . time() . '.' . $ext;
    $uploadDisk = $profileDirDisk . $newName;
    $uploadUrl  = $profileDirUrl  . $newName; // คืนให้ฝั่งเบราว์เซอร์

    if (move_uploaded_file($file['tmp_name'], $uploadDisk)) {
        $stmtUpdate = $connect->prepare("UPDATE users SET profile_img=? WHERE user_id=?");
        $stmtUpdate->bind_param("ss", $newName, $user_id);
        $stmtUpdate->execute();
        $stmtUpdate->close();

        echo json_encode(['status'=>'success','path'=>$uploadUrl]);
        exit();
    } else {
        echo json_encode(['status'=>'error','message'=>'อัปโหลดไฟล์ไม่สำเร็จ']);
        exit();
    }
}

// --- logout พร้อมอัปเดต last_logout ---
if (isset($_GET['logout'])) {
    $now = date('Y-m-d H:i:s');
    $update_logout = $connect->prepare("UPDATE users SET last_logout = ? WHERE user_id = ?");
    $update_logout->bind_param("ss", $now, $user_id);
    $update_logout->execute();
    $update_logout->close();

    session_destroy();
    header("Location: sign-in.php");
    exit();
}
// --- สมัครเป็นผู้ขาย (Single-Step, AJAX) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['seller_apply'])) {
    define('APP_DEBUG', true);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    @ini_set('display_errors','0');
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header_remove('X-Powered-By');
    header('Content-Type: application/json; charset=UTF-8');

    try {
        if (empty($_SESSION['user_id'])) {
            echo json_encode(['status'=>'error','message'=>'กรุณาเข้าสู่ระบบก่อน'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $uid = $_SESSION['user_id'];
        unset($_POST['user_id']); // ห้ามรับจากฝั่ง client

        // รับค่า
        $account_type        = $_POST['account_type']        ?? '';
        $first_name          = trim($_POST['first_name']     ?? '');
        $last_name           = trim($_POST['last_name']      ?? '');
        $email               = trim($_POST['email']          ?? '');
        $phone_raw           = $_POST['phone']               ?? '';
        $referral_source     = $_POST['referral_source']     ?? '';
        $categories_arr      = $_POST['categories']          ?? []; // array
        $bank_name           = trim($_POST['bank_name']      ?? '');
        $bank_account_type   = $_POST['bank_account_type']   ?? '';
        $bank_account_name   = trim($_POST['bank_account_name'] ?? '');
        $bank_account_number = preg_replace('/\D+/', '', $_POST['bank_account_number'] ?? '');
        $bank_branch         = trim($_POST['bank_branch']    ?? '');
        $national_id         = preg_replace('/\D+/', '', $_POST['national_id'] ?? '');
        $agreement_1         = isset($_POST['agreement_1']) ? 1 : 0;
        $agreement_2         = isset($_POST['agreement_2']) ? 1 : 0;

        // ทำความสะอาด/ตรวจสอบ
        $phone = preg_replace('/\D+/', '', $phone_raw);

        $errs = [];
        if (!in_array($account_type, ['ส่วนบุคคล','องค์กร'], true)) $errs[] = 'ประเภทบัญชีไม่ถูกต้อง';
        if ($first_name === '') $errs[] = 'กรุณากรอกชื่อจริง';
        if ($last_name  === '') $errs[] = 'กรุณากรอกนามสกุล';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = 'อีเมลไม่ถูกต้อง';
        if ($phone === '' || strlen($phone) < 9 || strlen($phone) > 15) $errs[] = 'เบอร์โทรไม่ถูกต้อง';
        if (!in_array($referral_source, ['recommend','social','other'], true)) $errs[] = 'เลือกช่องทางรู้จัก Pure Q';
        if (!is_array($categories_arr) || count($categories_arr) < 1) $errs[] = 'กรุณาเลือกหมวดสินค้าที่สนใจอย่างน้อย 1 หมวด';
        if ($bank_name === '') $errs[] = 'กรุณากรอกชื่อธนาคาร';
        if (!in_array($bank_account_type, ['ออมทรัพย์','กระแสรายวัน'], true)) $errs[] = 'ประเภทบัญชีธนาคารไม่ถูกต้อง';
        if ($bank_account_name === '') $errs[] = 'กรุณากรอกชื่อบัญชี';
        if ($bank_account_number === '' || strlen($bank_account_number) < 6 || strlen($bank_account_number) > 20) $errs[] = 'เลขที่บัญชีไม่ถูกต้อง';
        if ($national_id === '' || strlen($national_id) !== 13) $errs[] = 'เลขบัตรประชาชนต้องมี 13 หลัก';
        if (!$agreement_1 || !$agreement_2) $errs[] = 'กรุณายอมรับข้อกำหนดทั้งหมด';

        if ($errs) {
            echo json_encode(['status'=>'error','message'=>implode("\n", $errs)], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // JSON เก็บหมวด
        $categories_json = json_encode(array_values($categories_arr), JSON_UNESCAPED_UNICODE);

        if (method_exists($connect, 'set_charset')) { $connect->set_charset('utf8mb4'); }

        // มีใบสมัครเดิมไหม?
        $stmt = $connect->prepare("SELECT seller_id FROM user_seller WHERE user_id=? LIMIT 1");
        $stmt->bind_param("s", $uid);
        $stmt->execute();
        $exist = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exist) {
            $sellerId = (int)$exist['seller_id'];
            $stmt = $connect->prepare("
                UPDATE user_seller
                SET first_name=?, last_name=?, email=?, phone=?, account_type=?, referral_source=?, categories_json=?,
                    bank_name=?, bank_account_name=?, bank_account_number=?, bank_account_type=?, bank_branch=?,
                    national_id=?, agreement_1=?, agreement_2=?, status='pending'
                WHERE seller_id=? AND user_id=?
            ");
            $stmt->bind_param(
                "sssssssssssssiis",
                $first_name, $last_name, $email, $phone, $account_type, $referral_source, $categories_json,
                $bank_name, $bank_account_name, $bank_account_number, $bank_account_type, $bank_branch,
                $national_id, $agreement_1, $agreement_2, $sellerId, $uid
            );
        } else {
            $stmt = $connect->prepare("
                INSERT INTO user_seller
                (user_id, first_name, last_name, email, phone, account_type, referral_source, categories_json,
                 bank_name, bank_account_name, bank_account_number, bank_account_type, bank_branch, national_id,
                 agreement_1, agreement_2, status, created_at)
                VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->bind_param(
                "ssssssssssssssii",
                $uid, $first_name, $last_name, $email, $phone, $account_type, $referral_source, $categories_json,
                $bank_name, $bank_account_name, $bank_account_number, $bank_account_type, $bank_branch, $national_id,
                $agreement_1, $agreement_2
            );
        }

        $stmt->execute();
        $stmt->close();

        echo json_encode(['status'=>'success'], JSON_UNESCAPED_UNICODE);

    } catch (Throwable $e) {
        $msg = 'Server error';
        if (defined('APP_DEBUG') && APP_DEBUG) {
            $msg = '[DEBUG] ' . $e->getMessage();
            error_log('[seller_apply] ' . $e->getMessage() . "\n" . $e->getTraceAsString());
        }
        http_response_code(500);
        echo json_encode(['status'=>'error','message'=>$msg], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
// สถานะใบสมัครผู้ขายของผู้ใช้นี้ (ล่าสุด)
$seller_status = null;
$seller_stmt = $connect->prepare("SELECT status FROM user_seller WHERE user_id = ? ORDER BY seller_id DESC LIMIT 1");
$seller_stmt->bind_param("s", $user_id);
$seller_stmt->execute();
if ($rowS = $seller_stmt->get_result()->fetch_assoc()) {
    $seller_status = $rowS['status']; // 'pending' | 'approved' | 'rejected'
}
$seller_stmt->close();
// ไม่ปิด $connect ตรงนี้ก็ได้ ปล่อยให้ PHP ปิดเองเมื่อสิ้นสุดสคริปต์
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="screen_user_setting/profile.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="user_setting.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="order.css?v=<?php echo time(); ?>">
    <link rel="icon" href="img/logo-real.png">
    <script>
        // สถานะจากฝั่งเซิร์ฟเวอร์ ให้ JS อ่านได้
        window.__SELLER_STATUS__ = <?php echo json_encode($seller_status ?: ""); ?>; // "", "pending", "approved", "rejected"
        window.__USER_TYPE__     = <?php echo json_encode($user['type'] ?? "buyer"); ?>; // "buyer" | "seller" | "admin" ...
    </script>
    <script src="user_setting.js?v=<?php echo time(); ?>"></script>
    <title>หน้าการตั้งค่า</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<header class="header-main">
  <img src="img/logo-real.png" width="100" height="100" onclick="window.location.href='index.php'">
  <h1 style="margin:auto 25px auto 0;">หน้าการตั้งค่า</h1>

  
  <!-- ปุ่มเมนู: แสดงเฉพาะจอ ≤1200px -->
<button class="menu-toggle" aria-label="เปิดเมนู" aria-controls="drawer" aria-expanded="false">
  <i class="fa-solid fa-bars" aria-hidden="true"></i>
</button>
</header>
<nav class="container">
    <div class="main-menu">
        <img src="<?php echo htmlspecialchars($profile_img_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile">
        <h3 style="margin-bottom: 15px;"><?php echo htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
        <hr style="height: 2px;width: 150px;margin: 0 0 15px 0;">
        <p class="menu-item" data-section="1"><i class="fa-solid fa-user"></i> บัญชีของฉัน</p>
        <p class="menu-item" data-section="2"><i class="fa-solid fa-cart-shopping"></i> การซื้อของฉัน</p>
        <p class="menu-item" data-section="5"><i class="fa-solid fa-user-tie"></i> การขายของ</p>
        <p><a href="user_setting.php?logout=true"><i class="fa-solid fa-arrow-right-from-bracket"></i> ออกจากระบบ</a></p>
    </div>

    <div class="Information-screen" id="info-screen"></div>
</nav>
<!-- Drawer / Slide-in Menu -->
<div id="drawer" class="drawer" aria-hidden="true">
  <div class="drawer-overlay" data-drawer-close></div>
  <aside class="drawer-panel" role="dialog" aria-label="เมนูการตั้งค่า">
    <div class="drawer-header">
      <img src="<?php echo htmlspecialchars($profile_img_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile" class="drawer-avatar">
      <div class="drawer-username"><?php echo htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
      <button class="drawer-close" aria-label="ปิดเมนู" data-drawer-close>&times;</button>
    </div>
    <hr class="drawer-line">
    <nav class="drawer-list">
      <button class="drawer-link" data-section="1"><i class="fa-solid fa-user"></i> บัญชีของฉัน</button>
      <button class="drawer-link" data-section="2"><i class="fa-solid fa-cart-shopping"></i> การซื้อของฉัน</button>
      <button class="drawer-link" data-section="5"><i class="fa-solid fa-user-tie"></i> การขายของ</button>
      <a class="drawer-link logout" href="user_setting.php?logout=true">
        <i class="fa-solid fa-arrow-right-from-bracket"></i> ออกจากระบบ
      </a>
    </nav>
  </aside>
</div>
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
  <h3 style="margin-top:7px;">© 2025 Pure Q. All Rights Reserved</h3>
</footer>

<!-- แถบเมนูสำหรับจอเล็ก -->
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

<!-- หน้าแจ้งเตือนพิเศษสำหรับจอ < 300px -->
<nav class="screen-error" aria-hidden="true">
  <div class="text-error">
    <h1>ขออภัย เว็บนี้ไม่รองรับหน้าจอกว้างต่ำกว่า 300px</h1><br>
    <h2>จากผลสำรวจล่าสุดปี 2025</h2><br>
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
    <img src="img/logo-real.png" alt="">
  </div>
  <p class="last-text-error">© 2025 Pure Q. All Rights Reserved</p>
</nav>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const menuItems  = document.querySelectorAll('.menu-item');
            const infoScreen = document.getElementById('info-screen');

            function bindProfileUpload() {
                const btnEdit   = infoScreen.querySelector('.btn-edit-photo');
                const fileInput = infoScreen.querySelector('#fileInput');
                const imgEl     = infoScreen.querySelector('.profile-img');

                if (!btnEdit || !fileInput) return;

                btnEdit.addEventListener('click', () => fileInput.click());

                fileInput.addEventListener('change', () => {
                    const file = fileInput.files[0];
                    if (!file) return;

                    const formData = new FormData();
                    formData.append('profile_img', file);

                    fetch('user_setting.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => {
                        const ct = res.headers.get('content-type') || '';
                        if (ct.includes('application/json')) return res.json();
                        return res.text().then(t => { throw new Error('Response ไม่ใช่ JSON: ' + t); });
                    })
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire('สำเร็จ!', 'อัปโหลดรูปเรียบร้อย', 'success')
                            .then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('ผิดพลาด!', data.message || 'อัปโหลดไม่สำเร็จ', 'error');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        Swal.fire('ผิดพลาด!', 'ไม่สามารถอัปโหลดรูปได้', 'error');
                    });
                });
            }
            function bindSellerApply() {
  const form = document.getElementById('seller-apply-form');
  if (!form) return;

  form.addEventListener('submit', (e) => {
    e.preventDefault();

    const fd = new FormData(form);
    fd.set('seller_apply', '1');
    ['user_id','userid','id','uid'].forEach(k => fd.delete(k)); // กันพลาด

    fetch('user_setting.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
    .then(async res => {
      const raw = await res.text();
      let data;
      try { data = JSON.parse(raw); } catch { throw new Error(raw); }
      return { ok: res.ok, data };
    })
    .then(({ok, data}) => {
      if (!ok || data.status!=='success') {
        Swal.fire('ผิดพลาด!', (data && data.message) ? data.message : 'บันทึกไม่สำเร็จ', 'error');
        return;
      }
      Swal.fire('ส่งคำขอแล้ว!', 'โปรดรอแอดมินตรวจสอบและยืนยัน', 'success')
      .then(() => {
        const info = document.getElementById('info-screen');
        const tpl = document.getElementById('seller-waiting-template');
        info.innerHTML = tpl ? tpl.innerHTML : '<p>รอแอดมินยืนยัน…</p>';
      });
    })
    .catch(err => {
      console.error(err);
      Swal.fire('ผิดพลาด!', 'เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
    });
    // เมื่อสมัครสำเร็จ
window.__SELLER_STATUS__ = 'pending';  // กันการกลับไปสมัครอีก
window.__USER_TYPE__     = (window.__USER_TYPE__ || 'buyer'); // ไม่เปลี่ยน จนกว่าอนุมัติจริง

// จากนั้นเปลี่ยนเนื้อหาเป็นหน้ารอผล (หรือใช้ template เดิมของคุณ)
const info = document.getElementById('info-screen');
fetch('screen_user_setting/Waiting_for_results_seller.php')
  .then(r => r.text())
  .then(html => { info.innerHTML = html; });

  });
}
            fetch('screen_user_setting/profile.php')
            .then(r => r.text())
            .then(html => {
                infoScreen.innerHTML = html;
                bindProfileUpload();
            })
            .catch(err => console.error('โหลด profile.php ล้มเหลว', err));
            menuItems.forEach(item => {
                item.addEventListener('click', function () {
                    const section = this.getAttribute('data-section');
                    let page = '';
                    switch (section) {
                        case '1': page = 'screen_user_setting/profile.php'; break;
                        case '2': page = 'screen_user_setting/orders.php'; break;
                        case '3': page = 'screen_user_setting/notifications.php'; break;
                        case '4': page = 'screen_user_setting/coupons.php'; break;
                        case '5': page = resolveSellerPage(); break;
                        default:  page = 'screen_user_setting/profile.php';
                    }
                    fetch(page)
  .then(r => r.text())
  .then(html => {
    infoScreen.innerHTML = html;

    // ถ้าเป็นหน้า "สมัครผู้ขาย" ค่อย bind
    if (page.includes('Apply_for_seller.php')) {
      if (typeof bindSellerApply === 'function') bindSellerApply();
    }

    // ถ้าคุณยังมีหน้าโปรไฟล์ที่ต้อง bind อัปโหลดรูป ก็เช็คเป็นกรณีไป
    if (page.includes('profile.php')) {
      if (typeof bindProfileUpload === 'function') bindProfileUpload();
    }
  })
  .catch(err => console.error('โหลดหน้า ' + page + ' ล้มเหลว', err));
                });
            });
        });
        function resolveSellerPage() {
  const status = (window.__SELLER_STATUS__ || "").toLowerCase();
  const utype  = (window.__USER_TYPE__ || "").toLowerCase();

  // ถ้าได้สิทธิ์แล้ว หรือ type กลายเป็น seller แล้ว -> เข้าหน้าขายจริง
  if (status === 'approved' || utype === 'seller') {
   return 'screen_user_setting/User_sales_page.php';
 }

  // ถ้าส่งใบสมัครแล้วและกำลังรอผล
  if (status === 'pending') {
    return 'screen_user_setting/Waiting_for_results_seller.php';
  }

  // ยังไม่เคยสมัคร หรือเคยโดนปฏิเสธ -> สมัครใหม่
  return 'screen_user_setting/Apply_for_seller.php';
}
    </script>
    <!-- อ่านได้จากทุกสคริปต์ฝั่งหน้า -->
    <script>
        window.__SELLER_STATUS__ = <?php echo json_encode($seller_status ?: ""); ?>; // "", "pending", "approved", "rejected"
        window.__USER_TYPE__     = <?php echo json_encode($user['type'] ?? "buyer"); ?>; // เผื่อเช็คซ้ำ
    </script>
</body>
</html>