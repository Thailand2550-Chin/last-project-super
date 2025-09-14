<?php
session_start();
require_once 'connect.php';

$cat = $_GET['cat'] ?? '';
$categories = [
    'beauty' => 'ความงามเเละของใช้ส่วนตัว',
    'electronics' => 'เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์',
    'home' => 'บ้าน & ของตกแต่ง',
    'food' => 'อาหาร & เครื่องดื่ม',
    'sport' => 'กีฬา & กิจกรรมกลางแจ้ง',
    'toy' => 'เด็ก & ของเล่น',
    'book' => 'หนังสือ & ความบันเทิง',
    'pet' => 'สัตว์เลี้ยง',
    'car' => 'ยานยนต์ & อุปกรณ์เสริม',
    'health' => 'ผลิตภัณฑ์เพื่อสุขภาพ',
    'game' => 'เกม & อุปกรณ์เสริม',
    'mother' => 'สินค้าแม่ & เด็ก',
    'other' => 'สินค้าประเภทอื่น ๆ',
    'sale' => 'สินค้าลดราคาพิเศษ'
];

$title = $categories[$cat] ?? 'ไม่พบหมวดหมู่';

$products = [];
if (isset($categories[$cat])) {
    $stmt = $connect->prepare("SELECT * FROM products WHERE category = ? AND status='active' AND deleted_at IS NULL");
    $stmt->bind_param("s", $categories[$cat]);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    $stmt->close();
}
$connect->close();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($title); ?></title>
    <link rel="stylesheet" href="index.css?v=<?php echo time(); ?>">
</head>
<body>
    <h1><?php echo htmlspecialchars($title); ?></h1>
    <div class="product-list">
        <?php if (empty($products)): ?>
            <p>ไม่มีสินค้าในหมวดหมู่นี้</p>
        <?php else: ?>
            <?php foreach ($products as $p): ?>
                <div class="product-card" onclick="window.location.href='product_detail.php?id=<?php echo $p['product_id']; ?>'">
                    <img src="<?php echo htmlspecialchars($p['main_image_url']); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                    <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                    <p>ราคา: ฿<?php echo number_format($p['price'], 2); ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>