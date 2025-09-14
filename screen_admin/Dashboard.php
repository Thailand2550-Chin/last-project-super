<?php
session_name('SHOP_ADMINSESSID');
session_start();
require_once __DIR__ . '/../connect.php';

// ===== Auth: ต้องเป็นแอดมินที่ล็อกอินผ่านหน้า admin เท่านั้น =====
if (empty($_SESSION['admin_user_name'])) {
  echo "<p style='padding:12px;color:#b91c1c;background:#fff5f5;border:1px solid #f4c7c7;border-radius:8px;font-family:system-ui;'>โปรดเข้าสู่ระบบแอดมินก่อน</p>";
  exit;
}
$admin = $_SESSION['admin_user_name'];
$low_stock_products = 0;

// ===== สรุปข้อมูลจาก DB =====
$total_users       = $connect->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;
$total_orders      = $connect->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'] ?? 0;
$total_sales       = $connect->query("SELECT SUM(total_amount) AS s FROM orders")->fetch_assoc()['s'] ?? 0;
$total_products    = $connect->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'] ?? 0;
$total_admins      = $connect->query("SELECT COUNT(*) AS c FROM admin_user")->fetch_assoc()['c'] ?? 0;
$pending_orders    = $connect->query("SELECT COUNT(*) AS c FROM orders WHERE status='pending'")->fetch_assoc()['c'] ?? 0;
$completed_orders  = $connect->query("SELECT COUNT(*) AS c FROM orders WHERE status='completed'")->fetch_assoc()['c'] ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <style>
    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      background: #fef6f5;
    }

    .dashboard-wrapper {
  font-family: 'Segoe UI', Arial, sans-serif;
  margin: 20px;
}

.dashboard-wrapper .cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  max-width: 1200px;
  margin: 0 auto;
}

.dashboard-wrapper .card {
  background: #fff;
  padding: 30px 20px;
  border-radius: 16px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.12);
  text-align: center;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.dashboard-wrapper .card:hover {
  transform: translateY(-5px);
  box-shadow: 0 12px 25px rgba(0,0,0,0.18);
}

.dashboard-wrapper .card h2 { font-size: 36px; color: #1a202c; }
.dashboard-wrapper .card p  { font-size: 16px; color: #555; letter-spacing: 0.5px; }

/* สีการ์ดเฉพาะ */
.dashboard-wrapper .users { border-top: 6px solid #3498db; }
.dashboard-wrapper .orders { border-top: 6px solid #e67e22; }
/* เพิ่มสีอื่น ๆ ตามเดิม */
  </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <h1>Welcome, <?php echo htmlspecialchars($admin); ?>!</h1>
        <div class="cards">
    <div class="card">
      <h2><?php echo $total_users; ?></h2>
      <p>Users</p>
    </div>
    <div class="card">
      <h2><?php echo $total_orders; ?></h2>
      <p>Orders</p>
    </div>
    <div class="card">
      <h2><?php echo number_format($total_sales,2); ?></h2>
      <p>Total Sales</p>
    </div>
    <div class="card">
      <h2><?php echo $total_products; ?></h2>
      <p>Products</p>
    </div>
    <div class="card">
      <h2><?php echo $total_admins; ?></h2>
      <p>Admins</p>
    </div>
    <div class="card">
      <h2><?php echo $pending_orders; ?></h2>
      <p>Pending Orders</p>
    </div>
    <div class="card">
      <h2><?php echo $completed_orders; ?></h2>
      <p>Completed Orders</p>
    </div>
    <div class="card">
      <h2><?php echo $low_stock_products; ?></h2>
      <p>Low Stock Products (&lt;5)</p>
    </div>
  </div>
    </div>
</body>
</html>
