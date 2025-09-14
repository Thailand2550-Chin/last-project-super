<?php
/**
 * /shop/screen_Sales_management_page/Orders.php
 * ตารางออเดอร์ของ "ผู้ขาย" + แถวรายการสินค้า (grouped_orders + items)
 * เงื่อนไข: แสดงเฉพาะออเดอร์ที่มีสินค้าเป็นของร้านเรา (products.seller_user_id = $_SESSION['user_id'])
 * คอลัมน์จริง: order_items.qty, order_items.subtotal, products.name
 */

declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/../connect.php';
date_default_timezone_set('Asia/Bangkok');

// ---- 0) ตรวจสอบล็อกอิน ----
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo '<div class="empty">กรุณาเข้าสู่ระบบก่อน</div>';
    exit;
}
$seller_user_id = (string)$_SESSION['user_id'];

if (!isset($connect) || !$connect instanceof mysqli || $connect->connect_error) {
    exit('<div class="empty" style="color:#b91c1c">ไม่สามารถเชื่อมต่อฐานข้อมูลได้</div>');
}
$connect->set_charset('utf8mb4');

// ---- 1) API เล็ก ๆ สำหรับอัปเดตสถานะ (จากปุ่มในตาราง) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    header('Content-Type: application/json; charset=utf-8');

    $order_id   = (int)($_POST['order_id'] ?? 0);
    $new_status = (string)($_POST['new_status'] ?? '');

    // ปุ่มในตารางจะส่งมาแค่สองสถานะนี้
    $allow = ['processing','shipped'];
    if ($order_id <= 0 || !in_array($new_status, $allow, true)) {
        echo json_encode(['success'=>false,'message'=>'ข้อมูลไม่ถูกต้อง']); exit;
    }

    // ตรวจว่าออเดอร์นี้มี “สินค้าเป็นของเรา” จริง
    $sqlCheck = "
        SELECT 1
        FROM order_items oi
        JOIN products p ON p.product_id = oi.product_id
        WHERE oi.order_id = ? AND p.seller_user_id = ?
        LIMIT 1
    ";
    $stmt = $connect->prepare($sqlCheck);
    $stmt->bind_param('is', $order_id, $seller_user_id);
    $stmt->execute();
    $has = $stmt->get_result()->fetch_row();
    $stmt->close();

    if (!$has) { echo json_encode(['success'=>false,'message'=>'ออเดอร์นี้ไม่ใช่ของร้านคุณ']); exit; }

    // สถานะเดิม
    $cur = null;
    $stmt = $connect->prepare("SELECT status FROM orders WHERE order_id = ? LIMIT 1");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $stmt->bind_result($cur);
    $stmt->fetch();
    $stmt->close();
    $cur = (string)$cur;

    // idempotent: ถ้าขอเป็นสถานะเดิม ให้สำเร็จเลย
    if ($new_status === $cur) {
        echo json_encode(['success'=>true, 'message'=>'อัปเดตแล้ว', 'order_id'=>$order_id, 'new_status'=>$new_status]); exit;
    }

    // ✅ อนุญาตให้: pending/pending_payment_confirmation -> processing หรือ shipped, และ processing -> shipped
    $ok = false;
    if (in_array($cur, ['pending','pending_payment_confirmation'], true) && in_array($new_status, ['processing','shipped'], true)) $ok = true;
    if ($cur === 'processing' && $new_status === 'shipped') $ok = true;

    if (!$ok) {
        echo json_encode(['success'=>false,'message'=>'สถานะไม่สามารถเปลี่ยนได้']); exit;
    }

    // อัปเดต
    $stmt = $connect->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE order_id = ? LIMIT 1");
    $stmt->bind_param('si', $new_status, $order_id);
    $stmt->execute();
    $aff = $stmt->affected_rows;
    $stmt->close();

    echo json_encode(['success'=>$aff>0, 'message'=>$aff>0 ? 'อัปเดตแล้ว' : 'ไม่พบออเดอร์/ไม่เปลี่ยนแปลง', 'order_id'=>$order_id, 'new_status'=>$new_status]);
    exit;
}

