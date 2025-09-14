<?php
session_name('SHOP_ADMINSESSID');
session_start();
require_once __DIR__ . '/../connect.php';
date_default_timezone_set('Asia/Bangkok');

// ===== Auth: ต้องเป็นแอดมินที่ล็อกอินผ่านหน้า admin เท่านั้น =====
if (empty($_SESSION['admin_user_name'])) {
  echo "<p style='padding:12px;color:#b91c1c;background:#fff5f5;border:1px solid #f4c7c7;border-radius:8px;font-family:system-ui;'>โปรดเข้าสู่ระบบแอดมินก่อน</p>";
  exit;
}
$admin = $_SESSION['admin_user_name'];

// ===== AJAX: approve / reject =====
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
  header('Content-Type: application/json; charset=UTF-8');
  mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
  try {
    $action   = $_POST['action'];
    $sellerId = (int)($_POST['seller_id'] ?? 0);
    if (!$sellerId) throw new Exception('seller_id ไม่ถูกต้อง');

    if ($action === 'approve') {
      // 1) หา user_id ของคำขอนี้
      $stmt = $connect->prepare("SELECT user_id FROM user_seller WHERE seller_id=? LIMIT 1");
      $stmt->bind_param("i", $sellerId);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      $stmt->close();
      if (!$row) throw new Exception('ไม่พบใบสมัคร');

      $uid = $row['user_id'];

      // 2) อัปเดตสถานะคำขอ
      $stmt = $connect->prepare("
        UPDATE user_seller
           SET status='approved',
               approved_by=?,
               approved_at=NOW()
         WHERE seller_id=?
      ");
      $stmt->bind_param("si", $admin, $sellerId);
      $stmt->execute();
      $stmt->close();

      // 3) ให้สิทธิ์ผู้ใช้ (เปลี่ยน type เป็น seller)
      $stmt = $connect->prepare("UPDATE users SET type='seller' WHERE user_id=?");
      $stmt->bind_param("s", $uid);
      $stmt->execute();
      $stmt->close();

      echo json_encode(['status'=>'success']); exit;

    } elseif ($action === 'reject') {
      $remark = trim($_POST['remark'] ?? '');
      $stmt = $connect->prepare("
        UPDATE user_seller
           SET status='rejected',
               admin_remark=?,
               approved_by=?,
               approved_at=NOW()
         WHERE seller_id=?
      ");
      $stmt->bind_param("ssi", $remark, $admin, $sellerId);
      $stmt->execute();
      $stmt->close();

      echo json_encode(['status'=>'success']); exit;

    } else {
      throw new Exception('action ไม่รู้จัก');
    }

  } catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
  }
  exit;
}

// ===== ดึงรายการคำขอ (แสดงในตาราง) =====
$sql = "
  SELECT s.*, u.username
    FROM user_seller s
    LEFT JOIN users u ON u.user_id = s.user_id
   ORDER BY s.created_at DESC, s.seller_id DESC
   LIMIT 500
