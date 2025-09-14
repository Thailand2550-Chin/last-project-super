<?php
// /shop/screen_admin/users_table.php
declare(strict_types=1);

// 1) Session & DB
session_name('SHOP_ADMINSESSID'); // ตามที่ผู้ใช้กำหนด
session_start();
require_once __DIR__ . '/../connect.php';

if (empty($_SESSION['admin_user_name'])) {
    http_response_code(401);
    echo "<p style='padding:12px;background:#fff3cd;border:1px solid #ffeeba;border-radius:8px'>
            โปรดเข้าสู่ระบบแอดมินก่อน
          </p>";
    exit;
}
$admin = (string)$_SESSION['admin_user_name'];

// 2) ตัวช่วยเล็ก ๆ
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function whitelist(string $val, array $allow, string $fallback): string { return in_array($val, $allow, true) ? $val : $fallback; }

// 3) รับพารามิเตอร์ ค้นหา/จัดเรียง/แบ่งหน้า
$q        = trim($_GET['q'] ?? '');
$type     = whitelist($_GET['type'] ?? 'all', ['all','normal','seller'], 'all');
$banned   = whitelist($_GET['banned'] ?? 'all', ['all','0','1'], 'all'); // 0=ไม่โดนแบน,1=โดนแบน
$sort     = whitelist($_GET['sort'] ?? 'created_at', ['created_at','last_login','id','type','is_banned'], 'created_at');
$dir      = strtoupper(whitelist($_GET['dir'] ?? 'DESC', ['ASC','DESC'], 'DESC'));

$perPage  = (int)($_GET['per_page'] ?? 20);
$perPage  = max(5, min(100, $perPage));
$page     = (int)($_GET['page'] ?? 1);
$page     = max(1, $page);
$offset   = ($page - 1) * $perPage;

// 4) สร้างเงื่อนไขค้นหาแบบปลอดภัย
$where   = [];
$params  = [];
$types   = '';

