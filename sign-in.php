<?php
include("connect.php");

$alert = "";  // ตัวแปรที่ใช้เก็บสถานะผลลัพธ์
date_default_timezone_set('Asia/Bangkok'); // ตั้งเวลาเป็นไทย
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับข้อมูลจากฟอร์ม
    $username = $connect->real_escape_string($_POST['username_account']);
    $password = $_POST['password_account'];  // รหัสผ่านที่ผู้ใช้กรอก

    // ตรวจสอบว่า username และ password ไม่ว่าง
    if (empty($username) || empty($password)) {
        $alert = "error";  // กรอกข้อมูลไม่ครบ
    } else {
        // ตรวจสอบว่าชื่อผู้ใช้มีอยู่ในฐานข้อมูลหรือไม่
        $sql = "SELECT * FROM users WHERE username = ?";
        $stmt = $connect->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // ถ้ามีชื่อผู้ใช้นี้ในฐานข้อมูล
            $user = $result->fetch_assoc();  // ดึงข้อมูลของผู้ใช้

            // เปรียบเทียบรหัสผ่าน
            if (password_verify($password, $user['password'])) {
                // เริ่ม session
                session_start();
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['type'] = $user['type']; // เก็บประเภทผู้ใช้

                // อัปเดต last_login เป็นเวลาปัจจุบัน
                $now = date('Y-m-d H:i:s');
                $update_login = $connect->prepare("UPDATE users SET last_login = ? WHERE user_id = ?");
                $update_login->bind_param("ss", $now, $user['user_id']);
                $update_login->execute();
                $update_login->close();

                $alert = "success"; 
            } else {
                $alert = "error";  // รหัสผ่านไม่ตรง
            }
        } else {
            $alert = "error";  // ไม่พบผู้ใช้
        }
        $stmt->close();
    }

    // ปิดการเชื่อมต่อฐานข้อมูล
    $connect->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">
    <link rel="stylesheet" href="../shop/sign-in.css?v=<?php echo time(); ?>">
    <link rel="icon" href="../shop/img/logo-real.png">
    <title>หน้าลงชื่อเข้าใช้</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <header class="header-main">
        <img src="../shop/img/logo-real.png" width="100px" height="100px" onclick="window.location.href='index.php'">
        <h1 style="margin:auto 25px auto 0;">หน้าลงชื่อเข้าใช้</h1>
    </header>
    <nav class="container">
        <div class="container-img">
            <img src="../shop/img/logo-real.png">
            <h2>เเหล่งช้อปปิ้งออนไลน์ที่ดีที่สุด<br>...ในเอเชียตะวันออกเฉียงใต้</h2>
        </div>
        <div class="container-input">
            <form action="sign-in.php" method="POST" id="loginForm" class="กรอบ">
                <h3 style="font-size: 1.35rem;text-align: center;">ลงชื่อเข้าใช้</h3>
                <label for="username" class="text-input">ชื่อผู้ใช้</label><br>
                <input type="text" id="username" name="username_account" placeholder="ชื่อผู้ใช้" class="box-information" required><br>   
                <label for="password" class="text-input">รหัสผ่าน</label><br>
                <input type="password" id="password" name="password_account" placeholder="รหัสผ่าน" class="box-information" required><br>
                <div class="but-1">
                    <button type="submit" class="submit-but">ลงชื่อเข้าใช้</button>
                    <a href="#" class="password-forget">ลืมรหัสผ่าน?</a>
                </div>
                <nav class="เส้นขั้น">
                    <div class="line-1"><hr style="margin: 30px 0 25px 0;"></div>
                    <div class="text-ขั้น"><p>หรือ</p></div>
                    <div class="line-1"><hr style="margin: 30px 0 25px 0;"></div>
                </nav>
                <nav class="link-account">
                    <div class="account">
                        <button class="in-google"> 
                            <i class="fa-brands fa-google"></i> google
                        </button>
                    </div>
                    <div class="account">
                        <button class="in-facebook">
                            <i class="fa-brands fa-facebook"></i> facebook
                        </button>
                    </div>
                </nav>
                <h4 class="เงื่อนไข">คุณพึ่งเคยเข้ามาใน Pure Q ใช่ไหม<a href="../shop/sign-up.php" class="text-link-sign-up"> สมัครใหม่</a></h4><br>
            </form>
        </div>
    </nav>
    <footer class="main-under">
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">ศูนย์ช่วยเหลือ</h4>
            <li style="margin-top: 10px;" onclick="window.Location.href=''">สั่งซื้อสิ้นค้าอย่างไร</li>
            <li onclick="window.Location.href=''">เริ่มขายสินค้าอย่างไร</li>
            <li onclick="window.Location.href=''">ช่องทางการชำระเงิน</li>
            <li onclick="window.Location.href=''">การคืนสินค้าเเละการคืนเงิน</li>
            <li onclick="window.Location.href=''">การร้องเรียนร้านค้า</li>
            <li onclick="window.Location.href=''">ลืมรหัสผ่าน</li>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">เกี่ยวกับร้านค้า</h4>
            <li style="margin-top: 10px;" onclick="window.Location.href=''">เกี่ยวกับเรา</li>
            <li onclick="window.Location.href=''">นโยบาย</li>
            <li onclick="window.Location.href=''">นโยบายความเป็นส่วนตัว</li>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">วิธีชำระเงิน</h4>
            <img src="../shop/img-bank/kasikorn-bank.jpg" width="100px" height="33.3px" style="border-radius: 5px;margin-top: 10px;">
            <img src="../shop/img-bank/SCB.jpg" width="100px" height="33.3px" style="border-radius: 5px;"><br>
            <img src="../shop/img-bank/ดาวน์โหลด.png" width="100px" height="33.3px" style="border-radius: 5px;">
            <img src="../shop/img-bank/visa-logo-new.jpg" width="100px" height="33.3px" style="border-radius: 5px;"><br>
            <img src="../shop/img-bank/ttb-commercial-logo-hori.jpg" width="100px" height="33.3px" style="border-radius: 5px;"><br>
            <h4 style="font-size: 1.25rem;margin-top: 15px;">บริการจัดส่ง</h4>
            <img src="../shop/img-ขนส่ง/n-12_15116_5e0d6ef39cc92.webp" width="60px" height="30px" style="border-radius: 5px;margin-top: 10px;">
            <img src="../shop/img-ขนส่ง/flash.jpg" width="60px" height="30px" style="border-radius: 5px;"><br>
            <img src="../shop/img-ขนส่ง/jtexpress.jpg" width="60px" height="30px" style="border-radius: 5px;">
            <img src="../shop/img-ขนส่ง/kerry.jpg" width="60px" height="30px" style="border-radius: 5px;"><br>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">ติดตามเรา</h4>
            <li style="margin-top: 10px;" onclick="window.Location.href=''">
                <i class="fa-brands fa-facebook"></i> fackbook
            </li>
            <li style="margin-top: 7px;" onclick="window.Location.href=''">
                <i class="fa-brands fa-instagram"></i> instagram
            </li>
            <li style="margin-top: 7px;" onclick="window.Location.href=''">
                <i class="fa-brands fa-line"></i> line
            </li>
        </div>
        <div class="main-under-topic">
            <h4 style="font-size: 1.25rem;margin-top: 25px;">ดาวน์โหลดเเอปพลิเคชั่น</h4>
            <img src="../shop/img/logo-real.png" width="120px" height="120px" style="margin-top: 10px;">
        </div>
    </footer>
    <footer class="main-under2">
        <hr>
        <h3 style="margin-top: 7px;">© 2025 Pure Q. All Rights Reserved</h3>
    </footer>
    <?php if ($alert == "success"): ?>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'เข้าสู่ระบบสำเร็จ!',
                text: 'ยินดีต้อนรับ, คุณเข้าสู่ระบบสำเร็จ!',
                confirmButtonText: 'ตกลง'
            }).then(() => {
                window.location.href = 'index.php';  // เปลี่ยนหน้าไปยังหน้าหลักหรือ dashboard
            });
        </script>
    <?php elseif ($alert == "error"): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'เข้าสู่ระบบล้มเหลว!',
                text: 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง!',
                confirmButtonText: 'ตกลง'
            });
        </script>
    <?php endif; ?>
</body>
</html>