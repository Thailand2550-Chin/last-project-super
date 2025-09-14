<?php
$product_id = $_GET['product_id'] ?? 'N/A';
$variant_id = $_GET['variant_id'] ?? 'N/A';
$quantity = $_GET['quantity'] ?? 'N/A';

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>หน้าสั่งซื้อสินค้า</title>
</head>
<body>
    <h1>หน้าสั่งซื้อสินค้า</h1>
    <p>คุณกำลังจะสั่งซื้อสินค้า:</p>
    <ul>
        <li>Product ID: <?php echo htmlspecialchars($product_id); ?></li>
        <li>Variant ID: <?php echo htmlspecialchars($variant_id); ?></li>
        <li>จำนวน: <?php echo htmlspecialchars($quantity); ?></li>
    </ul>
    
    </body>
</html>