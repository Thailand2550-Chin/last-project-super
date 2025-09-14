<?php
include("connect.php");
date_default_timezone_set('Asia/Bangkok'); // ตั้งเวลาเป็นไทย
$alert = "";  // ตัวแปรที่ใช้เก็บสถานะผลลัพธ์
date_default_timezone_set('Asia/Bangkok'); // ตั้งเวลาเป็นไทย
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // รับข้อมูลจากฟอร์ม
    $firstname = $connect->real_escape_string($_POST['firstname']);
    $lastname = $connect->real_escape_string($_POST['lastname']);
    $gender = $connect->real_escape_string($_POST['gender']);
    $birthdate = $connect->real_escape_string($_POST['birthdate']);
    $email = $connect->real_escape_string($_POST['email']);
    $username = $connect->real_escape_string($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // เข้ารหัสรหัสผ่าน
    $house_number = $connect->real_escape_string($_POST['house_number']);
    $soi = $connect->real_escape_string($_POST['soi']);
    $street = $connect->real_escape_string($_POST['street']);
    $tambon_kwaeng = $connect->real_escape_string($_POST['tambon_kwaeng']);
    $district = $connect->real_escape_string($_POST['district']);
    $province = $connect->real_escape_string($_POST['province']);
    $postal_code = $connect->real_escape_string($_POST['postal_code']);
    $phone = $connect->real_escape_string($_POST['phone']);  // รับข้อมูลเบอร์โทรศัพท์
    $user_id = strtoupper(substr(uniqid('UID', true), 3, 13)); // สร้าง user_id 13 หลัก

    // ค่า default สำหรับคอลัมน์ใหม่
    $type = 'normal';
    $last_login = NULL;
    $last_logout = NULL;

    // ตรวจสอบข้อมูลครบถ้วน
    if (empty($firstname) || empty($lastname) || empty($gender) || empty($birthdate) || empty($email) || empty($username) || empty($password) || empty($soi) || empty($street) || empty($tambon_kwaeng) || empty($district) || empty($province) || empty($postal_code) || empty($phone)) {
        echo "<script>Swal.fire('เกิดข้อผิดพลาด!', 'กรุณากรอกข้อมูลให้ครบทุกช่อง', 'error');</script>";
        exit;
    }

    // ตรวจสอบอีเมลซ้ำ
    $email_check_query = "SELECT * FROM users WHERE email = ?";
    $stmt = $connect->prepare($email_check_query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>Swal.fire('เกิดข้อผิดพลาด!', 'อีเมลนี้ถูกใช้งานแล้ว!', 'error');</script>";
        $stmt->close();
        exit;
    }

    // INSERT ข้อมูลลงฐานข้อมูล
    $sql = $connect->prepare("
        INSERT INTO users (
            firstname, lastname, gender, birthdate, email,
            username, password, house_number, soi, street,
            tambon_kwaeng, district, province, postal_code,
            phone, user_id, type, last_login, last_logout
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    // bind_param: ใช้ 's' สำหรับ string และ 'NULL' สำหรับ DATETIME
    $sql->bind_param(
        "sssssssssssssssssss",
        $firstname, $lastname, $gender, $birthdate, $email,
        $username, $password, $house_number, $soi, $street,
        $tambon_kwaeng, $district, $province, $postal_code,
        $phone, $user_id, $type, $last_login, $last_logout
    );

    if ($sql->execute()) {
        $alert = "success";
    } else {
        $alert = "error";
    }

    $sql->close();
    $stmt->close();
    $connect->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css">
    <link rel="stylesheet" href="../shop/sign-up.css?v=<?php echo time(); ?>">
    <link rel="icon" href="../shop/img/logo-real.png">
    <title>หน้าสร้างบัญชี</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <header class="header-main">
        <img src="../shop/img/logo-real.png" width="100px" height="100px" onclick="window.location.href='index.php'">
        <h1 style="margin:auto 25px auto 0;">หน้าสร้างบัญชี</h1>
    </header>
    <nav class="container">
        <div class="container-input">
            <form action="sign-up.php" method="POST">
                <h3>สร้างบัญชีผู้ใช้</h3>
                <h4>● ข้อมูลทั่วไป</h4>
                <label for="firstname">ชื่อจริง:</label>
                <input type="text" id="firstname" name="firstname" placeholder="ชื่อจริง(ไม่มีคำนำหน้า)" required><br><br>

                <label for="lastname">นามสกุล:</label>
                <input type="text" id="lastname" name="lastname" placeholder="นามสกุล" required><br><br>

                <label for="gender">เพศ:</label>
                <select id="gender" name="gender" required>
                    <option value="">---เลือกเพศ---</option>
                    <option value="ชาย">ชาย</option>
                    <option value="หญิง">หญิง</option>
                    <option value="อื่นๆ">อื่นๆ</option>
                </select><br><br>

                <label for="birthdate">วันเกิด:</label>
                <input type="date" id="birthdate" name="birthdate" required><br><br>

                <label for="phone">เบอร์โทรศัพท์:</label>
                <input type="text" id="phone" name="phone" placeholder="xxxxxxxxxx" required><br><br>

                <label for="email">อีเมล:</label>
                <input type="email" id="email" name="email" placeholder="อีเมลของคุณ" required><br><br>

                <label for="username">ชื่อผู้ใช้:</label>
                <input type="text" id="username" name="username" placeholder="ชื่อผู้ใช้" required><br><br>

                <label for="password">รหัสผ่าน:</label>
                <input type="password" id="password" name="password" placeholder="รหัสผ่าน" required><br><br>

                <h4>● ข้อมูลที่อยู่</h4>
                <label for="house_number">บ้านเลขที่:</label>
                <input type="text" id="house_number" name="house_number" placeholder="บ้านเลขที่ของคุณ"><br><br>

                <label for="soi">ซอย:</label>
                <input type="text" id="soi" name="soi" placeholder="ซอยที่คุณอยู่" required><br><br>

                <label for="street">ถนน:</label>
                <input type="text" id="street" name="street" placeholder="ถนนที่คุณอยู่" required><br><br>

                <label for="tambon_kwaeng">ตำบล/แขวง:</label>
                <input type="text" id="tambon_kwaeng" name="tambon_kwaeng" placeholder="ตำบล/แขวง ที่คุณอยู่" required><br><br>

                <label for="district">อำเภอ/เขต:</label>
                <input type="text" id="district" name="district" placeholder="อำเภอ/เขต ที่คุณอยู่" required><br><br>

                <label for="province">จังหวัด:</label>
                <select id="province" name="province" required>
                    <option value="">--- เลือกจังหวัดที่คุณอยู่ ---</option>
                    <option value="กรุงเทพมหานคร">กรุงเทพมหานคร</option>
                    <option value="กระบี่">กระบี่</option>
                    <option value="กาญจนบุรี">กาญจนบุรี</option>
                    <option value="ขอนแก่น">ขอนแก่น</option>
                    <option value="จันทบุรี">จันทบุรี</option>
                    <option value="ฉะเชิงเทรา">ฉะเชิงเทรา</option>
                    <option value="ชลบุรี">ชลบุรี</option>
                    <option value="ชัยนาท">ชัยนาท</option>
                    <option value="ชัยภูมิ">ชัยภูมิ</option>
                    <option value="ชุมพร">ชุมพร</option>
                    <option value="เชียงราย">เชียงราย</option>
                    <option value="เชียงใหม่">เชียงใหม่</option>
                    <option value="ตรัง">ตรัง</option>
                    <option value="ตราด">ตราด</option>
                    <option value="ตาก">ตาก</option>
                    <option value="นครนายก">นครนายก</option>
                    <option value="นครปฐม">นครปฐม</option>
                    <option value="นครราชสีมา">นครราชสีมา</option>
                    <option value="นครศรีธรรมราช">นครศรีธรรมราช</option>
                    <option value="นนทบุรี">นนทบุรี</option>
                    <option value="นราธิวาส">นราธิวาส</option>
                    <option value="น่าน">น่าน</option>
                    <option value="บึงกาฬ">บึงกาฬ</option>
                    <option value="บุรีรัมย์">บุรีรัมย์</option>
                    <option value="ประจวบคีรีขันธ์">ประจวบคีรีขันธ์</option>
                    <option value="ปทุมธานี">ปทุมธานี</option>
                    <option value="ปัตตานี">ปัตตานี</option>
                    <option value="พะเยา">พะเยา</option>
                    <option value="พังงา">พังงา</option>
                    <option value="พัทลุง">พัทลุง</option>
                    <option value="ภูเก็ต">ภูเก็ต</option>
                    <option value="มหาสารคาม">มหาสารคาม</option>
                    <option value="มุกดาหาร">มุกดาหาร</option>
                    <option value="ยะลา">ยะลา</option>
                    <option value="ยโสธร">ยโสธร</option>
                    <option value="ร้อยเอ็ด">ร้อยเอ็ด</option>
                    <option value="ระนอง">ระนอง</option>
                    <option value="ระยอง">ระยอง</option>
                    <option value="ราชบุรี">ราชบุรี</option>
                    <option value="ลพบุรี">ลพบุรี</option>
                    <option value="ลำปาง">ลำปาง</option>
                    <option value="ลำพูน">ลำพูน</option>
                    <option value="เลย">เลย</option>
                    <option value="ศรีสะเกษ">ศรีสะเกษ</option>
                    <option value="สกลนคร">สกลนคร</option>
                    <option value="สงขลา">สงขลา</option>
                    <option value="สมุทรปราการ">สมุทรปราการ</option>
                    <option value="สมุทรสาคร">สมุทรสาคร</option>
                    <option value="สมุทรสงคราม">สมุทรสงคราม</option>
                    <option value="สระแก้ว">สระแก้ว</option>
                    <option value="สระบุรี">สระบุรี</option>
                    <option value="สิงห์บุรี">สิงห์บุรี</option>
                    <option value="สุพรรณบุรี">สุพรรณบุรี</option>
                    <option value="สุราษฎร์ธานี">สุราษฎร์ธานี</option>
                    <option value="สุรินทร์">สุรินทร์</option>
                    <option value="สตูล">สตูล</option>
                    <option value="หนองคาย">หนองคาย</option>
                    <option value="หนองบัวลำภู">หนองบัวลำภู</option>
                    <option value="อ่างทอง">อ่างทอง</option>
                    <option value="อำนาจเจริญ">อำนาจเจริญ</option>
                    <option value="อุดรธานี">อุดรธานี</option>
                    <option value="อุตรดิตถ์">อุตรดิตถ์</option>
                    <option value="อุบลราชธานี">อุบลราชธานี</option>
                    <option value="กำแพงเพชร">กำแพงเพชร</option>
                    <option value="แม่ฮ่องสอน">แม่ฮ่องสอน</option>
                    <option value="นครพนม">นครพนม</option>
                    <option value="ปราจีนบุรี">ปราจีนบุรี</option>
                    <option value="พิษณุโลก">พิษณุโลก</option>
                    <option value="พิจิตร">พิจิตร</option>
                    <option value="เพชรบูรณ์">เพชรบูรณ์</option>
                    <option value="แพร่">แพร่</option>
                    <option value="พะเยา">พะเยา</option>
                    <option value="ราชบุรี">ราชบุรี</option>
                    <option value="สตูล">สตูล</option>
                    <option value="สุราษฎร์ธานี">สุราษฎร์ธานี</option>
                    <option value="ระยอง">ระยอง</option>
                    <option value="สระบุรี">สระบุรี</option>
                </select><br>       
                
                <label for="postal_code" style="margin-top: 10px;">รหัสไปรษณีย์:</label>
                <input type="text" id="postal_code" name="postal_code" placeholder="รหัสไปรษณีย์" required><br><br>

                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                <p></p>
                <button type="submit">สร้างบัญชี</button>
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
                title: 'สร้างบัญชีสำเร็จ',
                text: 'คุณสามารถเข้าสู่ระบบได้แล้ว',
                confirmButtonText: 'ตกลง'
            }).then(() => {
                window.location.href = 'sign-in.php';
            });
        </script>
    <?php elseif ($alert == "error"): ?>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด!',
                text: 'ไม่สามารถสร้างบัญชีได้ กรุณาลองใหม่!',
                confirmButtonText: 'ตกลง'
            });
        </script>
    <?php endif; ?>
</body>
</html>