// ---- 2) ดึงข้อมูลทั้งหมดแล้ว group เป็น $grouped_orders ----
$sql = "
    SELECT
        o.order_id,
        o.user_id                          AS buyer_user_id,
        o.status                            AS order_status,
        o.created_at,
        u.firstname, u.lastname, u.username,
        oi.order_item_id,
        oi.qty,
        oi.subtotal,
        p.product_id,
        p.name                              AS product_name
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.order_id
    JOIN products p     ON p.product_id = oi.product_id
    LEFT JOIN users u   ON u.user_id = o.user_id
    WHERE p.seller_user_id = ?
    ORDER BY o.created_at DESC, oi.order_item_id ASC
";
$stmt = $connect->prepare($sql);
$stmt->bind_param('s', $seller_user_id);
$stmt->execute();
$res = $stmt->get_result();

$grouped_orders = [];
while ($r = $res->fetch_assoc()) {
    $oid = (int)$r['order_id'];
    if (!isset($grouped_orders[$oid])) {
        $customer_name = trim(($r['firstname'] ?? '') . ' ' . ($r['lastname'] ?? ''));
        if ($customer_name === '') $customer_name = $r['username'] ?? $r['buyer_user_id'];

        $grouped_orders[$oid] = [
            'order_id'     => $oid,
            'customer_name'=> $customer_name,
            'status'       => (string)$r['order_status'],
            'created_at'   => (string)$r['created_at'],
            'total_amount' => 0.00, // รวม subtotal ของสินค้าร้านเราในออเดอร์นี้
            'items'        => []
        ];
    }
    $qty        = (int)$r['qty'];
    $item_total = (float)$r['subtotal'];
    $grouped_orders[$oid]['total_amount'] += $item_total;

    $grouped_orders[$oid]['items'][] = [
        'order_item_id'=> (int)$r['order_item_id'],
        'product_id'   => (int)$r['product_id'],
        'product_name' => (string)$r['product_name'],
        'qty'          => $qty,
        'item_subtotal'=> $item_total
    ];
}
$stmt->close();
$grouped_orders = array_values($grouped_orders);

