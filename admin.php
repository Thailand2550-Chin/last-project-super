<?php
session_name('SHOP_ADMINSESSID');
session_start();
require_once __DIR__ . '/connect.php';
date_default_timezone_set('Asia/Bangkok');

/**
 * สิทธิ์แอดมิน:
 * - ต้องมี $_SESSION['admin_user_name'] มาจากหน้า sign_and_login_admin.php
 * - ยืนยันซ้ำกับตาราง admin_user ว่ายังมีผู้ใช้นี้และ active
 */
if (empty($_SESSION['admin_user_name'])) {
    header('Location: sign_and_login_admin.php');
    exit();
}

$adminUserName = $_SESSION['admin_user_name'];

$stmt = $connect->prepare("SELECT user_name, is_active FROM admin_user WHERE user_name = ? LIMIT 1");
$stmt->bind_param("s", $adminUserName);
$stmt->execute();
$adminRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$adminRow || !(int)$adminRow['is_active']) {
    // session ผิด/หมดอายุ/ผู้ใช้ถูกปิดการใช้งาน
    session_destroy();
    header('Location: sign_and_login_admin.php');
    exit();
}

// ออกจากระบบแอดมิน
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: sign_and_login_admin.php');
    exit();
}

// รูปโปรไฟล์แอดมิน (ตาราง admin_user ไม่มีรูป → ใช้ default)
$avatar = 'img/profile_default.png';

// รูปโปรไฟล์เริ่มต้นของแอดมิน (auto-detect path)
$avatar = (function () {
    $candidates = [
        __DIR__ . '/img/profile-pic-7437435_960_720.png'   => 'img/profile-pic-7437435_960_720.png',
        __DIR__ . '/../img/profile-pic-7437435_960_720.png'=> '../img/profile-pic-7437435_960_720.png',
        __DIR__ . '/shop/img/profile-pic-7437435_960_720.png' => 'shop/img/profile-pic-7437435_960_720.png',
    ];
    foreach ($candidates as $disk => $url) {
        if (file_exists($disk)) return $url;
    }
    // เผื่อกรณีหาไม่เจอจริง ๆ
    return '../img/profile-pic-7437435_960_720.png';
})();

?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="admin.css?v=<?php echo time(); ?>"/>
  <link rel="icon" href="img/logo-real.png"/>
  <title>หน้า Admin</title>
</head>
<body>
  <header class="main-upper">
  <h1>MyAdmin</h1>

  <!-- ✅ ปุ่มไอคอนเมนู (ขวาบน) -->
  <button class="admin-menu-toggle" aria-label="เปิดเมนู" aria-controls="adminDrawer" aria-expanded="false">
    <i class="fa-solid fa-bars"></i>
  </button>
  </header>

  <!-- ปุ่มเมนู (จอ ≤ 1400px จะแสดง) -->
  <button class="admin-menu-toggle" aria-label="เปิดเมนู" aria-controls="admin-drawer" aria-expanded="false">
    <i class="fa-solid fa-bars"></i>
  </button>
  </header>

  <nav class="container">
    <div class="main-meun">
      <img src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>" alt="Admin" />
      <h1><?php echo htmlspecialchars($adminUserName, ENT_QUOTES, 'UTF-8'); ?></h1>
      <hr/>

      <!-- เมนูชี้ไป partial ใต้ screen_admin/ -->
      <button class="but-meun active" data-target="screen_admin/Dashboard.php">
        <i class="fa-solid fa-house"></i> หน้าแรก
      </button><br/>
      <button class="but-meun" data-target="screen_admin/users_general.php">
        <i class="fa-solid fa-user"></i> ข้อมูลผู้ใช้ทั่วไป
      </button><br/>
      <button class="but-meun" data-target="screen_admin/users_sellers.php">
        <i class="fa-solid fa-user-tie"></i> ข้อมูลผู้ใช้ที่ขายของ
      </button><br/>
      <button class="but-meun" data-target="screen_admin/sales_overview.php">
        <i class="fa-solid fa-chart-simple"></i> ยอดขายผู้ใช้
      </button><br/>
      <button class="but-meun" data-target="screen_admin/seller_applications.php">
        <i class="fa-solid fa-pen-fancy"></i> การสมัครขายของ
      </button><br/>
      <button class="but-meun" data-target="screen_admin/shops.php">
        <i class="fa-solid fa-shop"></i> ร้านค้า
      </button><br/>
      <button class="but-meun" data-target="screen_admin/issues.php">
        <i class="fa-solid fa-circle-exclamation"></i> รายงานปัญหา
      </button><br/>
      <button class="but-meun" data-target="screen_admin/ads.php">
        <i class="fa-solid fa-earth-americas"></i> การลงโฆษณา
      </button><br/>
      <button class="but-meun" data-target="screen_admin/settings.php">
        <i class="fa-solid fa-gear"></i> การตั้งค่า
      </button><br/>

      <button class="but-signout" onclick="location.href='admin.php?logout=1'">
        <i class="fa-solid fa-right-to-bracket"></i> ลงชื่อออก
      </button><br/>
    </div>

    <div class="screen-container"></div>
  </nav>
  <div class="admin-drawer" id="adminDrawer" aria-hidden="true">
  <div class="admin-drawer-overlay" data-admin-close></div>
  <aside class="admin-drawer-panel">
    <div class="admin-drawer-head">
      <strong>เมนู</strong>
      <button class="admin-drawer-close" aria-label="ปิด" data-admin-close>&times;</button>
    </div>
    <div class="admin-drawer-body">
      <!-- JS จะ clone ปุ่มเมนูจาก .main-meun มาใส่ตรงนี้ -->
    </div>
  </aside>
  </div>
  <script src="/shop/admin.js?v=<?php echo filemtime(__DIR__.'/admin.js'); ?>" defer></script>
</body>
</html>