<?php
// /shop/screen_admin/users_sellers.php
declare(strict_types=1);

// 1) Session & DB
session_name('SHOP_ADMINSESSID');
session_start();
require_once __DIR__ . '/../connect.php';
date_default_timezone_set('Asia/Bangkok');

if (empty($_SESSION['admin_user_name'])) {
  http_response_code(401);
  echo "<p style='padding:12px;background:#fff3cd;border:1px solid #ffeeba;border-radius:8px'>
          โปรดเข้าสู่ระบบแอดมินก่อน
        </p>";
  exit;
}
$admin = (string)$_SESSION['admin_user_name'];

// 2) Helpers
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function whitelist(string $val, array $allow, string $fallback): string { return in_array($val, $allow, true) ? $val : $fallback; }
function mask_acc(?string $v): string {
  $v = (string)$v;
  if (strlen($v) > 4) return str_repeat('•', max(0, strlen($v)-4)) . substr($v, -4);
  return $v;
}
function mask_nid(?string $v): string {
  $v = (string)$v;
  if (strlen($v) === 13) return substr($v,0,1).str_repeat('•',11).substr($v,-1);
  return $v;
}

// 3) Query params (ค้นหา/กรอง/จัดเรียง/แบ่งหน้า)
$q          = trim($_GET['q'] ?? '');
$status     = whitelist($_GET['status'] ?? 'all', ['all','pending','approved','rejected'], 'all');
$acctType   = whitelist($_GET['account_type'] ?? 'all', ['all','ส่วนบุคคล','องค์กร'], 'all');
$sort       = whitelist($_GET['sort'] ?? 'created_at', ['created_at','approved_at','status','seller_id','user_id'], 'created_at');
$dir        = strtoupper(whitelist($_GET['dir'] ?? 'DESC', ['ASC','DESC'], 'DESC'));
$perPage    = max(5, min(100, (int)($_GET['per_page'] ?? 20)));
$page       = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// 4) WHERE + params (prepared)
$where  = [];
$params = [];
$types  = '';

if ($q !== '') {
  $like = "%{$q}%";
  // ค้นหาในชื่อ/อีเมล/โทร/user_id/seller_id/ธนาคาร/ชื่อบัญชี
  $where[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ? OR s.phone LIKE ? 
               OR s.user_id LIKE ? OR CAST(s.seller_id AS CHAR) LIKE ? 
               OR s.bank_name LIKE ? OR s.bank_account_name LIKE ?)";
  array_push($params, $like,$like,$like,$like,$like,$like,$like,$like);
  $types .= 'ssssssss';
}
if ($status !== 'all') {
  $where[] = "s.status = ?";
  $params[] = $status;
  $types .= 's';
}
if ($acctType !== 'all') {
  $where[] = "s.account_type = ?";
  $params[] = $acctType;
  $types .= 's';
}
$whereSql = $where ? 'WHERE '.implode(' AND ', $where) : '';

// 5) count
$sqlCount = "SELECT COUNT(*) AS total FROM user_seller s {$whereSql}";
$stmtCnt = $connect->prepare($sqlCount);
if ($types) $stmtCnt->bind_param($types, ...$params);
$stmtCnt->execute();
$total = (int)($stmtCnt->get_result()->fetch_assoc()['total'] ?? 0);
$stmtCnt->close();

// 6) main query
$allowedSortMap = [
  'created_at'  => 's.created_at',
  'approved_at' => 's.approved_at',
  'status'      => 's.status',
  'seller_id'   => 's.seller_id',
  'user_id'     => 's.user_id',
];
$orderBy = $allowedSortMap[$sort] . ' ' . $dir;

$sql = "
  SELECT
    s.seller_id, s.user_id, s.first_name, s.last_name, s.email, s.phone,
    s.account_type, s.referral_source, s.categories_json,
    s.bank_name, s.bank_account_type, s.bank_account_name, s.bank_account_number,
    s.national_id, s.agreement_1, s.agreement_2,
    s.status, s.admin_remark, s.approved_by, s.approved_at, s.created_at,
    u.username
  FROM user_seller s
  LEFT JOIN users u ON u.user_id = s.user_id
  {$whereSql}
  ORDER BY {$orderBy}
  LIMIT ? OFFSET ?