// ---- 3) Helpers ----
function get_status_thai_simple(string $s): string {
    $map = [
        'pending' => 'รอดำเนินการ',
        'pending_payment_confirmation' => 'รอชำระเงิน',
        'processing' => 'กำลังจัดเตรียม',
        'ready_to_ship' => 'พร้อมจัดส่ง',
        'shipped' => 'จัดส่งแล้ว',
        'delivered' => 'ได้รับแล้ว',
        'completed' => 'เสร็จสมบูรณ์',
        'canceled' => 'ยกเลิก',
        'cancelled' => 'ยกเลิก',
        'refund' => 'คืนเงิน',
        'refunded' => 'คืนเงิน',
    ];
    return $map[$s] ?? ucfirst(str_replace('_',' ',$s));
}
function status_class(string $s): string { return 'status-'.preg_replace('/[^a-z0-9_]+/i','_', strtolower($s)); }
?>
<style>
.table-wrap{max-width:1100px;margin:0 auto;}
table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden}
thead th{background:#f8fafc;font-weight:700;color:#475569;padding:12px 10px;border-bottom:1px solid #e5e7eb}
tbody td{padding:10px;border-bottom:1px solid #f1f5f9}
.order-main-row{background:#fff}
.order-item-row{background:#fcfcff}
.status-text{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px}
.status-pending,.status-pending_payment_confirmation{background:#fff7ed;color:#9a3412}
.status-processing{background:#eef2ff;color:#3730a3}
.status-shipped{background:#ecfeff;color:#155e75}
.status-delivered{background:#ecfdf5;color:#065f46}
.status-canceled,.status-cancelled{background:#fef2f2;color:#991b1b}
.status-refund,.status-refunded{background:#fefce8;color:#854d0e}
.action-button{appearance:none;border:0;border-radius:10px;padding:8px 12px;font-weight:700;cursor:pointer}
.btn-approve{background:#3b82f6;color:#fff}.btn-approve:hover{filter:brightness(.95)}
.btn-ship{background:#10b981;color:#fff}.btn-ship:hover{filter:brightness(.95)}
.empty{padding:20px;text-align:center;color:#888;border:1px dashed #cbd5e1;border-radius:10px;background:#f8fafc;margin:10px 0}
</style>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th style="width:120px;">Order ID</th>
        <th style="width:220px;">ผู้ซื้อ</th>
        <th style="width:160px;">สถานะ</th>
        <th style="width:160px;">ยอดรวม (เฉพาะสินค้าของคุณ)</th>
        <th style="width:180px;">วันที่สั่ง</th>
        <th style="width:220px;">จัดการ</th>
      </tr>
    </thead>
    <tbody id="orders-table">
      <?php if (empty($grouped_orders)): ?>
        <tr>
          <td colspan="6" style="text-align: center; color: #888; padding: 20px;">
            ยังไม่มีคำสั่งซื้อที่เกี่ยวข้องกับสินค้าของคุณ
          </td>
        </tr>
      <?php else: ?>
        <?php foreach ($grouped_orders as $order): ?>
          <tr class="order-main-row" id="order-row-<?= htmlspecialchars((string)$order['order_id']) ?>">
            <td><?= htmlspecialchars((string)$order['order_id']) ?></td>
            <td><?= htmlspecialchars($order['customer_name']) ?></td>
            <td class="status-cell">
              <?php $cls = status_class($order['status']); ?>
              <span class="status-text <?= htmlspecialchars($cls) ?>">
                <?= htmlspecialchars(get_status_thai_simple($order['status'])) ?>
              </span>
            </td>
            <td><?= number_format((float)$order['total_amount'], 2) ?> บาท</td>
            <td><?= htmlspecialchars((new DateTime($order['created_at']))->format('Y-m-d H:i')) ?></td>
            <td class="action-cell">
                <?php if (in_array($order['status'], ['pending','pending_payment_confirmation'])): ?>
                    <button class="action-button btn-approve"
                        data-order-id="<?= htmlspecialchars((string)$order['order_id']) ?>"
                        data-new-status="shipped">
                        อนุมัติและยืนยันจัดส่ง
                    </button>
                <?php elseif ($order['status'] === 'processing'): ?>
                    <button class="action-button btn-ship"
                        data-order-id="<?= htmlspecialchars((string)$order['order_id']) ?>"
                        data-new-status="shipped">
                        ยืนยันการจัดส่ง
                    </button>
                <?php else: ?>
                    <span>-</span>
                <?php endif; ?>
            </td>
          </tr>
          <?php if (!empty($order['items'])): ?>
            <?php foreach ($order['items'] as $item): ?>
              <tr class="order-item-row">
                <td colspan="2"></td>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td><?= htmlspecialchars((string)$item['qty']) ?> ชิ้น</td>
                <td><?= number_format((float)$item['item_subtotal'], 2) ?> บาท</td>
                <td></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr class="order-item-row">
              <td colspan="6" style="text-align: center; color: #888;">ไม่มีรายการสินค้าสำหรับออเดอร์นี้</td>
            </tr>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
// ยิง POST กลับมาหน้าเดิม แล้วรีเฟรช (ตัดการเรียกไฟล์ API ภายนอกออก)
document.addEventListener('click', function (e) {
  const btn = e.target.closest('.action-button');
  if (!btn) return;

  const orderId = btn.getAttribute('data-order-id');
  const newStatus = btn.getAttribute('data-new-status');
  if (!orderId || !newStatus) return;

  btn.disabled = true;

  const fd = new FormData();
  fd.append('action', 'update_status');
  fd.append('order_id', orderId);
  fd.append('new_status', newStatus);

  fetch(location.href, { method: 'POST', body: fd, credentials:'same-origin' })
    .then(r => r.json())
    .then(j => {
      if (!j.success) { alert(j.message || 'อัปเดตไม่สำเร็จ'); return; }
      location.reload();
    })
    .catch(() => alert('เกิดข้อผิดพลาดในการเชื่อมต่อ'))
    .finally(() => { btn.disabled = false; });
});
</script>
