<?php
// /shop/screen_Sales_management_page/Dashboard.php
declare(strict_types=1);

// ตรวจสอบและเริ่ม session ถ้ายังไม่ได้เริ่ม
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ตรวจสอบว่า connect.php ถูก include หรือยัง ถ้ายังให้ include
if (!isset($connect)) {
    require_once __DIR__ . '/../connect.php'; // ปรับเส้นทางให้ถูกต้องหากจำเป็น
}

// ตั้งค่า timezone
if (!ini_get('date.timezone')) {
    date_default_timezone_set('Asia/Bangkok');
}

// --- 1. ตรวจสอบสิทธิ์ผู้ใช้ ---
$user_id = (int)($_SESSION['user_id'] ?? 0);
if (!$user_id) {
    echo '<div style="padding:16px;color:#b91c1c;background:#fff5f5;border:1px solid #fecaca;border-radius:10px;font-family:system-ui">
            กรุณาเข้าสู่ระบบก่อน
        </div>';
    exit;
}

// ตรวจสอบ type 'seller'
$type = 'normal';
if (isset($connect) && $connect instanceof mysqli) {
    if ($stmt = $connect->prepare("SELECT type FROM users WHERE user_id=? LIMIT 1")) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($type);
        $stmt->fetch();
        $stmt->close();
    }
} else {
    echo '<div style="padding:16px;color:#b91c1c;background:#fff5f5;border:1px solid #fecaca;border-radius:10px;font-family:system-ui">
            ไม่สามารถเชื่อมต่อฐานข้อมูลเพื่อตรวจสอบสิทธิ์ผู้ขายได้
        </div>';
    exit;
}

if (strtolower($type) !== 'seller') {
    echo '<div style="padding:16px;color:#7a5a00;background:#fff8e1;border:1px solid #fde8a0;border-radius:12px;font-family:system-ui">
            บัญชีของคุณยังไม่ได้รับสิทธิ์ผู้ขาย จึงไม่สามารถเปิดดูหน้านี้ได้
        </div>';
    exit;
}

// --- 2. ตั้งค่าตัวแปรเริ่มต้นสำหรับ KPIs ---
$revenueTotal     = 0.0;
$revenueMTD       = 0.0;
$ordersPending    = 0;
$productsActive   = 0;

// --- 3. ดึงข้อมูลสำหรับ KPIs ---

// --- ดึงรายได้รวมทั้งหมด (จาก order_items ที่สถานะ "โอนเงินเรียบร้อย" ขึ้นไป) ---
$sql_revenue_total = "
    SELECT COALESCE(SUM(oi.subtotal), 0)
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    WHERE oi.user_id = ? AND o.status IN ('processing', 'shipped', 'delivered', 'completed')
";
$stmt_revenue_total = $connect->prepare($sql_revenue_total);
if ($stmt_revenue_total) {
    $stmt_revenue_total->bind_param("i", $user_id);
    $stmt_revenue_total->execute();
    $stmt_revenue_total->bind_result($revenueTotal);
    $stmt_revenue_total->fetch();
    $stmt_revenue_total->close();
}


// --- ดึงรายได้เดือนนี้ (MTD - Month To Date) ---
$sql_revenue_mtd = "
    SELECT COALESCE(SUM(oi.subtotal), 0)
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    WHERE oi.user_id = ?
      AND o.status IN ('processing', 'shipped', 'delivered', 'completed')
      AND DATE_FORMAT(o.created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
";
$stmt_revenue_mtd = $connect->prepare($sql_revenue_mtd);
if ($stmt_revenue_mtd) {
    $stmt_revenue_mtd->bind_param("i", $user_id);
    $stmt_revenue_mtd->execute();
    $stmt_revenue_mtd->bind_result($revenueMTD);
    $stmt_revenue_mtd->fetch();
    $stmt_revenue_mtd->close();
}

// --- นับออเดอร์รอดำเนินการ (สำหรับ KPI) ---
function count_seller_orders_by_status_kpi(mysqli $conn, int $seller_id, array $statuses): int {
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $sql = "
        SELECT COUNT(DISTINCT o.order_id)
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        WHERE oi.user_id = ? AND o.status IN ($placeholders)
    ";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $types = 'i' . str_repeat('s', count($statuses));
        $params = array_merge([$seller_id], $statuses);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        return $count ?? 0;
    }
    return 0;
}
$ordersPending = count_seller_orders_by_status_kpi($connect, $user_id, ['pending', 'pending_payment_confirmation']);