";
$stmt = $connect->prepare($sql);
if ($types) {
  $types2 = $types.'ii';
  $params2 = array_merge($params, [$perPage, $offset]);
  $stmt->bind_param($types2, ...$params2);
} else {
  $stmt->bind_param('ii', $perPage, $offset);
}
$stmt->execute();
$res  = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 7) Export CSV
if (isset($_GET['export']) && $_GET['export']==='csv') {
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename=users_sellers_export.csv');
  $out = fopen('php://output', 'w');
  fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
  fputcsv($out, [
    '#','seller_id','user_id','ชื่อ','สกุล','อีเมล','โทรศัพท์','ประเภทบัญชี',
    'หมวดสนใจ','ธนาคาร','ชนิดบัญชี','ชื่อบัญชี','เลขบัญชี(ส่วนท้าย)',
    'เลขบัตร(ซ่อน)','สถานะ','หมายเหตุแอดมิน','ผู้อนุมัติ','เวลาอนุมัติ','สมัครเมื่อ','username'
  ]);
  $i = $offset + 1;
  foreach ($rows as $r) {
    $cats = json_decode($r['categories_json'] ?? '[]', true);
    if (!is_array($cats)) $cats = [];
    fputcsv($out, [
      $i++,
      $r['seller_id'],
      $r['user_id'],
      $r['first_name'],
      $r['last_name'],
      $r['email'],
      $r['phone'],
      $r['account_type'],
      implode(', ', $cats),
      $r['bank_name'],
      $r['bank_account_type'],
      $r['bank_account_name'],
      mask_acc($r['bank_account_number']),
      mask_nid($r['national_id']),
      $r['status'],
      $r['admin_remark'],
      $r['approved_by'],
      $r['approved_at'],
      $r['created_at'],
      $r['username'],
    ]);
  }
  fclose($out);
  exit;
}
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>ผู้สมัคร/ผู้ขาย | ผู้ดูแลระบบ</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root { --pink:#fa2c99; --bg:#f8fafc; --card:#ffffff; --muted:#6b7280; }
  body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans Thai", sans-serif; background: var(--bg); margin:0; }
  .wrap { max-width: 1400px; margin: 24px auto; padding: 0 16px; }
  .card { background: var(--card); border:1px solid #e5e7eb; border-radius:14px; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
  .card-header { padding:14px 16px; border-bottom:1px solid #e5e7eb; display:flex; gap:12px; align-items:center; flex-wrap:wrap; }
  .card-header h2 { margin:0; font-size:18px; }
  .card-header form { margin-left:auto; display:flex; gap:8px; align-items:center; flex-wrap: wrap; }
  input[type="text"], select { padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; }
  .btn { padding:9px 12px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; cursor:pointer; }
  .btn.primary { background: var(--pink); border-color: var(--pink); color:#fff; }
  .table-wrap { width:100%; overflow-x:auto; border-radius: 0 0 14px 14px; }
  table { width:100%; border-collapse: collapse; min-width: 1080px; }
  th, td { padding:10px 12px; border-bottom:1px solid #f1f5f9; white-space: nowrap; vertical-align: top; }
  th { text-align:left; font-weight:600; background:#fafafa; position: sticky; top:0; }
  .muted { color: var(--muted); font-size: 12px; }
  .pill { padding:4px 8px; border-radius:999px; font-size:12px; display:inline-block; }
  .pill.pending  { background:#fff3cd; color:#7a5a00; border:1px solid #fde8a0; }
  .pill.approved { background:#e7f7ed; color:#136c3c; border:1px solid #b8ebcd; }
  .pill.rejected { background:#fde2e1; color:#8b1c13; border:1px solid #f7b9b6; }
  .pagination { display:flex; gap:6px; padding:12px 16px; align-items:center; }
  .pagination a, .pagination span { padding:6px 10px; border:1px solid #e5e7eb; background:#fff; border-radius:8px; text-decoration:none; color:#111827; }
  .pagination .active { background: var(--pink); border-color: var(--pink); color:#fff; }
  /* modal */
  .m { position:fixed; inset:0; z-index:9999; display:none; }
  .m.open { display:block; }
  .m .bd { position:absolute; inset:0; background:rgba(0,0,0,.4); }
  .m .dg { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); width:min(920px,96vw); max-height:84vh; overflow:auto; background:#fff; border-radius:14px; box-shadow:0 18px 60px rgba(0,0,0,.2); padding:18px; }
  .m .cl { position:absolute; top:8px; right:10px; font-size:26px; background:transparent; border:0; cursor:pointer; }
  .grid { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; }
  .field{ background:#fafafa; border:1px solid #eee; border-radius:10px; padding:10px; }
  .label{ font-size:12px; color:#666; margin-bottom:4px; }
  .value{ font-weight:600; color:#111; word-break:break-word; }
  @media (max-width:680px){ .grid{ grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="wrap">
  <div class="card" role="region" aria-labelledby="title">
    <div class="card-header">
      <h2 id="title">รายการผู้สมัคร/ผู้ขาย (โดยแอดมิน: <?= e($admin) ?>)</h2>
      <form method="get" action="">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหา: ชื่อ, อีเมล, โทร, user_id, seller_id, ธนาคาร">
        <select name="status">
          <option value="all" <?= $status==='all'?'selected':'' ?>>ทุกสถานะ</option>
          <option value="pending"  <?= $status==='pending'?'selected':'' ?>>pending</option>
          <option value="approved" <?= $status==='approved'?'selected':'' ?>>approved</option>
          <option value="rejected" <?= $status==='rejected'?'selected':'' ?>>rejected</option>
        </select>
        <select name="account_type">
          <option value="all" <?= $acctType==='all'?'selected':'' ?>>ทุกประเภทบัญชี</option>
          <option value="ส่วนบุคคล" <?= $acctType==='ส่วนบุคคล'?'selected':'' ?>>ส่วนบุคคล</option>
          <option value="องค์กร"     <?= $acctType==='องค์กร'?'selected':'' ?>>องค์กร</option>
        </select>
        <select name="sort">
          <option value="created_at"  <?= $sort==='created_at'?'selected':'' ?>>สมัครเมื่อ</option>
          <option value="approved_at" <?= $sort==='approved_at'?'selected':'' ?>>เวลาอนุมัติ</option>
          <option value="status"      <?= $sort==='status'?'selected':'' ?>>สถานะ</option>
          <option value="seller_id"   <?= $sort==='seller_id'?'selected':'' ?>>seller_id</option>
          <option value="user_id"     <?= $sort==='user_id'?'selected':'' ?>>user_id</option>
        </select>
        <select name="dir">
          <option value="DESC" <?= $dir==='DESC'?'selected':'' ?>>DESC</option>
          <option value="ASC"  <?= $dir==='ASC'?'selected':''  ?>>ASC</option>
        </select>
        <select name="per_page">
          <?php foreach([10,20,50,100] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPage===$pp?'selected':'' ?>><?= $pp ?>/หน้า</option>
          <?php endforeach; ?>
        </select>
        <button class="btn">ค้นหา</button>
        <a class="btn primary" href="?<?= e(http_build_query(array_merge($_GET,['export'=>'csv','page'=>1]))) ?>">Export CSV</a>
      </form>
    </div>

    <div class="table-wrap" tabindex="0">
      <table aria-describedby="title">
        <thead>
          <tr>
            <th>#</th>
            <th>สถานะ</th>
            <th>ชื่อ-สกุล</th>
            <th>ชื่อผู้ใช้</th>
            <th>seller_id</th>
            <th>user_id</th>
            <th>อีเมล</th>
            <th>โทรศัพท์</th>
            <th>ประเภทบัญชี</th>
            <th>ธนาคาร</th>
            <th>เลขบัญชี</th>
            <th>เลขบัตร ปชช.</th>
            <th>สมัครเมื่อ</th>
            <th>อนุมัติโดย</th>
            <th>เวลาอนุมัติ</th>
            <th>ดูเพิ่ม</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="16" class="muted">ไม่พบข้อมูล</td></tr>
          <?php else: ?>
            <?php $i=$offset+1; foreach($rows as $r):
              $cats = json_decode($r['categories_json'] ?? '[]', true); if(!is_array($cats)) $cats=[];
              $cats_str = e(implode(', ', $cats));
            ?>
              <tr data-id="<?= (int)$r['seller_id'] ?>">
                <td><?= $i++ ?></td>
                <td><span class="pill <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <td><?= e(($r['first_name'] ?? '').' '.($r['last_name'] ?? '')) ?></td>
                <td><?= e($r['username'] ?? '-') ?></td>
                <td><?= e((string)$r['seller_id']) ?></td>
                <td><?= e($r['user_id']) ?></td>
                <td><?= e($r['email']) ?></td>
                <td><?= e($r['phone']) ?></td>
                <td><?= e($r['account_type']) ?></td>
                <td>
                  <?= e($r['bank_name']) ?>
                  <div class="muted"><?= e($r['bank_account_type']) ?></div>
                </td>
                <td>
                  <?= e(mask_acc($r['bank_account_number'])) ?>
                  <div class="muted"><?= e($r['bank_account_name']) ?></div>
                </td>
                <td><?= e(mask_nid($r['national_id'])) ?></td>
                <td><span class="muted"><?= e($r['created_at']) ?></span></td>
                <td><?= e($r['approved_by'] ?? '-') ?></td>
                <td><?= e($r['approved_at'] ?? '-') ?></td>
                <td>
                  <button class="btn" onclick="showSellerDetail(this)">ดูเพิ่มเติม</button>
                  <script type="application/json" class="js-full">
                    <?= json_encode([
                      'seller_id' => (int)$r['seller_id'],
                      'status' => $r['status'],
                      'first_name' => $r['first_name'],
                      'last_name' => $r['last_name'],
                      'username' => $r['username'] ?? '',
                      'user_id' => $r['user_id'],
                      'email' => $r['email'],
                      'phone' => $r['phone'],
                      'account_type' => $r['account_type'],
                      'referral_source' => $r['referral_source'],
                      'categories' => $cats,
                      'bank_name' => $r['bank_name'],
                      'bank_account_type' => $r['bank_account_type'],
                      'bank_account_name' => $r['bank_account_name'],
                      'bank_account_number' => $r['bank_account_number'],
                      'national_id' => $r['national_id'],
                      'agreement_1' => $r['agreement_1'],
                      'agreement_2' => $r['agreement_2'],
                      'admin_remark' => $r['admin_remark'],
                      'approved_by' => $r['approved_by'],
                      'approved_at' => $r['approved_at'],
                      'created_at' => $r['created_at'],
                    ], JSON_UNESCAPED_UNICODE) ?>
                  </script>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php
      $totalPages = max(1, (int)ceil($total / $perPage));
      $qsBase = $_GET; unset($qsBase['page'], $qsBase['export']);
      $makeUrl = fn(int $p) => '?' . e(http_build_query(array_merge($qsBase, ['page'=>$p])));
    ?>
    <div class="pagination" role="navigation" aria-label="pagination">
      <span>รวม <?= number_format($total) ?> รายการ</span>
      <?php if ($page > 1): ?>
        <a href="<?= $makeUrl(1) ?>">&laquo; หน้าแรก</a>
        <a href="<?= $makeUrl($page-1) ?>">&lsaquo; ก่อนหน้า</a>
      <?php endif; ?>
      <span class="active"><?= $page ?> / <?= $totalPages ?></span>
      <?php if ($page < $totalPages): ?>
        <a href="<?= $makeUrl($page+1) ?>">ถัดไป &rsaquo;</a>
        <a href="<?= $makeUrl($totalPages) ?>">ท้ายสุด &raquo;</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Modal -->
<div class="m" id="sellerModal" aria-hidden="true">
  <div class="bd" onclick="closeModal()"></div>
  <div class="dg" role="dialog" aria-modal="true" aria-labelledby="mTitle">
    <button class="cl" onclick="closeModal()" aria-label="ปิด">&times;</button>
    <h3 id="mTitle">รายละเอียดผู้สมัคร/ผู้ขาย</h3>
    <div id="mBody"></div>
  </div>
</div>

<script>
function closeModal(){
  const m = document.getElementById('sellerModal');
  if(!m) return;
  m.classList.remove('open');
  m.setAttribute('aria-hidden','true');
  document.body.style.overflow = '';
}
function showSellerDetail(btn){
  const tr = btn.closest('tr');
  if(!tr) return;
  const node = tr.querySelector('.js-full');
  let d = {};
  if(node){
    try{ d = JSON.parse(node.textContent || '{}'); }catch(e){}
  }
  const m = document.getElementById('sellerModal');
  const body = document.getElementById('mBody');
  if(!m || !body) return;

  const maskAcc = (v='') => (typeof v==='string' && v.length>4) ? '•'.repeat(Math.max(0,v.length-4))+v.slice(-4) : v;
  const maskNid = (v='') => (typeof v==='string' && v.length===13) ? v.slice(0,1)+'•'.repeat(11)+v.slice(-1) : v;
  const cats = Array.isArray(d.categories) ? d.categories.join(', ') : (d.categories || '');

  body.innerHTML = `
    <div class="grid">
      <div class="field"><div class="label">สถานะ</div><div class="value">${d.status||'-'}</div></div>
      <div class="field"><div class="label">สมัครเมื่อ</div><div class="value">${d.created_at||'-'}</div></div>

      <div class="field"><div class="label">ชื่อ-นามสกุล</div><div class="value">${(d.first_name||'')+' '+(d.last_name||'')}</div></div>
      <div class="field"><div class="label">ชื่อผู้ใช้</div><div class="value">${d.username||'-'}</div></div>

      <div class="field"><div class="label">user_id</div><div class="value">${d.user_id||'-'}</div></div>
      <div class="field"><div class="label">seller_id</div><div class="value">${d.seller_id||'-'}</div></div>

      <div class="field"><div class="label">อีเมล</div><div class="value">${d.email||'-'}</div></div>
      <div class="field"><div class="label">โทรศัพท์</div><div class="value">${d.phone||'-'}</div></div>

      <div class="field"><div class="label">ประเภทบัญชี</div><div class="value">${d.account_type||'-'}</div></div>
      <div class="field"><div class="label">รู้จักผ่าน</div><div class="value">${d.referral_source||'-'}</div></div>

      <div class="field" style="grid-column:1/-1;">
        <div class="label">หมวดสินค้าที่สนใจ</div>
        <div class="value">${cats||'-'}</div>
      </div>

      <div class="field"><div class="label">ธนาคาร</div><div class="value">${d.bank_name||'-'}</div></div>
      <div class="field"><div class="label">ประเภทบัญชีธนาคาร</div><div class="value">${d.bank_account_type||'-'}</div></div>
      <div class="field"><div class="label">ชื่อบัญชี</div><div class="value">${d.bank_account_name||'-'}</div></div>
      <div class="field"><div class="label">เลขบัญชี</div><div class="value">${maskAcc(d.bank_account_number||'')}</div></div>

      <div class="field"><div class="label">เลขบัตร ปชช.</div><div class="value">${maskNid(d.national_id||'')}</div></div>
      <div class="field"><div class="label">ข้อตกลง</div><div class="value">ข้อ 1: ${+d.agreement_1 ? 'ตกลง' : '-'} , ข้อ 2: ${+d.agreement_2 ? 'ตกลง' : '-'}</div></div>

      <div class="field"><div class="label">ผู้อนุมัติ</div><div class="value">${d.approved_by||'-'}</div></div>
      <div class="field"><div class="label">เวลาอนุมัติ</div><div class="value">${d.approved_at||'-'}</div></div>

      <div class="field" style="grid-column:1/-1;">
        <div class="label">หมายเหตุแอดมิน</div>
        <div class="value">${d.admin_remark || '-'}</div>
      </div>
    </div>
  `;
  m.classList.add('open');
  m.setAttribute('aria-hidden','false');
  document.body.style.overflow = 'hidden';
}
window.addEventListener('keydown', (e)=>{ if(e.key==='Escape') closeModal(); });
</script>
</body>
</html>
