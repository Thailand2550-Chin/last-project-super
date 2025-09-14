<?php
session_name('SHOP_ADMINSESSID');
session_start();
require_once __DIR__ . '/connect.php';
date_default_timezone_set('Asia/Bangkok');

// ถ้ายังไม่ได้ตั้งค่า ADMIN_REG_KEY ใน connect.php ให้กำหนดไว้แบบนี้ (ชั่วคราว)
// if (!defined('ADMIN_REG_KEY')) define('ADMIN_REG_KEY', '1234567890123');

// ถ้าเข้าสู่ระบบอยู่แล้ว → ไปหน้า admin
if (!empty($_SESSION['admin_user_name'])) {
    header('Location: admin.php');
    exit();
}

$error = null;
$success = null;
$activeTab = 'login'; // login | register

function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'register') {
        $activeTab = 'register';

        $user_name = trim($_POST['user_name'] ?? '');
        $password  = $_POST['password'] ?? '';
        $key_admin = trim($_POST['key_admin'] ?? '');

        // ตรวจความถูกต้องเบื้องต้น
        $errs = [];
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $user_name)) {
            $errs[] = 'ชื่อผู้ใช้ต้องเป็น a-z, 0-9, จุด, ขีดล่าง, ขีดกลาง 3–50 ตัวอักษร';
        }
        if (strlen($password) < 8) {
            $errs[] = 'รหัสผ่านอย่างน้อย 8 ตัวอักษร';
        }
        if (mb_strlen($key_admin, 'UTF-8') !== 13) {
            $errs[] = 'key_admin ต้องยาว 13 ตัวอักษร (รับตัวอักษร, ตัวเลข, อักขระพิเศษ)';
        }
        $serverKey = defined('ADMIN_REG_KEY') ? ADMIN_REG_KEY : null;
        if (!$serverKey) {
            $errs[] = 'ยังไม่ได้ตั้งค่า ADMIN_REG_KEY ใน connect.php';
        } elseif ($key_admin !== $serverKey) {
            $errs[] = 'key_admin ไม่ถูกต้อง';
        }

        if (!$errs) {
            // ตรวจซ้ำว่ามีชื่อผู้ใช้อยู่แล้วหรือไม่
            $stmt = $connect->prepare("SELECT 1 FROM admin_user WHERE user_name=? LIMIT 1");
            $stmt->bind_param("s", $user_name);
            $stmt->execute();
            $exists = (bool)$stmt->get_result()->fetch_row();
            $stmt->close();

            if ($exists) {
                $errs[] = 'มีชื่อผู้ใช้นี้อยู่แล้ว';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $connect->prepare("INSERT INTO admin_user (user_name, password_hash, is_active, created_at) VALUES (?, ?, 1, NOW())");
                $stmt->bind_param("ss", $user_name, $hash);
                if ($stmt->execute()) {
                    $success = 'สร้างบัญชีแอดมินสำเร็จ! กรุณาล็อกอิน';
                    $activeTab = 'login';
                } else {
                    $errs[] = 'ไม่สามารถบันทึกผู้ใช้ใหม่ได้';
                }
                $stmt->close();
            }
        }

        if ($errs) $error = implode('<br>', array_map('h', $errs));

    } elseif ($action === 'login') {
        $activeTab = 'login';

        $user_name = trim($_POST['user_name'] ?? '');
        $password  = $_POST['password'] ?? '';

        if ($user_name === '' || $password === '') {
            $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
        } else {
            $stmt = $connect->prepare("SELECT user_name, password_hash, is_active FROM admin_user WHERE user_name=? LIMIT 1");
            $stmt->bind_param("s", $user_name);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row || !$row['is_active']) {
                $error = 'ไม่พบผู้ใช้ หรือบัญชีถูกปิดการใช้งาน';
            } elseif (!password_verify($password, $row['password_hash'])) {
                $error = 'รหัสผ่านไม่ถูกต้อง';
            } else {
                session_regenerate_id(true);
                $_SESSION['admin_user_name'] = $row['user_name'];

                $stmt = $connect->prepare("UPDATE admin_user SET last_login = NOW() WHERE user_name = ?");
                $stmt->bind_param("s", $row['user_name']);
                $stmt->execute();
                $stmt->close();

                header('Location: admin.php');
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>เข้าสู่ระบบ / สมัครแอดมิน</title>

<!-- ธีม Matrix/Hacker -->
<link rel="stylesheet" href="sign_and_login_admin.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<canvas id="matrix-bg"></canvas>

</head>
<body>
  <!-- พื้นหลัง Matrix (ต้องมาก่อนสคริปต์) -->
  <div class="bg-noise"></div>

  <div class="wrap">
    <div class="tabs">
      <div class="tab <?php echo $activeTab==='login'?'active':''; ?>" data-tab="login"><i class="fa-solid fa-right-to-bracket"></i> เข้าสู่ระบบ</div>
      <div class="tab <?php echo $activeTab==='register'?'active':''; ?>" data-tab="register"><i class="fa-solid fa-user-plus"></i> สร้างบัญชีแอดมิน</div>
    </div>
    <div class="content">
      <?php if ($error): ?>
        <div class="msg err"><?php echo $error; ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="msg ok"><?php echo h($success); ?></div>
      <?php endif; ?>

      <!-- ฟอร์มเข้าสู่ระบบ -->
      <form id="form-login" method="post" style="<?php echo $activeTab==='login'?'':'display:none'; ?>">
        <input type="hidden" name="action" value="login">
        <div class="field">
          <label for="login_user_name">ชื่อผู้ใช้</label>
          <input type="text" id="login_user_name" name="user_name" autocomplete="username" required>
        </div>
        <div class="field">
          <label for="login_password">รหัสผ่าน</label>
          <input type="password" id="login_password" name="password" autocomplete="current-password" required>
        </div>
        <button class="btn" type="submit">เข้าสู่ระบบ</button>
      </form>

      <!-- ฟอร์มสมัครแอดมิน -->
      <form id="form-register" method="post" style="<?php echo $activeTab==='register'?'':'display:none'; ?>">
        <input type="hidden" name="action" value="register">
        <div class="field">
          <label for="reg_user_name">ชื่อผู้ใช้ (3–50 ตัวอักษร | a-z,0-9, . _ -)</label>
          <input type="text" id="reg_user_name" name="user_name" maxlength="50" required>
        </div>
        <div class="two">
          <div class="field">
            <label for="reg_password">รหัสผ่าน (อย่างน้อย 8)</label>
            <input type="password" id="reg_password" name="password" minlength="8" required>
          </div>
          <div class="field">
            <label for="reg_key_admin">key_admin (13 หลัก)</label>
            <input type="text" id="reg_key_admin" name="key_admin" pattern=".{13}" maxlength="13" required>
            <div class="hint">ต้องทราบรหัสนี้ล่วงหน้า จึงจะสมัครได้</div>
          </div>
        </div>
        <button class="btn" type="submit">สร้างบัญชีแอดมิน</button>
      </form>
    </div>
  </div>

<!-- สลับแท็บ -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  const tabs = document.querySelectorAll('.tab');
  const formLogin = document.getElementById('form-login');
  const formRegister = document.getElementById('form-register');
  const wrap = document.querySelector('.wrap');

  function spawnBits(x, y, count=28){
    const chars = ['0','1'];
    for (let i=0; i<count; i++){
      const s = document.createElement('span');
      s.className = 'bit';
      s.textContent = chars[Math.random()*chars.length|0];
      // จุดกำเนิด
      const ox = (x || window.innerWidth/2);
      const oy = (y || window.innerHeight/2);
      s.style.left = (ox + (Math.random()*24 - 12)) + 'px';
      s.style.top  = (oy + (Math.random()*16 - 8)) + 'px';
      // วิถีกระจาย
      const dx = (Math.random()*240 - 120);   // แนวนอน
      const dy = (Math.random()*-200 - 80);   // ขึ้นบน
      s.style.setProperty('--dx', dx+'px');
      s.style.setProperty('--dy', dy+'px');
      document.body.appendChild(s);
      // ลบเมื่อจบแอนิเมชัน
      s.addEventListener('animationend', () => s.remove());
    }
  }

  function show(which, evt){
    // เอฟเฟกต์การสลับ
    wrap.classList.add('switching');
    const cx = evt?.clientX ?? (window.innerWidth/2);
    const cy = evt?.clientY ?? (window.innerHeight/2);
    spawnBits(cx, cy);

    // สลับฟอร์มจริง ๆ เล็กน้อยหลังจากเริ่ม FX
    setTimeout(() => {
      tabs.forEach(x => x.classList.remove('active'));
      if (which==='login') {
        tabs[0].classList.add('active');
        formRegister.style.display = 'none';
        formLogin.style.display = '';
        // เติมคลาสเด้งเข้า
        formLogin.classList.remove('pop-in'); void formLogin.offsetWidth; formLogin.classList.add('pop-in');
      } else {
        tabs[1].classList.add('active');
        formLogin.style.display = 'none';
        formRegister.style.display = '';
        formRegister.classList.remove('pop-in'); void formRegister.offsetWidth; formRegister.classList.add('pop-in');
      }
      // ปิดสถานะ switching หลังครบวงจรเอฟเฟกต์
      setTimeout(()=> wrap.classList.remove('switching'), 520);
    }, 60);
  }

  // bind click
  tabs.forEach(t => {
    t.addEventListener('click', (e) => {
      const which = t.dataset.tab; // 'login' | 'register'
      show(which, e);
    });
  });

  // สถานะเริ่มต้น (ตาม PHP $activeTab)
  const initial = document.querySelector('.tab.active')?.dataset.tab || 'login';
  // ใส่ pop-in ครั้งแรก
  (initial==='login' ? formLogin : formRegister).classList.add('pop-in');
});
</script>
<!-- พื้นหลังตัวเลขเขียวไหล -->
<script>
(function(){
  const canvas = document.getElementById('matrix-bg');
  const ctx = canvas.getContext('2d');

  let w, h, cols, yPos;
  const fontSize = 16;
  const glyphs = "01";

  function resize(){
    w = canvas.width = window.innerWidth;
    h = canvas.height = window.innerHeight;
    cols = Math.floor(w / fontSize);
    yPos = Array(cols).fill(0);
    ctx.font = fontSize + "px 'Share Tech Mono', monospace";
  }
  window.addEventListener('resize', resize);
  resize();

  function draw(){
    // trail fade
    ctx.fillStyle = "rgba(0,0,0,0.08)";
    ctx.fillRect(0,0,w,h);

    ctx.fillStyle = "#00ff88";
    for (let i=0; i<cols; i++){
      const char = glyphs[Math.random() * glyphs.length | 0];
      const x = i * fontSize;
      const y = (yPos[i] + 1) * fontSize;

      // glow
      ctx.shadowColor = "rgba(0,255,136,.6)";
      ctx.shadowBlur = 8;
      ctx.fillText(char, x, y);

      if (y > h && Math.random() > 0.975) yPos[i] = 0;
      else yPos[i]++;
    }
    requestAnimationFrame(draw);
  }
  draw();
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const canvas = document.getElementById('matrix-bg');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');

  // === Matrix เดิมของคุณ ===
  let w, h, cols, yPos;
  const fontSize = 16;
  const glyphs = "01";
  function resize(){
    w = canvas.width = window.innerWidth;
    h = canvas.height = window.innerHeight;
    cols = Math.floor(w / fontSize);
    yPos = Array(cols).fill(0);
    ctx.font = fontSize + "px 'Share Tech Mono', monospace";
  }
  window.addEventListener('resize', resize, { passive:true });
  resize();
  function draw(){
    ctx.fillStyle = "rgba(0,0,0,0.08)";
    ctx.fillRect(0,0,w,h);
    ctx.fillStyle = "#00ff88";
    for (let i=0; i<cols; i++){
      const char = glyphs[Math.random()*glyphs.length|0];
      const x = i * fontSize;
      const y = (yPos[i] + 1) * fontSize;
      ctx.shadowColor = "rgba(0,255,136,.55)";
      ctx.shadowBlur = 8;
      ctx.fillText(char, x, y);
      if (y > h && Math.random() > 0.975) yPos[i] = 0; else yPos[i]++;
    }
    requestAnimationFrame(draw);
  }
  draw();

  // === SUPER GLITCH: สีเพี้ยน + RGB split + scanlines + pixelate ===
  function spawnBits(x, y, count=40){
    const chars = ['0','1'];
    for (let i=0; i<count; i++){
      const el = document.createElement('span');
      el.className = 'bit';
      el.textContent = chars[Math.random()*chars.length|0];
      const ox = x ?? (window.innerWidth/2);
      const oy = y ?? (window.innerHeight/2);
      el.style.left = (ox + (Math.random()*24 - 12)) + 'px';
      el.style.top  = (oy + (Math.random()*16 -  8)) + 'px';
      const dx = (Math.random()*320 - 160);
      const dy = (Math.random()*-260 - 100);
      el.style.setProperty('--dx', dx+'px');
      el.style.setProperty('--dy', dy+'px');
      document.body.appendChild(el);
      el.addEventListener('animationend', () => el.remove());
    }
  }

  function addOverlay(className){
    const el = document.createElement('div');
    el.className = className;
    document.body.appendChild(el);
    el.addEventListener('animationend', () => el.remove());
    return el;
  }

  function triggerGlitch(opts={}){
    // ค่าการสั่น/บิดแบบสุ่ม
    const gx  = (Math.random()*10 - 5).toFixed(1) + 'px';
    const gy  = (Math.random()* 6 - 3).toFixed(1) + 'px';
    const gsx = (Math.random()* 3 - 1.5).toFixed(1) + 'deg';
    const gsy = (Math.random()* 2 - 1.0).toFixed(1) + 'deg';
    canvas.style.setProperty('--gx', gx);
    canvas.style.setProperty('--gy', gy);
    canvas.style.setProperty('--gsx', gsx);
    canvas.style.setProperty('--gsy', gsy);

    // เปิดโหมดสีเพี้ยน + pixelate เล็กน้อย
    canvas.classList.add('is-glitch');
    if (Math.random() > 0.5) canvas.classList.add('pixelate');

    // สแกนไลน์ + RGB split + flash
    addOverlay('glitch-bars');
    addOverlay('rgb-chroma');
    addOverlay('glitch-flash');

    // อนุภาค 0/1 แตกกระจายจากกลางจอ
    spawnBits(window.innerWidth/2, window.innerHeight/2, 36);

    // เขย่าการ์ดหลักให้อลังการ (ถ้ามี)
    const wrap = document.querySelector('.wrap');
    wrap && wrap.classList.add('switching');

    // ปิดเอฟเฟกต์ชั่วคราว
    setTimeout(()=>{
      canvas.classList.remove('is-glitch','pixelate');
      wrap && wrap.classList.remove('switching');
    }, 420);
  }

  // สุ่มเรียก glitch: ปกติ 1.2–4.2s, บางที “เมก้า” ถี่ติดๆ กัน
  (function schedule(){
    const base = 1200 + Math.random()*3000;
    setTimeout(()=>{
      triggerGlitch();
      // โอกาส 30% ยิงซ้ำอีก 1–2 ครั้งแบบรัว ๆ
      if (Math.random() < 0.3){
        setTimeout(triggerGlitch, 160 + Math.random()*140);
        if (Math.random() < 0.5) setTimeout(triggerGlitch, 320 + Math.random()*160);
      }
      schedule();
    }, base);
  })();
});
</script>
</body>
</html>