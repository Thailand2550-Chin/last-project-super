<?php
declare(strict_types=1);
session_start();
require_once __DIR__.'/../connect.php';
header('Content-Type: application/json; charset=utf-8');

$uid = $_SESSION['user_id'] ?? null;
$excludeSelf = isset($_GET['exclude_self']) && $uid;

$sql = "SELECT
          p.product_id, p.name, p.category, p.price, p.main_image_url,
          p.seller_user_id,                                   -- ★ ส่งฟิลด์นี้ออกไปด้วย
          COALESCE(SUM(oi.qty),0) AS sold_qty
        FROM products p
        LEFT JOIN order_items oi ON oi.product_id = p.product_id
        WHERE p.status='active' AND p.deleted_at IS NULL";

if ($excludeSelf) $sql .= " AND p.seller_user_id <> ?";

$sql .= " GROUP BY p.product_id
          ORDER BY p.updated_at DESC
          LIMIT 40";

$stmt = $connect->prepare($sql);
if ($excludeSelf) $stmt->bind_param('s', $uid);
$stmt->execute();
$res = $stmt->get_result();

$items = [];
while ($row = $res->fetch_assoc()) $items[] = $row;
$stmt->close();

echo json_encode(['ok'=>true, 'items'=>$items], JSON_UNESCAPED_UNICODE);
?>