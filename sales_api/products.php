<?php
// /shop/sales_api/products.php
// เวอร์ชันแก้: เปลี่ยนทุกจุดที่เคยอ้าง products.user_id / product_images.user_id → seller_user_id
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../connect.php';
date_default_timezone_set('Asia/Bangkok');

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

function json_out($ok, $data = null, $msg = '') {
  $res = ['ok' => (bool)$ok];
  if ($msg !== '') $res['message'] = $msg;
  if ($data !== null) $res['data'] = $data;
  echo json_encode($res, JSON_UNESCAPED_UNICODE);
  exit;
}

$user_id = $_SESSION['user_id'] ?? null;          // = seller_user_id ของคนขายที่ล็อกอิน
if (!$user_id) json_out(false, null, 'unauthorized');

$type = 'normal';
if ($st = $connect->prepare("SELECT type FROM users WHERE user_id=? LIMIT 1")) {
  $st->bind_param('s', $user_id);
  $st->execute();
  $st->bind_result($type);
  $st->fetch();
  $st->close();
}
if (strtolower((string)$type) !== 'seller') json_out(false, null, 'forbidden');

/** หมวดหมู่อนุญาต (ใช้ตอน create/update ถ้าตรวจ) */
$ALLOWED_CATEGORIES = [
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

/** โค้ดหมวด (ใช้ตอน generate SKU) */
$CATEGORY_CODE = [
  'ความงามและของใช้ส่วนตัว' => 'BEAU',
  'เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์' => 'ELEC',
  'บ้าน & ของตกแต่ง' => 'HOME',
  'อาหาร & เครื่องดื่ม' => 'FOOD',
  'กีฬา & กิจกรรมกลางแจ้ง' => 'SPORT',
  'เด็ก & ของเล่น' => 'KIDS',
  'หนังสือ & ความบันเทิง' => 'BOOK',
  'สัตว์เลี้ยง' => 'PET',
  'ยานยนต์ & อุปกรณ์เสริม' => 'AUTO',
  'ผลิตภัณฑ์เพื่อสุขภาพ' => 'HEALTH',
  'เกม & อุปกรณ์เสริม' => 'GAME',
  'สินค้าแม่ & เด็ก' => 'MOMKID',
  'สินค้าประเภทอื่น ๆ' => 'OTH',
];

function generate_sku(string $categoryCode): string {
  $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));  // 6 hex
  return $categoryCode . '-' . date('ymd') . '-' . $rand;
}

/** บันทึกรูปหลายรูป (≤5) ไปที่ /shop/img_products/{seller_user_id}/{product_id}/ */
function save_uploaded_images(array $files, string $seller_user_id, int $product_id): array {
  $items = [];
  $count = isset($files['name']) ? count((array)$files['name']) : 0;
  for ($i=0; $i<$count; $i++){
    $items[] = [
      'name' => $files['name'][$i] ?? null,
      'type' => $files['type'][$i] ?? null,
      'tmp_name' => $files['tmp_name'][$i] ?? null,
      'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
      'size' => $files['size'][$i] ?? 0,
    ];
  }
  if (!$items) return [];

  $saved = [];
  $max = 5; $n = 0;

  $root = realpath(__DIR__ . '/..'); // /shop
  if ($root === false) $root = __DIR__ . '/..';
  $dir  = $root . '/img_products/' . $seller_user_id . '/' . $product_id;
  if (!is_dir($dir)) {
    if (!mkdir($dir, 0775, true) && !is_dir($dir)) throw new RuntimeException('สร้างโฟลเดอร์รูปไม่สำเร็จ');
  }

  foreach ($items as $f) {
    if ($n >= $max) break;
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
    if ($f['error'] !== UPLOAD_ERR_OK) continue;
    if (($f['size'] ?? 0) > 5*1024*1024) continue;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $f['tmp_name']) : null;
    if ($finfo) finfo_close($finfo);
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    if (!$mime || !isset($allowed[$mime])) continue;
    $ext = $allowed[$mime];

    $basename = bin2hex(random_bytes(8));
    $filename = $basename . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (!move_uploaded_file($f['tmp_name'], $dest)) continue;

    $url = '/shop/img_products/' . rawurlencode($seller_user_id) . '/' . $product_id . '/' . $filename;
    $saved[] = $url;
    $n++;
  }
  return $saved;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

