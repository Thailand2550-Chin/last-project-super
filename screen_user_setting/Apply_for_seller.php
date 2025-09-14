<?php
session_start();
require_once __DIR__ . '/../connect.php';
date_default_timezone_set('Asia/Bangkok');

if (empty($_SESSION['user_id'])) { echo '<p>กรุณาเข้าสู่ระบบก่อน</p>'; exit; }

$user_id = $_SESSION['user_id'];

$sql = "SELECT user_id, firstname, lastname, email, phone FROM users WHERE user_id = ? LIMIT 1";
$stmt = $connect->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();

function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<h4 class="info-title">สมัครเป็นผู้ขาย</h4>
<p class="info-subtitle">กรอกข้อมูลให้ครบ จากนั้นรอแอดมินยืนยัน เมื่ออนุมัติคุณจะขายสินค้าได้ทันที</p>
<hr class="info-divider">

<form id="seller-apply-form" method="post" action="">
  <input type="hidden" name="seller_apply" value="1">

  <div class="card" style="padding:14px;border:1px solid #eee;border-radius:10px;margin-bottom:14px;">
    <h4 style="margin:0 0 10px;color:#fa2c99;">ข้อมูลส่วนตัว</h4>

    <label>ประเภทบัญชี</label>
    <select name="account_type" required>
      <option value="">-- กรุณาเลือก --</option>
      <option value="ส่วนบุคคล">ส่วนบุคคล</option>
      <option value="องค์กร">องค์กร</option>
    </select>

    <label>รหัสผู้ใช้งาน</label>
    <input type="text" value="<?= h($user['user_id'] ?? $user_id) ?>" readonly>

    <label>ชื่อจริง</label>
    <input type="text" name="first_name" required value="<?= h($user['firstname'] ?? '') ?>">

    <label>นามสกุล</label>
    <input type="text" name="last_name" required value="<?= h($user['lastname'] ?? '') ?>">

    <label>อีเมล</label>
    <input type="email" name="email" required value="<?= h($user['email'] ?? '') ?>">

    <label>เบอร์โทร</label>
    <input type="tel" name="phone" required inputmode="numeric" pattern="\d{9,15}"
           title="กรอกเฉพาะตัวเลข 9–15 หลัก" value="<?= h($user['phone'] ?? '') ?>">

    <label>คุณรู้จักระบบการขายของ Pure Q ได้อย่างไร</label>
    <select name="referral_source" required>
      <option value="">-- กรุณาเลือก --</option>
      <option value="recommend">คนรู้จักแนะนำ</option>
      <option value="social">โซเชียลมีเดีย</option>
      <option value="other">อื่นๆ</option>
    </select>
  </div>

  <div class="card" style="padding:14px;border:1px solid #eee;border-radius:10px;margin-bottom:14px;">
    <h4 style="margin:0 0 10px;color:#fa2c99;">หมวดสินค้าที่สนใจขาย (เลือกได้หลายข้อ)</h4>
    <?php
      $cats = [
        'ความงามและของใช้ส่วนตัว',
        'เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์',
        'บ้าน & ของตกแต่ง',
        'อาหาร & เครื่องดื่ม',
        'กีฬา & กิจกรรมกลางแจ้ง',
        'เด็ก & ของเล่น',
        'หนังสือ & ความบันเทิง',
        'สัตว์เลี้ยง',
        'ยานยนต์ & อุปกรณ์เสริม',
        'ผลิตภัณฑ์เพื่อสุขภาพ',
        'เกม & อุปกรณ์เสริม',
        'สินค้าแม่ & เด็ก',
        'สินค้าประเภทอื่น ๆ',
      ];
    ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;">
      <?php foreach($cats as $c): ?>
        <label style="display:flex;gap:8px;align-items:center;border:1px dashed #ddd;padding:8px;border-radius:8px;">
          <input type="checkbox" name="categories[]" value="<?= h($c) ?>">
          <span><?= h($c) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card" style="padding:14px;border:1px solid #eee;border-radius:10px;margin-bottom:14px;">
    <h4 style="margin:0 0 10px;color:#fa2c99;">ข้อมูลบัญชีธนาคาร (รับเงิน)</h4>
    <label>ธนาคาร</label>
    <input type="text" name="bank_name" placeholder="เช่น กสิกรไทย / ไทยพาณิชย์ / กรุงไทย ..." required>

    <label>ประเภทบัญชี</label>
    <select name="bank_account_type" required>
      <option value="">-- กรุณาเลือก --</option>
      <option value="ออมทรัพย์">ออมทรัพย์</option>
      <option value="กระแสรายวัน">กระแสรายวัน</option>
    </select>

    <label>ชื่อบัญชี</label>
    <input type="text" name="bank_account_name" placeholder="ชื่อตามสมุดบัญชี" required>

    <label>เลขที่บัญชี</label>
    <input type="text" name="bank_account_number" inputmode="numeric" pattern="\d{6,20}"
           title="กรอกเลขบัญชี 6–20 หลัก" required>

    <label>สาขา (ถ้ามี)</label>
    <input type="text" name="bank_branch" placeholder="ชื่อสาขา (ถ้ามี)">
  </div>

  <div class="card" style="padding:14px;border:1px solid #eee;border-radius:10px;margin-bottom:14px;">
    <h4 style="margin:0 0 10px;color:#fa2c99;">ยืนยันตัวตน</h4>
    <label>เลขบัตรประชาชน (13 หลัก)</label>
    <input type="text" name="national_id" inputmode="numeric" pattern="\d{13}" maxlength="13"
           title="กรอกเลขบัตร 13 หลัก" required>

    <div style="margin:8px 0;">
      <input type="checkbox" id="agree1" name="agreement_1" value="1" required>
      <label for="agree1">ข้าพเจ้าขอประกาศว่าข้อมูลที่ให้ไว้เป็นความจริงและถูกต้องทุกประการ</label>
    </div>
    <div style="margin:8px 0;">
      <input type="checkbox" id="agree2" name="agreement_2" value="1" required>
      <label for="agree2">ข้าพเจ้าเห็นด้วยกับ <a href="privacy_policy.html" target="_blank" rel="noopener">ข้อตกลงและนโยบายความเป็นส่วนตัวของ Pure Q</a></label>
    </div>
  </div>

  <button type="submit">ส่งข้อมูลสมัครผู้ขาย</button>
</form>

<!-- เทมเพลตรอสถานะ -->
<template id="seller-waiting-template">
  <h4 class="info-title">สมัครเป็นผู้ขาย</h4>
  <p class="info-subtitle">คำขอถูกส่งแล้ว</p>
  <hr class="info-divider">
  <div style="padding:12px;border:1px solid #e6e6e6;border-radius:10px;background:#fff;">
    <p>สถานะ: <b style="color:#b46b00;">รอแอดมินยืนยัน</b></p>
    <p style="margin:6px 0 0;">เมื่อแอดมินอนุมัติ คุณจะได้รับสิทธิ์ผู้ขายทันที</p>
  </div>
</template>