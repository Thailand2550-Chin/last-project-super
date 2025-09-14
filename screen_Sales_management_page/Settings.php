<?php
// /shop/screen_Sales_management_page/Settings.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../connect.php'; 
date_default_timezone_set('Asia/Bangkok');

// ตรวจสอบสิทธิ์ผู้ใช้เหมือนเดิม
$user_id = (int)($_SESSION['user_id'] ?? 0);
if (!$user_id) {
    exit('กรุณาเข้าสู่ระบบก่อน');
}
$type = '';
if ($stmt_type = $connect->prepare("SELECT type FROM users WHERE user_id=? LIMIT 1")) {
    $stmt_type->bind_param("i", $user_id);
    $stmt_type->execute();
    $stmt_type->bind_result($type);
    $stmt_type->fetch();
    $stmt_type->close();
}
if (strtolower($type) !== 'seller') {
    exit('คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
}

?>
<div class="sm-card">
  <h3 style="margin:0 0 10px">การตั้งค่า</h3>
  <p style="color:#6b7280">ตั้งค่าหน้าร้าน ข้อมูลบัญชีธนาคาร ช่องทางแจ้งเตือน ฯลฯ</p>

  <hr style="margin: 20px 0;">

  <h4>ปรับแต่งธีม (สำหรับผู้ดูแล)</h4>
  <p style="color:#6b7280; font-size:14px;">คุณสามารถปรับสีหลักของระบบได้ที่นี่</p>
  
  <div class="settings-theme-panel">
      <div class="setting-item">
          <label for="brandColor" style="display:block; margin-bottom:5px;">สีหลักของแบรนด์ (`--brand`)</label>
          <input type="color" id="brandColor" value="#fa2c99" style="width:100px; height:40px; border:none; padding:0; cursor:pointer;">
          <span id="brandColorValue" style="margin-left:10px; font-weight:bold;">#fa2c99</span>
      </div>
      <div class="setting-item" style="margin-top:15px;">
          <button id="applyTheme" class="action-button btn-approve" style="padding:10px 15px;">ปรับใช้ธีม</button>
          <button id="resetTheme" class="action-button" style="padding:10px 15px; background-color:#6b7280; margin-left:10px;">รีเซ็ตเป็นค่าเริ่มต้น</button>
      </div>
  </div>
</div>

<style>
    /* CSS เฉพาะสำหรับหน้านี้ */
    .settings-theme-panel {
        background-color: #f9f9f9;
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 15px;
        margin-top: 20px;
    }
    .setting-item {
        margin-bottom: 10px;
    }
    .action-button { /* ดึงมาจาก CSS หลัก */
        padding: 8px 12px; border: none; border-radius: 5px; color: white;
        cursor: pointer; font-size: 0.9em;
    }
    .btn-approve { background-color: #007bff; } /* ใช้สีฟ้าชั่วคราว */
</style>