// --- นับสินค้าที่ขายอยู่ (Active Products) ---
$productsActive = 0;
$sql_products_active = "SELECT COUNT(*) FROM products WHERE user_id = ? AND status = 'active'";
$stmt_products_active = $connect->prepare($sql_products_active);
if ($stmt_products_active) {
    $stmt_products_active->bind_param("i", $user_id);
    $stmt_products_active->execute();
    $stmt_products_active->bind_result($productsActive);
    $stmt_products_active->fetch();
    $stmt_products_active->close();
} else {
    // Fallback ถ้าไม่มีคอลัมน์ status หรือเป็นชื่ออื่น (เช่น is_active)
    $sql_products_active_alt = "SELECT COUNT(*) FROM products WHERE user_id = ? AND is_active = 1";
    $stmt_products_active_alt = $connect->prepare($sql_products_active_alt);
    if ($stmt_products_active_alt) {
        $stmt_products_active_alt->bind_param("i", $user_id);
        $stmt_products_active_alt->execute();
        $stmt_products_active_alt->bind_result($productsActive);
        $stmt_products_active_alt->fetch();
        $stmt_products_active_alt->close();
    }
}


// --- 4. การจัดการออเดอร์ทั้งหมด (Search, Filter, Pagination) ---

$search_query     = $_GET['search'] ?? '';
$filter_status    = $_GET['status'] ?? '';
$items_per_page   = 10;
$current_page     = (int)($_GET['page'] ?? 1);
$offset           = ($current_page - 1) * $items_per_page;

$all_possible_statuses = [
    'all' => 'ทั้งหมด',
    'pending' => 'รอดำเนินการ',
    'pending_payment_confirmation' => 'รอชำระเงิน',
    'processing' => 'กำลังจัดส่ง',
    'shipped' => 'จัดส่งแล้ว',
    'delivered' => 'ได้รับแล้ว',
    'completed' => 'สมบูรณ์',
    'cancelled' => 'ยกเลิก',
    'refunded' => 'คืนเงิน'
];

// --- สร้างเงื่อนไข SQL สำหรับการค้นหาและกรอง ---
$where_clauses = ["oi.user_id = ?"];
$params = [$user_id];
$types  = "i";

if (!empty($search_query)) {
    $where_clauses[] = "o.order_id LIKE ?";
    $params[] = '%' . $search_query . '%';
    $types .= "s";
}

