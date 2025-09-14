<?php
/**
 * /shop/screen_user_setting/User_sales_page.php
 * Seller Overview (ภาพรวมคนขาย) - ฉบับแก้ Unknown column 'user_id'
 */
session_start();
require_once __DIR__ . '/../connect.php';
date_default_timezone_set('Asia/Bangkok');

// --- 1) ตรวจสอบสิทธิ์ผู้ใช้ ---
$user_id = $_SESSION['user_id'] ?? null;
if (empty($user_id)) {
    http_response_code(401);
    echo '<div class="error-box">กรุณาเข้าสู่ระบบก่อน</div>';
    exit;
}

// --- 2) ตรวจสอบสิทธิ์ผู้ขายจากตาราง users ---
$type = 'normal';
$username = 'Unknown User';
if (!isset($connect) || !$connect instanceof mysqli || $connect->connect_error) {
    exit('<div class="error-box">ไม่สามารถเชื่อมต่อฐานข้อมูลได้</div>');
}
$connect->set_charset('utf8mb4');

$stmt_user = $connect->prepare("SELECT type, username FROM users WHERE user_id = ? LIMIT 1");
$stmt_user->bind_param("s", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($user_data = $result_user->fetch_assoc()) {
    $type = $user_data['type'] ?? 'normal';
    $username = $user_data['username'] ?? 'Unknown User';
}
$stmt_user->close();

if (strtolower($type) !== 'seller') {
    echo '<div class="warning-box">บัญชีของคุณยังไม่ได้รับสิทธิ์ผู้ขาย</div>';
    exit;
}

// --- 3) ดึงข้อมูลสรุป (ออเดอร์ที่มีสินค้าของร้านเรา) ---
// หมายเหตุ: orders.user_id = ผู้ซื้อ
$summary = [
    'revenueAll'    => 0.0,
    'ordersPending' => 0,
    'ordersShipped' => 0,
    'ordersCanceled'=> 0,
    'productsCount' => 0
];

// ใช้ derived table เลือกออเดอร์ที่ "มีสินค้าเป็นของร้านเรา" แบบ DISTINCT ก่อนค่อยสรุป
$sql_summary = "
    SELECT
        COALESCE(SUM(CASE WHEN os.status NOT IN ('cancelled','refunded') THEN os.total_amount ELSE 0 END), 0) AS revenueAll,
        COUNT(CASE WHEN os.status IN ('pending','pending_payment_confirmation','processing') THEN 1 END) AS ordersPending,
        COUNT(CASE WHEN os.status IN ('shipped','delivered','completed') THEN 1 END) AS ordersShipped,
        COUNT(CASE WHEN os.status IN ('cancelled','refunded') THEN 1 END) AS ordersCanceled
    FROM (
        SELECT DISTINCT o.order_id, o.status, o.total_amount
        FROM orders o
        JOIN order_items oi ON oi.order_id = o.order_id
        JOIN products p     ON p.product_id = oi.product_id
        WHERE p.seller_user_id = ?
    ) AS os
";
$stmt_summary = $connect->prepare($sql_summary);
$stmt_summary->bind_param("s", $user_id);
$stmt_summary->execute();
$result_summary = $stmt_summary->get_result();
if ($row = $result_summary->fetch_assoc()) {
    $summary['revenueAll']     = (float)($row['revenueAll'] ?? 0);
    $summary['ordersPending']  = (int)($row['ordersPending'] ?? 0);
    $summary['ordersShipped']  = (int)($row['ordersShipped'] ?? 0);
    $summary['ordersCanceled'] = (int)($row['ordersCanceled'] ?? 0);
}
$stmt_summary->close();

// --- 4) จำนวนสินค้าในร้านเรา (แก้ WHERE user_id => seller_user_id) ---
$stmt_products_count = $connect->prepare("SELECT COUNT(*) FROM products WHERE seller_user_id = ?");
$stmt_products_count->bind_param("s", $user_id);
$stmt_products_count->execute();
$stmt_products_count->bind_result($products_count_value);
$stmt_products_count->fetch();
$summary['productsCount'] = (int)($products_count_value ?? 0);
$stmt_products_count->close();

// --- 5) ออเดอร์ล่าสุดของร้านเรา (JOIN ผ่าน products.seller_user_id) ---
$latestOrders = [];
$sql_latest_orders = "
    SELECT DISTINCT o.order_id, o.status, o.total_amount, o.created_at
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.order_id
    JOIN products p     ON p.product_id = oi.product_id
    WHERE p.seller_user_id = ?
    ORDER BY o.created_at DESC
    LIMIT 5
";
$stmt_latest_orders = $connect->prepare($sql_latest_orders);
$stmt_latest_orders->bind_param("s", $user_id);
$stmt_latest_orders->execute();
$result_latest_orders = $stmt_latest_orders->get_result();
while ($row = $result_latest_orders->fetch_assoc()) {
    $latestOrders[] = $row;
}
$stmt_latest_orders->close();

// --- 6) สินค้าอัปเดตล่าสุดของร้านเรา (แก้ WHERE user_id => seller_user_id) ---
$latestProducts = [];
$sql_latest_products = "
    SELECT product_id, name, updated_at
    FROM products
    WHERE seller_user_id = ?
    ORDER BY updated_at DESC
    LIMIT 5
";
$stmt_latest_products = $connect->prepare($sql_latest_products);
$stmt_latest_products->bind_param("s", $user_id);
$stmt_latest_products->execute();
$result_latest_products = $stmt_latest_products->get_result();
while ($row = $result_latest_products->fetch_assoc()) {
    $latestProducts[] = $row;
}
$stmt_latest_products->close();

// --- 7) ฟังก์ชันแสดงผล ---
function fmt_thb($n) { return number_format((float)$n, 2); }
function get_status_thai_sales($status_en) {
    $statuses = [
        'pending' => 'รอดำเนินการ',
        'pending_payment_confirmation' => 'รอชำระเงิน',
        'processing' => 'กำลังจัดส่ง',
        'shipped' => 'จัดส่งแล้ว',
        'delivered' => 'ได้รับแล้ว',
        'completed' => 'สมบูรณ์',
        'cancelled' => 'ยกเลิก',
        'refunded' => 'คืนเงิน'
    ];
    return $statuses[$status_en] ?? ucfirst($status_en);
}
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8"/>
    <title>ภาพรวมผู้ขาย - <?= htmlspecialchars($username) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --brand:#fa2c99; --ink:#111827; --ink-2:#374151; --muted:#6b7280; --ok:#16a34a; --warn:#f59e0b; --bad:#ef4444; --card:#ffffff; --bg:#fafafa; --bd:#e5e7eb; }
        * { box-sizing:border-box }
        body { margin:0; background:var(--bg); font-family:'Sarabun', sans-serif; color:var(--ink) }
        .wrap { max-width:1100px; margin:24px auto; padding:0 16px }
        .hdr { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:20px }
        .title { font-size:22px; font-weight:700; }
        .go-manage { appearance:none; border:0; background:var(--brand); color:#fff; border-radius:12px; padding:12px 16px; font-weight:700; cursor:pointer; transition:.2s }
        .go-manage:hover { filter:brightness(.95); transform:translateY(-1px) }
        .grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px }
        .card { background:var(--card); border:1px solid var(--bd); border-radius:16px; padding:16px }
        .card h3 { margin:0 0 6px; font-size:14px; color:var(--muted); font-weight:600 }
        .card .val { font-size:28px; font-weight:700; letter-spacing:.3px }
        .row { display:flex; gap:14px; margin-top:16px; flex-wrap:wrap }
        .half { flex:1 1 520px }
        table { width:100%; border-collapse:collapse }
        th, td { border-bottom:1px solid var(--bd); padding:10px 8px; text-align:left; font-size:14px }
        th { color:var(--muted); font-weight:700 }
        .hint { margin-top:10px; font-size:12px; color:var(--muted) }
        .user-greeting { margin-bottom: 10px; font-size: 18px; font-weight: 600; color: var(--ink-2); }
        .user-greeting span { color: var(--brand); }
        .error-box, .warning-box { padding:16px; border-radius:10px; font-family:system-ui; }
        .error-box { color:#b91c1c; background:#fff5f5; border:1px solid #fecaca; }
        .warning-box { color:#7a5a00; background:#fff8e1; border:1px solid #fde8a0; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="hdr">
            <div class="title">ภาพรวมผู้ขาย</div>
            <a href="/shop/Sales_management_page.php" class="go-manage">ไปหน้าจัดการขาย</a>
        </div>

        <div class="user-greeting">
            สวัสดี, ผู้ขาย <span><?= htmlspecialchars($username) ?></span>
        </div>

        <div class="grid">
            <div class="card">
                <h3>ยอดขายทั้งหมด (THB)</h3>
                <div class="val"><?= fmt_thb($summary['revenueAll']) ?></div>
            </div>
            <div class="card">
                <h3>ออเดอร์รอดำเนินการ</h3>
                <div class="val" style="color:var(--warn)"><?= number_format($summary['ordersPending']) ?></div>
            </div>
            <div class="card">
                <h3>ออเดอร์จัดส่งแล้ว</h3>
                <div class="val" style="color:var(--ok)"><?= number_format($summary['ordersShipped']) ?></div>
            </div>
            <div class="card">
                <h3>ออเดอร์ที่ยกเลิก</h3>
                <div class="val" style="color:var(--bad)"><?= number_format($summary['ordersCanceled']) ?></div>
            </div>
            <div class="card">
                <h3>จำนวนสินค้า (ทั้งหมด)</h3>
                <div class="val"><?= number_format($summary['productsCount']) ?></div>
            </div>
        </div>

        <div class="row">
            <div class="card half">
                <h3>ออเดอร์ล่าสุด</h3>
                <table>
                    <thead><tr><th>#ID</th><th>สถานะ</th><th>ยอดสุทธิ</th><th>วันที่</th></tr></thead>
                    <tbody>
                        <?php if (empty($latestOrders)): ?>
                            <tr><td colspan="4" style="text-align:center; color:var(--muted)">ไม่พบออเดอร์ล่าสุด</td></tr>
                        <?php else: foreach ($latestOrders as $order): ?>
                            <tr>
                                <td><a href="order_details.php?order_id=<?= htmlspecialchars($order['order_id']) ?>"><?= htmlspecialchars(substr((string)$order['order_id'], -6)) ?></a></td>
                                <td><?= get_status_thai_sales($order['status']) ?></td>
                                <td><?= fmt_thb($order['total_amount']) ?></td>
                                <td><?= (new DateTime($order['created_at']))->format('d/m H:i') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card half">
                <h3>สินค้าใหม่ล่าสุด</h3>
                <table>
                    <thead><tr><th>#ID</th><th>ชื่อสินค้า</th><th>อัปเดต</th></tr></thead>
                    <tbody>
                        <?php if (empty($latestProducts)): ?>
                            <tr><td colspan="3" style="text-align:center; color:var(--muted)">ไม่พบสินค้า</td></tr>
                        <?php else: foreach ($latestProducts as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product['product_id']) ?></td>
                                <td><?= htmlspecialchars($product['name']) ?></td>
                                <td><?= (new DateTime($product['updated_at']))->format('d/m H:i') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="hint">* หมายเหตุ: ยอดขายรวม (revenueAll) ในที่นี้คำนวณจากยอดรวมออเดอร์ที่ไม่ถูกยกเลิก/คืนเงิน ของออเดอร์ที่มีสินค้าเป็นของร้านคุณ</div>
    </div>
</body>
</html>