/** LIST: ดึงสินค้าของผู้ขาย (ซ่อนที่ลบแล้ว) */
if ($method === 'GET' && ($action === 'list' || $action === '')) {
  $sql = "SELECT
            p.product_id, p.name, p.description, p.category, p.sku, p.price, p.in_stock,
            p.status, p.main_image_url, p.updated_at,
            LEFT(p.description, 140) AS description_snippet,
            (SELECT COUNT(*) FROM product_variants v WHERE v.product_id=p.product_id) AS variant_count
          FROM products p
          WHERE p.seller_user_id = ? AND p.deleted_at IS NULL
          ORDER BY p.updated_at DESC, p.product_id DESC
          LIMIT 200";
  $st = $connect->prepare($sql);
  $st->bind_param('s', $user_id);
  $st->execute();
  $rs = $st->get_result();
  $rows = [];
  while ($row = $rs->fetch_assoc()) $rows[] = $row;
  $st->close();
  json_out(true, ['items' => $rows]);
}

/** ONE: ดึงสินค้าเดี่ยวเพื่อแก้ไข */
if ($method === 'GET' && $action === 'one') {
  $pid = (int)($_GET['product_id'] ?? 0);
  if ($pid <= 0) json_out(false, null, 'bad_id');

  $st = $connect->prepare("SELECT product_id, name, description, category, price, status, in_stock
                           FROM products
                           WHERE seller_user_id=? AND product_id=? AND deleted_at IS NULL
                           LIMIT 1");
  if (!$st) json_out(false, null, 'sql_prepare_fail: '.$connect->error);
  $st->bind_param('si', $user_id, $pid);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $st->close();
  if (!$row) json_out(false, null, 'not_found');
  json_out(true, ['item' => $row]);
}

/** UPDATE: อัปเดตฟิลด์ที่ส่งมา */
if ($method === 'POST' && $action === 'update') {
  $pid = (int)($_POST['product_id'] ?? 0);
  if ($pid <= 0) json_out(false, null, 'bad_id');

  $name        = isset($_POST['name'])        ? trim((string)$_POST['name']) : null;
  $description = isset($_POST['description']) ? trim((string)$_POST['description']) : null;
  $category    = isset($_POST['category'])    ? trim((string)$_POST['category']) : null;
  $status      = isset($_POST['status'])      ? trim((string)$_POST['status']) : null;
  $in_stock    = isset($_POST['in_stock'])    ? (($_POST['in_stock']=='1'||$_POST['in_stock']==='true')?1:0) : null;
  $priceStr    = array_key_exists('price', $_POST) ? $_POST['price'] : null;

  $set = []; $types = ''; $vals = [];

  if ($name !== null) {
    if ($name === '') json_out(false, null, 'กรอกชื่อสินค้า');
    $set[] = 'name=?'; $types.='s'; $vals[]=$name;
  }
  if ($description !== null) {
    if (mb_strlen($description) > 10000) $description = mb_substr($description,0,10000);
    $set[] = 'description=?'; $types.='s'; $vals[]=$description;
  }
  if ($category !== null) {
    if (!in_array($category, $ALLOWED_CATEGORIES, true)) $category = 'สินค้าประเภทอื่น ๆ';
    $set[] = 'category=?'; $types.='s'; $vals[]=$category;
  }
  if ($status !== null) {
    if (!in_array($status, ['active','inactive'], true)) $status='active';
    $set[] = 'status=?'; $types.='s'; $vals[]=$status;
  }
  if ($in_stock !== null) {
    $set[] = 'in_stock=?'; $types.='i'; $vals[]=$in_stock;
  }
  if ($priceStr !== null) {
    if ($priceStr === '' || !is_numeric($priceStr) || (float)$priceStr < 0) json_out(false, null, 'ราคาไม่ถูกต้อง');
    $set[] = 'price=?'; $types.='d'; $vals[]=(float)$priceStr;
  }

  if (!$set) json_out(false, null, 'no_fields');

  $sql = "UPDATE products SET ".implode(', ',$set).", updated_at=NOW()
          WHERE product_id=? AND seller_user_id=? AND deleted_at IS NULL";
  $types .= 'is';
  $vals[] = $pid; $vals[] = $user_id;

  $st = $connect->prepare($sql);
  if (!$st) json_out(false, null, 'sql_prepare_fail: '.$connect->error);
  $st->bind_param($types, ...$vals);
  if (!$st->execute()) { $e=$connect->errno; $st->close(); json_out(false, null, 'update_fail('.$e.')'); }
  $st->close();

  // ส่งรายการล่าสุดกลับ
  $st = $connect->prepare("SELECT product_id, name, description, category, sku, price, status, in_stock, main_image_url, updated_at
                           FROM products WHERE seller_user_id=? AND product_id=? LIMIT 1");
  $st->bind_param('si', $user_id, $pid);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $st->close();
  json_out(true, ['item' => $row], 'อัปเดตเรียบร้อย');
}

/** helper: ลบโฟลเดอร์และไฟล์ทั้งหมดแบบ recursive */
function _rrmdir(string $dir): void {
  if (!is_dir($dir)) return;
  $items = scandir($dir);
  if ($items === false) return;
  foreach ($items as $it) {
    if ($it === '.' || $it === '..') continue;
    $path = $dir . DIRECTORY_SEPARATOR . $it;
    if (is_dir($path)) _rrmdir($path);
    else @unlink($path);
  }
  @rmdir($dir);
}

/** DELETE: ลบจริง (DB + ไฟล์รูป) */
if ($method === 'POST' && $action === 'delete') {
  $pid = (int)($_POST['product_id'] ?? 0);
  if ($pid <= 0) json_out(false, null, 'bad_id');

  // เตรียม path โฟลเดอร์รูป
  $root = realpath(__DIR__ . '/..'); // /shop
  if ($root === false) $root = __DIR__ . '/..';
  $imgDir = $root . '/img_products/' . $user_id . '/' . $pid;

  $connect->begin_transaction();
  try {
    // 1) ลบแถว products (FK CASCADE จะลบ variants/images ให้อัตโนมัติ ถ้าตั้ง FK)
    $st = $connect->prepare("DELETE FROM products WHERE product_id=? AND seller_user_id=?");
    if (!$st) throw new RuntimeException('sql_prepare_fail: '.$connect->error);
    $st->bind_param('is', $pid, $user_id);
    if (!$st->execute()) { $e=$connect->errno; $st->close(); throw new RuntimeException('delete_fail('.$e.')'); }
    $st->close();

    // 2) ลบไฟล์/โฟลเดอร์รูป
    _rrmdir($imgDir);

    $connect->commit();
    json_out(true, null, 'ลบสินค้าและรูปเรียบร้อย');
  } catch (Throwable $e) {
    $connect->rollback();
    json_out(false, null, 'delete_fail: '.$e->getMessage());
  }
}

/** VARIANTS: ดึงตัวเลือกของสินค้า
 * หมายเหตุ: ตาราง product_variants ยังใช้คอลัมน์ user_id (ไม่ได้เปลี่ยนเป็น seller_user_id)
 */
if ($method === 'GET' && $action === 'variants') {
  $pid = (int)($_GET['product_id'] ?? 0);
  if ($pid <= 0) json_out(false, null, 'bad_id');

  $st = $connect->prepare("SELECT variant_id, attributes_json, price, in_stock, status
                           FROM product_variants
                           WHERE product_id=? AND user_id=?
                           ORDER BY variant_id ASC");
  if (!$st) json_out(false, null, 'sql_prepare_fail: '.$connect->error);
  $st->bind_param('is', $pid, $user_id);
  $st->execute();
  $rs = $st->get_result();
  $rows = [];
  while ($row = $rs->fetch_assoc()) $rows[] = $row;
  $st->close();

  json_out(true, ['items' => $rows]);
}

/** VARIANTS_UPDATE: อัปเดตชุดตัวเลือกของสินค้า (เพิ่ม/แก้/ลบ) */
if ($method === 'POST' && $action === 'variants_update') {
  $pid = (int)($_POST['product_id'] ?? 0);
  $raw = $_POST['variants_json'] ?? '[]';

  if ($pid <= 0) json_out(false, null, 'bad_id');
  $arr = json_decode($raw, true);
  if (!is_array($arr)) json_out(false, null, 'bad_json');

  $catCode = 'OTH';
  // ดึงหมวดจาก products (ตรวจสิทธิ์ด้วย seller_user_id)
  if ($st = $connect->prepare("SELECT category FROM products WHERE product_id=? AND seller_user_id=? LIMIT 1")) {
    $st->bind_param('is', $pid, $user_id);
    $st->execute();
    $catRow = $st->get_result()->fetch_assoc();
    $st->close();
    if ($catRow) {
      $map = [
        'ความงามและของใช้ส่วนตัว'=>'BEAU','เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์'=>'ELEC','บ้าน & ของตกแต่ง'=>'HOME',
        'อาหาร & เครื่องดื่ม'=>'FOOD','กีฬา & กิจกรรมกลางแจ้ง'=>'SPORT','เด็ก & ของเล่น'=>'KIDS',
        'หนังสือ & ความบันเทิง'=>'BOOK','สัตว์เลี้ยง'=>'PET','ยานยนต์ & อุปกรณ์เสริม'=>'AUTO',
        'ผลิตภัณฑ์เพื่อสุขภาพ'=>'HEALTH','เกม & อุปกรณ์เสริม'=>'GAME','สินค้าแม่ & เด็ก'=>'MOMKID','สินค้าประเภทอื่น ๆ'=>'OTH',
      ];
      $catCode = $map[$catRow['category']] ?? 'OTH';
    }
  }

  $connect->begin_transaction();
  try {
    // เตรียม statement
    $stIns = $connect->prepare("INSERT INTO product_variants
        (product_id, user_id, sku, attributes_json, price, in_stock, status, created_at, updated_at)
        VALUES (?,?,?,?,?,?,'active', NOW(), NOW())");
    $stUpd = $connect->prepare("UPDATE product_variants
        SET attributes_json=?, price=?, in_stock=?, updated_at=NOW()
        WHERE variant_id=? AND product_id=? AND user_id=?");
    $stDel = $connect->prepare("DELETE FROM product_variants
        WHERE variant_id=? AND product_id=? AND user_id=?");

    if (!$stIns || !$stUpd || !$stDel) throw new RuntimeException('sql_prepare_fail');

    foreach ($arr as $v) {
      $vid   = isset($v['variant_id']) ? (int)$v['variant_id'] : 0;
      $attrs = isset($v['attrs']) && is_array($v['attrs']) ? $v['attrs'] : [];
      $price = isset($v['price']) && is_numeric($v['price']) ? (float)$v['price'] : null;
      $inSt  = !empty($v['in_stock']) ? 1 : 0;
      $toDel = !empty($v['_delete']);

      if ($vid > 0 && $toDel) {
        // ลบ
        $stDel->bind_param('iis', $vid, $pid, $user_id);
        if (!$stDel->execute()) throw new RuntimeException('variant_delete_fail('.$connect->errno.')');
        continue;
      }

      // ต้องมี attrs และ price >= 0
      if (!$attrs || $price===null || $price < 0) continue;

      $attrsJson = json_encode($attrs, JSON_UNESCAPED_UNICODE);

      if ($vid > 0) {
        // แก้ไข
        $stUpd->bind_param('sdiiis', $attrsJson, $price, $inSt, $vid, $pid, $user_id);
        if (!$stUpd->execute()) throw new RuntimeException('variant_update_fail('.$connect->errno.')');
      } else {
        // เพิ่มใหม่
        $try=0; $sku='';
        do {
          $sku = generate_sku($catCode);
          $stIns->bind_param('isssdi', $pid, $user_id, $sku, $attrsJson, $price, $inSt);
          if ($stIns->execute()) break;
          if ($connect->errno !== 1062) throw new RuntimeException('variant_insert_fail('.$connect->errno.')');
          $try++;
        } while ($try < 5);
        if ($try >= 5) throw new RuntimeException('variant_sku_collision');
      }
    }

    // สรุป product.price และ product.in_stock ใหม่ จาก variants (ตารางนี้ยังใช้ user_id)
    $st = $connect->prepare("SELECT MIN(price) AS min_price,
                                    SUM(CASE WHEN in_stock=1 AND status='active' THEN 1 ELSE 0 END) AS has_any
                             FROM product_variants
                             WHERE product_id=? AND user_id=?");
    $st->bind_param('is', $pid, $user_id);
    $st->execute();
    $agg = $st->get_result()->fetch_assoc();
    $st->close();

    $minPrice = (float)($agg['min_price'] ?? 0);
    $hasAny   = ((int)($agg['has_any'] ?? 0) > 0) ? 1 : 0;

    // อัปเดตกลับไปที่ products โดยใช้ seller_user_id
    $st = $connect->prepare("UPDATE products SET price=?, in_stock=?, updated_at=NOW()
                             WHERE product_id=? AND seller_user_id=?");
    $st->bind_param('diis', $minPrice, $hasAny, $pid, $user_id);
    $st->execute(); $st->close();

    $connect->commit();

    // ส่งรายการตัวเลือกปัจจุบันกลับ
    $st = $connect->prepare("SELECT variant_id, attributes_json, price, in_stock, status
                             FROM product_variants
                             WHERE product_id=? AND user_id=?
                             ORDER BY variant_id ASC");
    $st->bind_param('is', $pid, $user_id);
    $st->execute();
    $rs = $st->get_result();
    $rows = [];
    while ($row = $rs->fetch_assoc()) $rows[] = $row;
    $st->close();

    json_out(true, ['items'=>$rows, 'product'=>['price'=>$minPrice, 'in_stock'=>$hasAny]], 'อัปเดตแบบสินค้าเรียบร้อย');
  } catch (Throwable $e) {
    $connect->rollback();
    json_out(false, null, 'variants_update_fail: '.$e->getMessage());
  }
}

/** CREATE: เพิ่มสินค้าใหม่ (รองรับแบบสินค้า + อัปโหลดรูป ≤5)
 * หมายเหตุ: products → seller_user_id, product_images → seller_user_id
 */
if ($method === 'POST' && $action === 'create') {
  // --- รับค่า ---
  $name        = trim($_POST['name'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $category    = trim($_POST['category'] ?? 'สินค้าประเภทอื่น ๆ');
  $status      = $_POST['status'] ?? 'active';
  $variantsRaw = $_POST['variants_json'] ?? '[]';

  if ($name === '') json_out(false, null, 'กรอกชื่อสินค้า');
  if (!in_array($status, ['active','inactive'], true)) $status = 'active';
  if (!in_array($category, $ALLOWED_CATEGORIES, true)) $category = 'สินค้าประเภทอื่น ๆ';
  if (mb_strlen($description) > 10000) $description = mb_substr($description, 0, 10000);

  // ต้องมี “แบบสินค้า” อย่างน้อย 1 แถว
  $variants = json_decode($variantsRaw, true);
  if (!is_array($variants) || count($variants) < 1) {
    json_out(false, null, 'เพิ่ม “แบบสินค้า” อย่างน้อย 1 แถว');
  }

  // เคลียร์/ตรวจค่า variants
  $clean = [];
  $minPrice = null;
  $anyInStock = 0;
  foreach ($variants as $v) {
    $attrs = [];
    if (isset($v['attrs']) && is_array($v['attrs'])) $attrs = $v['attrs'];
    if (!$attrs && isset($v['attributes_json'])) {
      $tmp = is_array($v['attributes_json']) ? $v['attributes_json'] : json_decode((string)$v['attributes_json'], true);
      if (is_array($tmp)) $attrs = $tmp;
    }
    $price = isset($v['price']) && is_numeric($v['price']) ? (float)$v['price'] : null;
    $in_st = (!empty($v['in_stock']) && (string)$v['in_stock'] === '1') ? 1 : 0;

    if (!$attrs || $price === null || $price < 0) continue;

    if (!isset($attrs['ตัวเลือก'])) {
      $vals = array_values($attrs);
      if (isset($vals[0])) $attrs = ['ตัวเลือก' => $vals[0]];
    }

    $clean[] = ['attrs'=>$attrs, 'price'=>$price, 'in_stock'=>$in_st];
    $minPrice = ($minPrice===null)?$price:min($minPrice,$price);
    if ($in_st) $anyInStock = 1;
  }
  if (!count($clean)) json_out(false, null, 'ตัวเลือกไม่ถูกต้อง');

  // สรุปฟิลด์ของ product
  $basePrice  = (float)$minPrice; // ราคาเริ่มต้น = ตัวเลือกที่ถูกที่สุด
  $baseStockQ = 0;                // ไม่ใช้สต็อกฐาน
  $inStock    = (int)$anyInStock; // พร้อมจำหน่ายถ้ามีแบบที่พร้อมขายอย่างน้อย 1

  $catCode = $CATEGORY_CODE[$category] ?? 'OTH';

  $connect->begin_transaction();
  try {
    // 1) INSERT products (เปลี่ยนคอลัมน์เป็น seller_user_id)
    $product_id = 0; $try=0;
    do {
      $sku = generate_sku($catCode);
      $sql = "INSERT INTO products
                (seller_user_id, name, description, category, sku, price, stock_qty, status, in_stock, main_image_url, created_at, updated_at)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NOW(), NOW())";
      $st = $connect->prepare($sql);
      //            s     s     s     s     s      d      i     s      i
      $st->bind_param('sssssdisi',
        $user_id, $name, $description, $category, $sku, $basePrice, $baseStockQ, $status, $inStock
      );
      if ($st->execute()) { $product_id = (int)$connect->insert_id; $st->close(); break; }
      $err = $connect->errno; $st->close();
      if ($err !== 1062) throw new RuntimeException('insert_product_fail('.$err.')'); // SKU ชน
      $try++;
    } while ($try < 5);
    if ($product_id <= 0) throw new RuntimeException('sku_collision');

    // 2) บันทึกรูป (≤5)
    $savedUrls = [];
    if (isset($_FILES['images'])) {
      $savedUrls = save_uploaded_images($_FILES['images'], $user_id, $product_id);
      if ($savedUrls) {
        // เปลี่ยนเป็น seller_user_id ใน product_images
        $st = $connect->prepare("INSERT INTO product_images
            (product_id, seller_user_id, image_url, sort_order, is_primary, created_at)
          VALUES (?,?,?,?,?, NOW())");
        foreach ($savedUrls as $idx => $url) {
          $isPrimary = ($idx === 0) ? 1 : 0;
          $sort = $idx;
          $st->bind_param('issii', $product_id, $user_id, $url, $sort, $isPrimary);
          $st->execute();
        }
        $st->close();

        // รูปหลัก
        $st = $connect->prepare("UPDATE products SET main_image_url=?, updated_at=NOW()
                                 WHERE product_id=? AND seller_user_id=?");
        $st->bind_param('sis', $savedUrls[0], $product_id, $user_id);
        $st->execute(); $st->close();
      }
    }

    // 3) แทรกตัวเลือก (variants) — ตารางนี้ยังใช้ user_id
    $stV = $connect->prepare("INSERT INTO product_variants
      (product_id, user_id, sku, attributes_json, price, in_stock, status, created_at, updated_at)
      VALUES (?,?,?,?,?,?,'active', NOW(), NOW())");
    foreach ($clean as $v) {
      $vTry=0;
      do {
        $vSku = generate_sku($catCode);
        $attrsJson = json_encode($v['attrs'], JSON_UNESCAPED_UNICODE);
        $price = (float)$v['price'];
        $inSt  = (int)$v['in_stock'];
        //          i        s        s         s           d      i
        $stV->bind_param('isssdi', $product_id, $user_id, $vSku, $attrsJson, $price, $inSt);
        if ($stV->execute()) break;
        if ($connect->errno !== 1062) throw new RuntimeException('insert_variant_fail('.$connect->errno.')');
        $vTry++;
      } while ($vTry < 5);
      if ($vTry >= 5) throw new RuntimeException('variant_sku_collision');
    }
    $stV->close();

    $connect->commit();

    // ส่งกลับ
    $st = $connect->prepare("SELECT product_id, name, description, category, sku, price, status, in_stock, main_image_url, updated_at
                             FROM products WHERE seller_user_id=? AND product_id=? LIMIT 1");
    $st->bind_param('si', $user_id, $product_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();

    json_out(true, [
      'item' => $row,
      'images_saved' => count($savedUrls),
      'variant_count' => count($clean),
    ], 'เพิ่มสินค้าเรียบร้อย');
  } catch (Throwable $e) {
    $connect->rollback();
    json_out(false, null, 'create_fail: '.$e->getMessage());
  }
}

/** ถ้า action ไม่รองรับ */
json_out(false, null, 'unknown_action');