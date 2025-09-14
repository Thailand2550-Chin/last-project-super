<?php
// /shop/sales_api/orders.php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../connect.php';
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Bangkok');

function j($ok, $msg = '', $extra = []) {
  // คืนทั้ง ok และ success เพื่อความเข้ากันได้
  echo json_encode(['ok'=>$ok, 'success'=>$ok, 'message'=>$msg] + $extra, JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($_SESSION['user_id'])) j(false, 'unauthorized');
$seller_user_id = (string)$_SESSION['user_id'];

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'update_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $order_id   = (int)($_POST['order_id'] ?? 0);
  $new_status = trim((string)($_POST['new_status'] ?? ''));

  $allowed = ['pending','pending_payment_confirmation','processing','shipped','delivered','completed','cancelled','refunded'];
  if ($order_id <= 0 || !in_array($new_status, $allowed, true)) j(false, 'bad_input');

  // ตรวจว่าออเดอร์เป็นของร้านเรา
  $stmt = $connect->prepare("SELECT status FROM orders WHERE order_id = ? AND seller_user_id = ? LIMIT 1");
  $stmt->bind_param('is', $order_id, $seller_user_id);
  $stmt->execute();
  $res = $stmt->get_result();
  if (!$row = $res->fetch_assoc()) { $stmt->close(); j(false, 'not_found_or_forbidden'); }
  $current = (string)($row['status'] ?? '');
  $stmt->close();

  // ถ้าสถานะใหม่ตรงกับของเดิม ก็ถือว่าสำเร็จ (idempotent)
  if ($new_status === $current) {
    j(true, 'updated', ['order_id'=>$order_id, 'new_status'=>$new_status]);
  }

  // อัปเดตจริง
  $stmt = $connect->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE order_id = ? AND seller_user_id = ?");
  $stmt->bind_param('sis', $new_status, $order_id, $seller_user_id);
  if (!$stmt->execute() || $stmt->affected_rows < 1) { $stmt->close(); j(false, 'update_failed'); }
  $stmt->close();

  j(true, 'updated', ['order_id'=>$order_id, 'new_status'=>$new_status]);
}

j(false, 'unknown_action');