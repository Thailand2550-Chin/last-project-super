<?php
session_start();
require_once __DIR__ . '/../connect.php';
date_default_timezone_set('Asia/Bangkok');

if (!isset($_SESSION['user_id'])) {
    // ส่งเป็น HTML สั้น ๆ กลับไปให้ AJAX แปะได้
    echo '<p>กรุณาเข้าสู่ระบบก่อน</p>';
    exit();
}

$user_id = $_SESSION['user_id'];

// ดึงข้อมูลผู้ใช้
$sql = "SELECT * FROM users WHERE user_id = ? LIMIT 1";
$stmt = $connect->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$row = $result->fetch_assoc()) {
    echo '<p>ไม่พบข้อมูลผู้ใช้</p>';
    exit();
}

$user = $row;
$stmt->close();
// *** อย่าเพิ่งปิด $connect ตรงนี้ก็ได้ แต่ถ้าจะปิดก็ไม่กระทบ เพราะหน้านี้เป็น partial
// $connect->close();

// เลือกรูปโปรไฟล์ (เช็คจากพาธไฟล์จริงด้วย __DIR__)
$profile_img_url = 'img/profile_default.png'; // ค่า default เป็นพาธสำหรับเบราว์เซอร์ (อิงจาก user_setting.php)
if (!empty($user['gender'])) {
    if ($user['gender'] === 'ชาย')  $profile_img_url = 'img/profile_man.jpg';
    elseif ($user['gender'] === 'หญิง') $profile_img_url = 'img/profile_girl.jpg';
}

if (!empty($user['profile_img'])) {
    $file_on_disk = __DIR__ . '/../img-profile/' . $user['profile_img']; // พาธไฟล์จริง (ฝั่งเซิร์ฟเวอร์)
    if (file_exists($file_on_disk)) {
        $profile_img_url = 'img-profile/' . $user['profile_img']; // พาธเว็บ (ฝั่งเบราว์เซอร์)
    }
}

// ป้องกัน XSS
function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<h4 class="info-title">ข้อมูลของฉัน</h4>
<p class="info-subtitle">จัดการข้อมูลส่วนตัวคุณเพื่อความปลอดภัยของบัญชีผู้ใช้นี้</p>
<hr class="info-divider">
<section class="Information-screen-in" aria-label="ข้อมูลผู้ใช้">
    <div class="Information">
        <p>ชื่อผู้ใช้ : <span class="text-ข้อมูล"><?= h($user['username']); ?></span></p>
        <p>ชื่อ-นามสกุล : <span class="text-ข้อมูล"><?= h(($user['firstname'] ?? '').' '.($user['lastname'] ?? '')); ?></span></p>
        <p>อีเมล : <span class="text-ข้อมูล"><?= h($user['email']); ?></span></p>
        <p>หมายเลขโทรศัพท์ : <span class="text-ข้อมูล"><?= h($user['phone']); ?></span></p>
        <p>เพศ : <span class="text-ข้อมูล"><?= h($user['gender']); ?></span></p>
        <p>ปี/เดือน/วัน เกิด : <span class="text-ข้อมูล"><?= h($user['birthdate']); ?></span></p>
        <p>รหัสผู้ใช้งาน : <span class="text-ข้อมูล"><?= h($user['user_id']); ?></span></p>
    </div>
    <div class="img">
        <img src="<?= h($profile_img_url); ?>" class="profile-img" alt="Profile">
        <button type="button" class="btn-edit-photo">แก้ไขรูปโปรไฟล์</button>
        <input type="file" id="fileInput" accept="image/*" style="display:none">
    </div>
</section>
