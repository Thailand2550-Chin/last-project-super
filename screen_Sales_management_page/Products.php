<?php
// /shop/screen_Sales_management_page/Products.php
$CATEGORIES = [
  'ความงามและของใช้ส่วนตัว','เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์','บ้าน & ของตกแต่ง','อาหาร & เครื่องดื่ม',
  'กีฬา & กิจกรรมกลางแจ้ง','เด็ก & ของเล่น','หนังสือ & ความบันเทิง','สัตว์เลี้ยง','ยานยนต์ & อุปกรณ์เสริม',
  'ผลิตภัณฑ์เพื่อสุขภาพ','เกม & อุปกรณ์เสริม','สินค้าแม่ & เด็ก','สินค้าประเภทอื่น ๆ',
];
?>
<style>
  /* แถวรายละเอียดที่โผล่ใต้แถวหลัก */
  .sm-row-details td{
    background:#fafafa;
    border-top:1px solid #e5e7eb;
    border-bottom:1px solid #e5e7eb;
    padding:10px 12px;
  }
  .sm-row-details .kv{
    display:grid;
    grid-template-columns: 120px 1fr;
    gap:8px 12px;
    max-width: 860px;
  }
  .sm-row-details .kv b{ color:#374151; }
  .sm-row-details .kv span{ color:#4b5563; word-break:break-word; }

  /* ซ่อนบางคอลัมน์เมื่อจอแคบ ให้คงไว้เฉพาะ 1:ID 2:รูป 3:ชื่อ 9:จัดการ */
  @media (max-width: 680px){
    .sm-table th:nth-child(n+4):not(:last-child),
    .sm-table td:nth-child(n+4):not(:last-child){ display:none; }
  }
</style>

<div class="sm-card">
  <h3 style="margin:0 0 10px">สินค้า/สต็อก</h3>

  <form id="product-add-form" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:12px" enctype="multipart/form-data">
    <input type="text" name="name" placeholder="ชื่อสินค้า *" required />

    <select name="category" required>
      <?php foreach ($CATEGORIES as $c): ?>
        <option value="<?=htmlspecialchars($c,ENT_QUOTES,'UTF-8')?>" <?=$c==='สินค้าประเภทอื่น ๆ'?'selected':''?>>
          <?=htmlspecialchars($c,ENT_QUOTES,'UTF-8')?>
        </option>
      <?php endforeach; ?>
    </select>

    <select name="status" required>
      <option value="active" selected>แสดงขาย</option>
      <option value="inactive">ปิดการขาย</option>
    </select>

    <div></div>

    <textarea name="description" rows="3" placeholder="รายละเอียดสินค้า (เช่น คุณสมบัติ การรับประกัน ฯลฯ)" style="grid-column:span 4"></textarea>

    <div id="variant-builder" style="grid-column:span 4;">
      <div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;flex-wrap:wrap">
        <button type="button" class="sm-btn" id="variant-add-row"><i class="fa-solid fa-plus"></i> เพิ่มแบบสินค้า</button>
      </div>
      <table class="sm-table" id="variant-table">
        <thead>
          <tr>
            <th style="width:42%">ชื่อสินค้า</th>
            <th style="width:22%">ราคา</th>
            <th style="width:18%">พร้อมจำหน่าย</th>
            <th style="width:18%">ลบ</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
      <input type="hidden" name="variants_json" id="variants_json" value="[]">
    </div>

    <div style="grid-column:span 4">
      <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
        <label for="product-images-input" style="display:inline-flex;align-items:center;gap:8px;padding:10px 12px;border:1px dashed var(--bd);border-radius:12px;background:#fff;cursor:pointer;user-select:none;">
          <i class="fa-solid fa-images"></i>
          <span>เลือกรูป (สูงสุด 5 รูป)</span>
        </label>
        <input id="product-images-input" type="file" name="images[]" accept="image/*" multiple style="display:none" />
        <div id="product-images-preview" style="display:flex;gap:10px;flex-wrap:wrap"></div>
      </div>
      <div style="margin-top:6px;color:#6b7280;font-size:12px">รองรับ JPG/PNG/WEBP/GIF ≤ 10MB ต่อรูป · รูปแรกจะเป็นรูปหน้าปก</div>
    </div>
    <button class="sm-btn" type="submit" style="grid-column:span 4">
      <i class="fa-solid fa-plus"></i> เพิ่มสินค้า
    </button>
  </form>
  <div id="prod-msg" class="sm-err" style="display:none"></div>
  <table class="sm-table">
    <thead>
      <tr>
        <th>#</th><th>รูป</th><th>ชื่อ</th><th>ประเภท</th><th>ราคา</th><th>แบบ</th><th>พร้อมจำหน่าย</th><th>อัปเดต</th><th>จัดการ</th>
      </tr>
    </thead>
    <tbody id="products-table" style="width: 100%;heigth:200px;">
      <tr><td colspan="9" style="color:#6b7280">กำลังโหลด...</td></tr>
    </tbody>
  </table>
</div>