if (!empty($filter_status) && $filter_status !== 'all') {
    $where_clauses[] = "o.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";


// --- นับจำนวนออเดอร์ทั้งหมดที่ตรงตามเงื่อนไข (สำหรับ Pagination) ---
$count_sql = "
    SELECT COUNT(DISTINCT o.order_id)
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    " . $where_sql;
$stmt_count = $connect->prepare($count_sql);
if ($stmt_count) {
    $stmt_count->bind_param($types, ...$params);
    $stmt_count->execute();
    $stmt_count->bind_result($total_orders);
    $stmt_count->fetch();
    $stmt_count->close();
} else {
    $total_orders = 0;
}

$total_pages = ceil($total_orders / $items_per_page);
if ($current_page < 1) $current_page = 1;
if ($current_page > $total_pages && $total_pages > 0) $current_page = $total_pages;
$offset = ($current_page - 1) * $items_per_page;


// --- ดึงออเดอร์ตามเงื่อนไข (สำหรับตาราง) ---
$sql_orders = "
    SELECT DISTINCT
        o.order_id,
        o.status,
        o.total_amount,
        o.created_at,
        u.username AS customer_username
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN users u ON o.user_id = u.user_id -- เพิ่มการ JOIN เพื่อดึงชื่อลูกค้า
    " . $where_sql . "
    ORDER BY o.created_at DESC
    LIMIT ?, ?
";
$stmt_orders = $connect->prepare($sql_orders);
$orders_data = [];

if ($stmt_orders) {
    $params_for_data = array_merge($params, [$offset, $items_per_page]);
    $types_for_data = $types . "ii"; // i สำหรับ offset, i สำหรับ limit

    $stmt_orders->bind_param($types_for_data, ...$params_for_data);
    $stmt_orders->execute();
    $result_orders = $stmt_orders->get_result();
    while ($row = $result_orders->fetch_assoc()) {
        $orders_data[] = $row;
    }
    $stmt_orders->close();
}


// --- 5. ฟังก์ชัน Helpers ---
if (!function_exists('fmt_thb')) {
    function fmt_thb($n): string {
        return number_format((float)$n, 2);
    }
}
if (!function_exists('get_status_thai_sales')) {
    function get_status_thai_sales($status_en) {
        $thai_statuses = [
            'pending' => 'รอดำเนินการ',
            'pending_payment_confirmation' => 'รอชำระเงิน',
            'processing' => 'กำลังจัดส่ง',
            'shipped' => 'จัดส่งแล้ว',
            'delivered' => 'ได้รับแล้ว',
            'completed' => 'สมบูรณ์',
            'cancelled' => 'ยกเลิก',
            'refunded' => 'คืนเงิน',
            // เพิ่มสถานะอื่นๆ ตามที่ใช้ในระบบของคุณ
        ];
        return $thai_statuses[$status_en] ?? ucfirst($status_en);
    }
}
?>

<div class="sm-grid">
    <div class="sm-card sm-kpi">
        <h4>รายได้รวม (THB)</h4>
        <div class="val" id="kpi-revenue-total"><?= fmt_thb($revenueTotal) ?></div>
    </div>
    <div class="sm-card sm-kpi">
        <h4>รายได้เดือนนี้ (THB)</h4>
        <div class="val" id="kpi-revenue-mtd"><?= fmt_thb($revenueMTD) ?></div>
    </div>
    <div class="sm-card sm-kpi">
        <h4>ออเดอร์รอดำเนินการ</h4>
        <div class="val warn" id="kpi-orders-pending"><?= number_format($ordersPending) ?></div>
    </div>
    <div class="sm-card sm-kpi">
        <h4>สินค้า (ขายอยู่)</h4>
        <div class="val" id="kpi-products-active"><?= number_format($productsActive) ?></div>
    </div>
</div>

<div style="height:20px"></div> <div class="sm-card">
    <h3 style="margin:0 0 15px">รายการออเดอร์ทั้งหมด</h3>

    <div class="order-controls" style="display:flex; gap:10px; margin-bottom:15px; flex-wrap:wrap;">
        <form method="GET" action="" style="display:flex; gap:10px; flex-grow:1;">
            <input type="text" name="search" placeholder="ค้นหา Order ID..." value="<?= htmlspecialchars($search_query) ?>" 
                   style="flex-grow:1; padding:8px 12px; border:1px solid #ccc; border-radius:6px;">
            <select name="status" style="padding:8px 12px; border:1px solid #ccc; border-radius:6px;">
                <?php foreach ($all_possible_statuses as $key => $value): ?>
                    <option value="<?= htmlspecialchars($key) ?>" <?= ($filter_status === $key) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($value) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" style="padding:8px 15px; background:#007bff; color:white; border:none; border-radius:6px; cursor:pointer;">
                <i class="fas fa-search"></i> ค้นหา/กรอง
            </button>
            <?php if (!empty($search_query) || !empty($filter_status)): ?>
                <button type="button" onclick="window.location.href='?'" style="padding:8px 15px; background:#6c757d; color:white; border:none; border-radius:6px; cursor:pointer;">
                    <i class="fas fa-times"></i> ล้างค่า
                </button>
            <?php endif; ?>
        </form>
    </div>

    <table class="sm-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>ลูกค้า</th>
                <th>สถานะ</th>
                <th>ยอดรวม</th>
                <th>วันที่สั่ง</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody id="all-orders-list">
            <?php if (empty($orders_data)): ?>
                <tr><td colspan="6" style="text-align:center; color:#6b7280; padding:20px;">ไม่พบออเดอร์ที่ตรงตามเงื่อนไข</td></tr>
            <?php else: ?>
                <?php foreach ($orders_data as $order): ?>
                    <tr>
                        <td><?= htmlspecialchars($order['order_id']) ?></td>
                        <td><?= htmlspecialchars($order['customer_username'] ?? 'N/A') ?></td>
                        <td><?= get_status_thai_sales($order['status']) ?></td>
                        <td><?= fmt_thb($order['total_amount']) ?></td>
                        <td><?= (new DateTime($order['created_at']))->format('d/m/Y H:i') ?></td>
                        <td>
                            <a href="order_details.php?order_id=<?= htmlspecialchars($order['order_id']) ?>" 
                               style="color:#007bff; text-decoration:none;">ดูรายละเอียด</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
        <div class="pagination" style="display:flex; justify-content:center; align-items:center; gap:8px; margin-top:20px;">
            <?php
            // สร้าง base URL สำหรับ pagination
            $base_pagination_url = '?';
            if (!empty($search_query)) $base_pagination_url .= '&search=' . urlencode($search_query);
            if (!empty($filter_status)) $base_pagination_url .= '&status=' . urlencode($filter_status);

            // แสดงปุ่ม Previous
            if ($current_page > 1): ?>
                <a href="<?= htmlspecialchars($base_pagination_url . '&page=' . ($current_page - 1)) ?>" 
                   style="padding:8px 12px; border:1px solid #ccc; border-radius:6px; text-decoration:none; color:#333;">&laquo; ก่อนหน้า</a>
            <?php endif;

            // แสดง Page numbers
            for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="<?= htmlspecialchars($base_pagination_url . '&page=' . $i) ?>" 
                   style="padding:8px 12px; border:1px solid <?= ($i === $current_page) ? '#007bff' : '#ccc' ?>; border-radius:6px; text-decoration:none; 
                          color:<?= ($i === $current_page) ? 'white; background:#007bff;' : '#333;' ?>;">
                    <?= $i ?>
                </a>
            <?php endfor;

            // แสดงปุ่ม Next
            if ($current_page < $total_pages): ?>
                <a href="<?= htmlspecialchars($base_pagination_url . '&page=' . ($current_page + 1)) ?>" 
                   style="padding:8px 12px; border:1px solid #ccc; border-radius:6px; text-decoration:none; color:#333;">ถัดไป &raquo;</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>