<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/connect.php';
date_default_timezone_set('Asia/Bangkok');

// ✅ ต้องล็อกอินและต้องเป็นผู้ขายเท่านั้น
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
  header('Location: sign_and_login.php'); // ปรับตามระบบล็อกอินของคุณ
  exit;
}
$type = 'normal';
if ($st = $connect->prepare("SELECT type FROM users WHERE user_id=? LIMIT 1")) {
  $st->bind_param('s', $user_id);
  $st->execute();
  $st->bind_result($type);
  $st->fetch();
  $st->close();
}
if (strtolower((string)$type) !== 'seller') {
  http_response_code(403);
  echo '<div style="padding:16px;font-family:system-ui;color:#b91c1c">
          คุณยังไม่ได้รับสิทธิ์ผู้ขาย จึงไม่สามารถเข้าถึงหน้าจัดการขายได้
        </div>';
  exit;
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>จัดการขาย | Seller Console</title>
  <link rel="icon" href="/shop/img/logo-real.png"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.0/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.0/dist/sweetalert2.all.min.js"></script>
  <link rel="stylesheet" href="/shop/Sales_management_page.css?v=<?php echo time(); ?>"/>
  <link rel="stylesheet" href="../shop/screen_Sales_management_page/Products.css?v=<?php echo time(); ?>"/>
</head>
<body>
  <header class="sm-header">
    <div class="sm-brand">
      <img src="/shop/img/logo-real.png" alt="logo" />
      <span>Seller Console</span>
    </div>
    <div class="sm-actions">
      <button class="sm-menu-toggle" aria-label="เปิดเมนู" aria-controls="smDrawer" aria-expanded="false">
        <i class="fa-solid fa-bars"></i>
      </button>
      <a class="sm-go-store" href="/shop/index.php"><i class="fa-solid fa-store"></i> ไปหน้าร้าน</a>
    </div>
  </header>

  <main class="sm-layout">
    <nav class="sm-sidebar sm-main-menu">
      <div class="sm-userchip">
        <i class="fa-solid fa-user-tie"></i>
        <div>
          <div class="name"><?php echo htmlspecialchars($user_id, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="role">ผู้ขาย</div>
        </div>
      </div>
      <hr/>
      <!-- ปุ่มเมนูอ้างถึง partial ใต้ /shop/screen_Sales_management_page/ -->
      <button class="sm-btn active" data-target="screen_user_setting/User_sales_page.php">
        <i class="fa-solid fa-gauge"></i> ภาพรวม
      </button>
      <button class="sm-btn" data-target="screen_Sales_management_page/Orders.php">
        <i class="fa-solid fa-receipt"></i> คำสั่งซื้อ
      </button>
      <button class="sm-btn" data-target="screen_Sales_management_page/Products.php">
        <i class="fa-solid fa-boxes-stacked"></i> สินค้า/สต็อก
      </button>
      <button class="sm-btn" data-target="screen_Sales_management_page/Payouts.php">
        <i class="fa-solid fa-sack-dollar"></i> การเงิน/โอนยอด
      </button>
      <button class="sm-btn" data-target="screen_Sales_management_page/Settings.php">
        <i class="fa-solid fa-gear"></i> การตั้งค่า
      </button>
      <hr/>
      <button class="sm-btn ghost" onclick="location.href='/shop/user_setting.php'">
        <i class="fa-solid fa-arrow-left"></i> กลับสู่โปรไฟล์
      </button>
    </nav>

    <section class="sm-screen-container"><!-- เนื้อหาจะถูกโหลดด้วย JS --></section>
  </main>

  <!-- Drawer (มือถือ/จอแคบ) -->
  <div class="sm-drawer" id="smDrawer" aria-hidden="true">
    <div class="sm-drawer-overlay" data-sm-close></div>
    <aside class="sm-drawer-panel">
      <div class="sm-drawer-head">
        <strong>เมนู</strong>
        <button class="sm-drawer-close" aria-label="ปิด" data-sm-close>&times;</button>
      </div>
      <div class="sm-drawer-body"><!-- JS จะ clone ปุ่มเมนูจาก .sm-main-menu --></div>
    </aside>
  </div>

  <script src="/shop/Sales_management_page.js?v=<?php echo filemtime(__DIR__.'/Sales_management_page.js'); ?>" defer></script>
</body>
</html>