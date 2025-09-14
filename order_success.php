<?php
// order_success.php

session_start();
// ไม่ต้อง require connect.php ถ้าไม่ได้ดึงข้อมูลเพิ่มเติม
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 'ไม่ระบุ';
$message = $_SESSION['success_message'] ?? "การสั่งซื้อของคุณสำเร็จแล้ว และกำลังรอการตรวจสอบจากผู้ขาย";
unset($_SESSION['success_message']); // ล้างข้อความหลังจากแสดงแล้ว
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สั่งซื้อสำเร็จ</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="../shop/img/logo-real.png">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f4f7f6;
            margin: 0;
            color: #333;
        }
        .success-container {
            background-color: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
            animation: fadeIn 0.8s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .success-icon {
            color: #28a745;
            font-size: 80px;
            margin-bottom: 25px;
            animation: bounceIn 0.8s ease-out;
        }
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.1); opacity: 1; }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); }
        }
        h1 {
            color: #28a745;
            font-size: 2.2em;
            margin-bottom: 15px;
        }
        p {
            font-size: 1.1em;
            line-height: 1.6;
            margin-bottom: 25px;
        }
        .order-details {
            font-size: 1em;
            color: #666;
            margin-top: 15px;
        }
        .btn-back {
            background-color: #007bff;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            cursor: pointer;
            transition: background-color 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
        .btn-back:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <h1>สั่งซื้อสำเร็จ!</h1>
        <p><?php echo htmlspecialchars($message); ?></p>
        <p class="order-details">หมายเลขออเดอร์: #<?php echo htmlspecialchars($order_id); ?></p>
        <a href="screen_user_setting/orders.php" class="btn-back">ดูประวัติการสั่งซื้อ</a>
        <a href="index.php" class="btn-back" style="background-color: #6c757d; margin-left: 10px;">กลับหน้าหลัก</a>
    </div>
</body>
</html>