if ($q !== '') {
    // ค้นหาใน: firstname, lastname, email, username, phone, user_id
    $like = '%' . $q . '%';
    $where[] = "(firstname LIKE ? OR lastname LIKE ? OR email LIKE ? OR username LIKE ? OR phone LIKE ? OR user_id LIKE ?)";
    $params  = array_merge($params, [$like,$like,$like,$like,$like,$like]);
    $types  .= 'ssssss';
}
if ($type !== 'all') {
    $where[] = "type = ?";
    $params[] = $type;
    $types   .= 's';
}
if ($banned !== 'all') {
    $where[]  = "is_banned = ?";
    $params[] = (int)$banned;
    $types   .= 'i';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// 5) นับจำนวนทั้งหมดเพื่อทำเพจจิเนชัน
$sqlCount = "SELECT COUNT(*) AS total FROM users $whereSql";
$stmtCnt  = $connect->prepare($sqlCount);
if ($types !== '') $stmtCnt->bind_param($types, ...$params);
$stmtCnt->execute();
$total = (int)($stmtCnt->get_result()->fetch_assoc()['total'] ?? 0);
$stmtCnt->close();

// 6) สร้างคำสั่งหลัก (เลือกฟิลด์ที่ต้องการแสดง)
$allowedSortMap = [
    'created_at' => 'created_at',
    'last_login' => 'last_login',
    'id'         => 'id',
    'type'       => 'type',
    'is_banned'  => 'is_banned'
];
$orderBy = $allowedSortMap[$sort] . ' ' . $dir;

$sql = "
    SELECT
        id, user_id, firstname, lastname, email, phone, type,
        last_login, is_banned, created_at
    FROM users
    $whereSql
    ORDER BY $orderBy
    LIMIT ? OFFSET ?
";
$stmt = $connect->prepare($sql);

// ผูกพารามิเตอร์ (เพิ่ม limit/offset ตอนท้าย)
if ($types === '') {
    $stmt->bind_param('ii', $perPage, $offset);
} else {
    $types2 = $types . 'ii';
    $params2 = array_merge($params, [$perPage, $offset]);
    $stmt->bind_param($types2, ...$params2);
}
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 7) Export CSV (ถ้าร้องขอ)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=users_export.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($out, ['#','User ID','ชื่อ','สกุล','อีเมล','โทรศัพท์','ประเภท','ล่าสุดเข้าใช้','ถูกแบน','สมัครเมื่อ']);
    $i = $offset + 1;
    foreach ($rows as $r) {
        fputcsv($out, [
            $i++,
            $r['user_id'],
            $r['firstname'],
            $r['lastname'],
            $r['email'],
            $r['phone'],
            $r['type'],
            $r['last_login'],
            (int)$r['is_banned'],
            $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

// 8) HTML แสดงผลตาราง
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <title>รายชื่อผู้ใช้ | ผู้ดูแลระบบ</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root { --pink:#fa2c99; --bg:#f8fafc; --card:#ffffff; --muted:#6b7280; }
    body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans Thai", sans-serif; background: #fef6f5; margin: auto; }
    .wrap { max-width: 100%; margin: 24px auto; padding: 0 16px; }
    .card { background: var(--card); border:1px solid #e5e7eb; border-radius:14px; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
    .card-header { padding:14px 16px; border-bottom:1px solid #e5e7eb; display:flex; gap:12px; align-items:center; flex-wrap: wrap; }
    .card-header h2 { margin:0; font-size:18px; }
    .card-header form { margin-left:auto; display:flex; gap:8px; align-items:center; }
    input[type="text"], select { padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; }
    .btn { padding:9px 12px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; cursor:pointer; }
    .btn.primary { background: var(--pink); border-color: var(--pink); color:#fff; }
    .table-wrap { width:100%; overflow-x:auto; border-radius: 0 0 14px 14px; }
    table { width:100%; border-collapse: collapse; }
    th, td { padding:10px 12px; border-bottom:1px solid #f1f5f9; white-space: nowrap; }
    th { text-align:left; font-weight:600; background:#fafafa; position: sticky; top:0; }
    .muted { color: var(--muted); font-size: 12px; }
    .pill { padding:4px 8px; border-radius:999px; font-size:12px; display:inline-block; }
    .pill.seller { background:#ecfeff; color:#0e7490; border:1px solid #a5f3fc; }
    .pill.normal { background:#f1f5f9; color:#334155; border:1px solid #e2e8f0; }
    .pill.banned { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
    .pagination { display:flex; gap:6px; padding:12px 16px; align-items:center; }
    .pagination a, .pagination span { padding:6px 10px; border:1px solid #e5e7eb; background:#fff; border-radius:8px; text-decoration:none; color:#111827; }
    .pagination .active { background: var(--pink); border-color: var(--pink); color:#fff; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="card" role="region" aria-labelledby="usersTitle">
    <div class="card-header">
      <h2 id="usersTitle">รายชื่อผู้ใช้ (โดยแอดมิน: <?= e($admin) ?>)</h2>

      <form method="get" action="">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="ค้นหา: ชื่อ, อีเมล, username, โทร, user_id">
        <select name="type">
          <option value="all"   <?= $type==='all'?'selected':'' ?>>ทุกประเภท</option>
          <option value="normal"<?= $type==='normal'?'selected':'' ?>>normal</option>
          <option value="seller"<?= $type==='seller'?'selected':'' ?>>seller</option>
        </select>
        <select name="banned">
          <option value="all" <?= $banned==='all'?'selected':'' ?>>แสดงทั้งหมด</option>
          <option value="0"   <?= $banned==='0'?'selected':'' ?>>ไม่ถูกแบน</option>
          <option value="1"   <?= $banned==='1'?'selected':'' ?>>ถูกแบน</option>
        </select>
        <select name="sort">
          <option value="created_at" <?= $sort==='created_at'?'selected':'' ?>>สมัครเมื่อ</option>
          <option value="last_login" <?= $sort==='last_login'?'selected':'' ?>>ล่าสุดเข้าใช้</option>
          <option value="id"         <?= $sort==='id'?'selected':'' ?>>ID</option>
          <option value="type"       <?= $sort==='type'?'selected':'' ?>>ประเภท</option>
          <option value="is_banned"  <?= $sort==='is_banned'?'selected':'' ?>>สถานะแบน</option>
        </select>
        <select name="dir">
          <option value="DESC" <?= $dir==='DESC'?'selected':'' ?>>DESC</option>
          <option value="ASC"  <?= $dir==='ASC'?'selected':''  ?>>ASC</option>
        </select>
        <select name="per_page">
          <?php foreach ([10,20,50,100] as $pp): ?>
            <option value="<?= $pp ?>" <?= $perPage===$pp?'selected':'' ?>><?= $pp ?>/หน้า</option>
          <?php endforeach; ?>
        </select>
        <button class="btn">ค้นหา</button>
        <a class="btn primary" href="?<?= e(http_build_query(array_merge($_GET,['export'=>'csv','page'=>1]))) ?>">Export CSV</a>
      </form>
    </div>

    <div class="table-wrap" tabindex="0">
      <table aria-describedby="usersTitle">
        <thead>
          <tr>
            <th>#</th>
            <th>User ID</th>
            <th>ชื่อ-สกุล</th>
            <th>อีเมล</th>
            <th>โทรศัพท์</th>
            <th>ประเภท</th>
            <th>ล่าสุดเข้าใช้</th>
            <th>สถานะแบน</th>
            <th>สมัครเมื่อ</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="9" class="muted">ไม่พบข้อมูล</td></tr>
        <?php else: ?>
          <?php $i = $offset + 1; foreach ($rows as $r): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><?= e($r['user_id']) ?></td>
              <td><?= e($r['firstname'].' '.$r['lastname']) ?></td>
              <td><?= e($r['email']) ?></td>
              <td><?= e($r['phone']) ?></td>
              <td>
                <span class="pill <?= e($r['type']) ?>"><?= e($r['type']) ?></span>
              </td>
              <td><?= e($r['last_login'] ?? '-') ?></td>
              <td>
                <?php if ((int)$r['is_banned'] === 1): ?>
                  <span class="pill banned">ถูกแบน</span>
                <?php else: ?>
                  <span class="pill normal">ปกติ</span>
                <?php endif; ?>
              </td>
              <td><span class="muted"><?= e($r['created_at']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php
      // 9) เพจจิเนชัน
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
</body>
</html>