";
$res = $connect->query($sql);
$rows = [];
while ($r = $res->fetch_assoc()) {
  $rows[] = $r;
}
?>
<style>
/* ===== Seller Applications (scoped) ===== */
.sa * { box-sizing: border-box; }
.sa h2{ margin:0 0 12px; font-size:1.35rem; font-weight:700; color:#111; font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial; }
.sa .sa-toolbar{
  display:flex; align-items:center; justify-content:space-between;
  margin: 0 0 10px; gap:10px; flex-wrap:wrap;
  font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;
}
.sa .sa-hint{ color:#666; font-size:12.5px; }

.sa .sa-table-wrap{
  max-height: 70vh; overflow:auto;
  border:1px solid #eee; border-radius:12px;
  background:#fff; box-shadow: 0 4px 14px rgba(0,0,0,.04) inset;
}
.sa table{ width:100%; border-collapse:separate; border-spacing:0; min-width: 1080px; }
.sa thead th{
  position: sticky; top:0; z-index:1;
  background: linear-gradient(#fafafa, #f4f4f4);
  color:#333; font-weight:700; font-size:13px; letter-spacing:.2px;
  text-align:left; padding:10px 12px; border-bottom:1px solid #e9e9e9;
  font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;
}
.sa tbody td{
  padding:10px 12px; border-bottom:1px solid #f0f0f0; vertical-align:top; color:#222; font-size:14px;
  font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;
}
.sa tbody tr:nth-child(even){ background:#fcfcfc; }
.sa tbody tr:hover{ background:#fff7fb; }

.sa .badge{ padding:3px 8px; border-radius:999px; font-size:12px; font-weight:600; display:inline-block; }
.sa .badge.pending{  background:#fff3cd; color:#7a5a00; border:1px solid #fde8a0; }
.sa .badge.approved{ background:#e7f7ed; color:#136c3c; border:1px solid #b8ebcd; }
.sa .badge.rejected{ background:#fde2e1; color:#8b1c13; border:1px solid #f7b9b6; }

.sa .small{ font-size:12px; color:#666; }

.sa .actions{
  display:flex; gap:6px; flex-wrap:wrap; align-items:center;
}
.sa .sa-btn{
  appearance:none; border:0; border-radius:9px; padding:8px 12px; cursor:pointer;
  font-size:13px; font-weight:600; transition:.18s ease; background:#f4f4f4; color:#222;
  font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;
}
.sa .sa-btn:hover{ transform: translateY(-1px); }
.sa .sa-btn:active{ transform: translateY(0); }

.sa .sa-btn.view{ background:#eef6ff; color:#0b5db7; border:1px solid #cfe4ff; }
.sa .sa-btn.view:hover{ background:#e3f0ff; }
.sa .sa-btn.approve{ background:#e8f7ef; color:#176f44; border:1px solid #bee9d1; }
.sa .sa-btn.approve:hover{ background:#def3e8; }
.sa .sa-btn.reject{ background:#fdeeee; color:#8b1c13; border:1px solid #f6c5c2; }
.sa .sa-btn.reject:hover{ background:#fde5e4; }

/* ---- Empty state ---- */
.sa .sa-empty{
  padding:18px; color:#666; font-size:14px; text-align:center;
  font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;
}

/* ===== Modal (แยก scope ออกจาก .sa) ===== */
.sa-modal { position:fixed; inset:0; z-index:9999; display:none; }
.sa-modal.open,
.sa-modal[aria-hidden="false"] { display:block !important; }
.sa-modal[aria-hidden="true"]  { display:none  !important; }

.sa-modal .sa-backdrop{
  position:absolute; inset:0; background:rgba(0,0,0,.4);
  opacity:0; animation: saFade .18s forwards;
}
.sa-modal .sa-dialog{
  position:absolute; top:50%; left:50%; transform:translate(-50%,-50%) scale(.96);
  width:min(920px, 96vw); max-height:84vh; overflow:auto;
  background:#fff; border-radius:14px; box-shadow:0 18px 60px rgba(0,0,0,.2);
  padding:18px; animation: saPop .2s forwards;
  font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Arial;
}
.sa-modal .sa-dialog h3{ margin:0 0 10px; font-size:1.2rem; }
.sa-modal .sa-close{
  position:absolute; top:8px; right:10px; font-size:26px; line-height:1;
  background:transparent; border:0; cursor:pointer; color:#555;
}
.sa-modal .sa-meta{
  display:grid; grid-template-columns:repeat(2,1fr); gap:12px; margin-top:10px;
}
.sa-modal .sa-field{ background:#fafafa; border:1px solid #eee; border-radius:10px; padding:10px; }
.sa-modal .sa-label{ font-size:12px; color:#666; margin-bottom:4px; }
.sa-modal .sa-value{ font-weight:600; color:#111; word-break:break-word; }

@media (max-width: 680px){
  .sa-modal .sa-meta{ grid-template-columns:1fr; }
}

@keyframes saPop{ to{ transform:translate(-50%,-50%) scale(1);} }
@keyframes saFade{ to{ opacity:1; } }
/* ========= Responsive Columns (ซ่อนคอลัมน์ตามขนาดหน้าจอ) ========= */
/* อ้างอิง index ของคอลัมน์จากตารางปัจจุบัน:
   1:สถานะ 2:ชื่อ 3:ชื่อผู้ใช้ 4:user_id 5:ประเภทบัญชี 6:หมวด 7:ธนาคาร
   8:เลขบัญชี 9:ปชช. 10:สมัครเมื่อ 11:การจัดการ
*/

/* ≤ 1400px: เริ่มตัดคอลัมน์ที่ “อธิบายมาก” ออกก่อน */
@media (max-width: 1400px){
  .sa thead th:nth-child(6),
  .sa tbody td:nth-child(6),   /* หมวดสินค้าที่สนใจ */
  .sa thead th:nth-child(7),
  .sa tbody td:nth-child(7) {  /* ธนาคาร */
    display: none;
  }
}

/* ≤ 1200px: ตัดเลขปชช. (แสดงใน Modal แทน) + ประเภทบัญชี */
@media (max-width: 1200px){
  .sa thead th:nth-child(9),
  .sa tbody td:nth-child(9),   /* เลขบัตร ปชช. */
  .sa thead th:nth-child(5),
  .sa tbody td:nth-child(5) {  /* ประเภทบัญชี */
    display: none;
  }
}

/* ≤ 992px: ย่อรายละเอียดลงอีก—ซ่อนเลขบัญชี + สมัครเมื่อ */
@media (max-width: 992px){
  .sa thead th:nth-child(8),
  .sa tbody td:nth-child(8),   /* เลขบัญชี */
  .sa thead th:nth-child(10),
  .sa tbody td:nth-child(10) { /* สมัครเมื่อ */
    display: none;
  }
}

/* ≤ 820px: เหลือคอลัมน์หลัก ๆ — ชื่อ, สถานะ, จัดการ */
@media (max-width: 820px){
  .sa thead th:nth-child(3),
  .sa tbody td:nth-child(3),   /* ชื่อผู้ใช้ */
  .sa thead th:nth-child(4),
  .sa tbody td:nth-child(4) {  /* รหัสผู้ใช้ */
    display: none;
  }
}

/* ≤ 680px: เหลือ 3 คอลัมน์: สถานะ | ชื่อ-นามสกุล | การจัดการ */
@media (max-width: 680px){
  /* เพื่อให้ไม่ล้น แน่นขึ้นหน่อย */
  .sa tbody td, .sa thead th { padding: 8px 10px; }
  .sa .actions { gap: 4px; }

  /* ซ่อนทุกอย่างที่เหลือนอกจาก 1,2,11 */
  .sa thead th:nth-child(1),
  .sa tbody td:nth-child(1),
  .sa thead th:nth-child(2),
  .sa tbody td:nth-child(2),
  .sa thead th:nth-child(11),
  .sa tbody td:nth-child(11) {
    display: table-cell;
  }

  .sa thead th:nth-child(n+3):not(:nth-child(11)),
  .sa tbody td:nth-child(n+3):not(:nth-child(11)) {
    display: none;
  }

  /* ทำให้คอลัมน์การจัดการดูอ่านง่ายขึ้นบนจอเล็ก */
  .sa .sa-btn { padding: 6px 10px; font-size: 12px; border-radius: 8px; }
}

/* ≤ 520px: บีบพื้นที่อีกนิด */
@media (max-width: 520px){
  .sa h2 { font-size: 1.1rem; }
  .sa .sa-hint { display: none; }
  .sa table { min-width: 0; } /* อนุญาตให้ตารางย่อลง */
}
</style>

<div class="sa">
  <div class="sa-toolbar">
    <h2>คำขอสมัครผู้ขาย</h2>
    <div class="sa-hint">คลิก “ดูเพิ่มเติม” เพื่อดูรายละเอียดใบสมัครเต็ม</div>
  </div>

  <div class="sa-table-wrap">
    <?php if (empty($rows)): ?>
      <div class="sa-empty">ยังไม่มีคำขอสมัครผู้ขาย</div>
    <?php else: ?>
      <table class="sa-table">
        <thead>
          <tr>
            <th>สถานะ</th>
            <th>ชื่อ-นามสกุล</th>
            <th>ชื่อผู้ใช้</th>
            <th>รหัสผู้ใช้</th>
            <th>ประเภทบัญชี</th>
            <th>หมวดสินค้าที่สนใจ</th>
            <th>ธนาคาร</th>
            <th>เลขบัญชี</th>
            <th>เลขบัตร ปชช.</th>
            <th>สมัครเมื่อ</th>
            <th>การจัดการ</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
          $cats = json_decode($r['categories_json'] ?? '[]', true) ?: [];
          $cats_str = implode(', ', array_map('htmlspecialchars', $cats));

          // mask แสดงในตาราง
          $acc = $r['bank_account_number'];
          if (is_string($acc) && strlen($acc) > 4) {
            $acc = str_repeat('•', max(0, strlen($acc)-4)).substr($acc,-4);
          }

          $nid = $r['national_id'];
          if (is_string($nid) && strlen($nid) === 13) {
            $nid = substr($nid,0,1) . str_repeat('•',11) . substr($nid,-1);
          }

          // เตรียมข้อมูลเต็มสำหรับ modal
          $full = [
            'seller_id'            => (int)$r['seller_id'],
            'status'               => $r['status'],
            'first_name'           => $r['first_name'],
            'last_name'            => $r['last_name'],
            'username'             => $r['username'] ?? '',
            'user_id'              => $r['user_id'],
            'email'                => $r['email'],
            'phone'                => $r['phone'],
            'account_type'         => $r['account_type'],
            'referral_source'      => $r['referral_source'],
            'categories'           => $cats,
            'bank_name'            => $r['bank_name'],
            'bank_account_number'  => $r['bank_account_number'],
            'bank_account_type'    => $r['bank_account_type'],
            'bank_account_name'    => $r['bank_account_name'],
            'national_id'          => $r['national_id'],
            'agreement_1'          => $r['agreement_1'],
            'agreement_2'          => $r['agreement_2'],
            'admin_remark'         => $r['admin_remark'],
            'approved_by'          => $r['approved_by'],
            'approved_at'          => $r['approved_at'],
            'created_at'           => $r['created_at'],
          ];
        ?>
          <tr class="sa-row" data-id="<?= (int)$r['seller_id'] ?>">
            <td>
              <span class="badge <?= htmlspecialchars($r['status']) ?>">
                <?= htmlspecialchars($r['status']) ?>
              </span>
              <?php if(!empty($r['admin_remark'])): ?>
                <div class="small">หมายเหตุ: <?= htmlspecialchars($r['admin_remark']) ?></div>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
            <td><?= htmlspecialchars($r['username'] ?? '-') ?></td>
            <td><?= htmlspecialchars($r['user_id']) ?></td>
            <td><?= htmlspecialchars($r['account_type']) ?></td>
            <td style="min-width:220px;"><?= $cats_str ?: '-' ?></td>
            <td>
              <?= htmlspecialchars($r['bank_name']) ?>
              <div class="small"><?= htmlspecialchars($r['bank_account_type']) ?></div>
            </td>
            <td>
              <?= htmlspecialchars($acc) ?>
              <div class="small"><?= htmlspecialchars($r['bank_account_name']) ?></div>
            </td>
            <td><?= htmlspecialchars($nid) ?></td>
            <td><?= htmlspecialchars($r['created_at']) ?></td>
            <td class="actions">
              <button class="sa-btn view"    onclick="saShowDetails(this)">ดูเพิ่มเติม</button>
              <?php if ($r['status']==='pending'): ?>
                <button class="sa-btn approve" onclick="approveSeller(<?= (int)$r['seller_id'] ?>)">อนุมัติ</button>
                <button class="sa-btn reject"  onclick="rejectSeller(<?= (int)$r['seller_id'] ?>)">ปฏิเสธ</button>
              <?php else: ?>
                <div class="small">โดย: <?= htmlspecialchars($r['approved_by'] ?? '-') ?><br><?= htmlspecialchars($r['approved_at'] ?? '-') ?></div>
              <?php endif; ?>
            </td>

            <!-- JSON สำหรับ modal (ซ่อนใน cell) -->
            <td class="sa-json-cell" style="display:none" aria-hidden="true">
              <script type="application/json" class="sa-json"><?= json_encode($full, JSON_UNESCAPED_UNICODE) ?></script>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<!-- Modal -->
<div class="sa-modal" id="saModal" aria-hidden="true">
  <div class="sa-backdrop" onclick="saCloseModal()"></div>
  <div class="sa-dialog" role="dialog" aria-modal="true" aria-labelledby="saModalTitle">
    <button class="sa-close" onclick="saCloseModal()" aria-label="ปิด">&times;</button>
    <h3 id="saModalTitle">รายละเอียดคำขอผู้ขาย</h3>
    <div id="saModalBody"></div>
  </div>
</div>

<script>
// ===== Approve / Reject =====
function approveSeller(id){
  if(!confirm('ยืนยันการอนุมัติใบสมัครนี้?')) return;
  const fd = new FormData();
  fd.append('action','approve');
  fd.append('seller_id', id);
  fetch('screen_admin/seller_applications.php', {method:'POST', body:fd, credentials:'same-origin'})
    .then(r=>r.json())
    .then(d=>{
      if(d.status==='success'){ location.reload(); }
      else alert(d.message || 'เกิดข้อผิดพลาด');
    })
    .catch(()=>alert('เชื่อมต่อล้มเหลว'));
}
function rejectSeller(id){
  const remark = prompt('กรุณากรอกเหตุผล (ถ้ามี):','');
  const fd = new FormData();
  fd.append('action','reject');
  fd.append('seller_id', id);
  fd.append('remark', remark || '');
  
  fetch('screen_admin/seller_applications.php', {method: 'POST', body: fd, credentials: 'same-origin'})
    .then(r => r.json())
    .then(d => {
      if (d.status === 'success') {
        // ลบแถวที่มี seller_id ที่ตรงกับข้อมูลจากตาราง
        const row = document.querySelector(`tr[data-id='${id}']`);
        if (row) {
          row.remove(); // ลบแถวที่ตรงกับ seller_id
        }
      } else {
        alert(d.message || 'เกิดข้อผิดพลาด');
      }
    })
    .catch(() => alert('เชื่อมต่อล้มเหลว'));
}

// ===== Modal =====
function saCloseModal(){
  const m = document.getElementById('saModal');
  if(!m) return;
  m.classList.remove('open');
  m.setAttribute('aria-hidden','true');
  document.body.style.overflow = '';
}

function saShowDetails(btn){
  const tr = btn.closest('tr');
  if (!tr) return;

  // อ่าน JSON จาก <script.sa-json>
  let d = null;
  const jsNode = tr.querySelector('.sa-json');
  if (jsNode) {
    try { d = JSON.parse(jsNode.textContent || '{}'); }
    catch(e){ console.error('JSON parse error:', e); }
  }
  if (!d) d = {};

  const modal = document.getElementById('saModal');
  const body  = document.getElementById('saModalBody');
  if (!modal || !body) return;

  const maskAcc = (v='') => (typeof v==='string' && v.length>4) ? '•'.repeat(Math.max(0,v.length-4))+v.slice(-4) : v;
  const maskNid = (v='') => (typeof v==='string' && v.length===13) ? v.slice(0,1)+'•'.repeat(11)+v.slice(-1) : v;
  const cats = Array.isArray(d.categories) ? d.categories.join(', ') : (d.categories || '');

  body.innerHTML = `
    <div class="sa-meta">
      <div class="sa-field"><div class="sa-label">สถานะ</div><div class="sa-value">${d.status||'-'}</div></div>
      <div class="sa-field"><div class="sa-label">สมัครเมื่อ</div><div class="sa-value">${d.created_at||'-'}</div></div>

      <div class="sa-field"><div class="sa-label">ชื่อ-นามสกุล</div><div class="sa-value">${(d.first_name||'')+' '+(d.last_name||'')}</div></div>
      <div class="sa-field"><div class="sa-label">ชื่อผู้ใช้</div><div class="sa-value">${d.username||'-'}</div></div>

      <div class="sa-field"><div class="sa-label">รหัสผู้ใช้ (user_id)</div><div class="sa-value">${d.user_id||'-'}</div></div>
      <div class="sa-field"><div class="sa-label">อีเมล</div><div class="sa-value">${d.email||'-'}</div></div>

      <div class="sa-field"><div class="sa-label">เบอร์โทร</div><div class="sa-value">${d.phone||'-'}</div></div>
      <div class="sa-field"><div class="sa-label">ประเภทบัญชี</div><div class="sa-value">${d.account_type||'-'}</div></div>

      <div class="sa-field"><div class="sa-label">รู้จัก Pure Q ผ่าน</div><div class="sa-value">${d.referral_source||'-'}</div></div>
      <div class="sa-field"><div class="sa-label">หมวดสินค้าที่สนใจ</div><div class="sa-value">${cats||'-'}</div></div>

      <div class="sa-field"><div class="sa-label">ธนาคาร</div><div class="sa-value">${d.bank_name||'-'}</div></div>
      <div class="sa-field"><div class="sa-label">ประเภทบัญชีธนาคาร</div><div class="sa-value">${d.bank_account_type||'-'}</div></div>

      <div class="sa-field"><div class="sa-label">ชื่อบัญชี</div><div class="sa-value">${d.bank_account_name||'-'}</div></div>
      <div class="sa-field"><div class="sa-label">เลขบัญชี</div><div class="sa-value">${maskAcc(d.bank_account_number||'')}</div></div>

      <div class="sa-field"><div class="sa-label">เลขบัตร ปชช.</div><div class="sa-value">${maskNid(d.national_id||'')}</div></div>
      <div class="sa-field"><div class="sa-label">ข้อตกลง</div><div class="sa-value">ข้อ 1: ${+d.agreement_1? 'ตกลง':'-'} , ข้อ 2: ${+d.agreement_2? 'ตกลง':'-'}</div></div>

      <div class="sa-field"><div class="sa-label">ผู้อนุมัติ</div><div class="sa-value">${d.approved_by||'-'}</div></div>
      <div class="sa-field"><div class="sa-label">เวลาอนุมัติ</div><div class="sa-value">${d.approved_at||'-'}</div></div>

      <div class="sa-field" style="grid-column:1/-1;">
        <div class="sa-label">หมายเหตุจากแอดมิน</div>
        <div class="sa-value">${(d.admin_remark||'-')}</div>
      </div>
    </div>
  `;

  modal.classList.add('open');
  modal.setAttribute('aria-hidden','false');
  document.body.style.overflow = 'hidden';
}

// ปิดด้วย ESC
window.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    const m = document.getElementById('saModal');
    if (m && m.classList.contains('open')) saCloseModal();
  }
});
</script>