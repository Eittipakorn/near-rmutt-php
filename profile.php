<?php
// profile.php — ดู/แก้ไขโปรไฟล์ + เปลี่ยนรหัสผ่าน (หน้าเดียว)
$title = 'โปรไฟล์ของฉัน'; $active = 'profile';
include __DIR__.'/header.php';
include __DIR__.'/conn.php';

if (!$user) { header('Location: login.php'); exit; }
$uid = (int)$_SESSION['user_id'];

// CSRF
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$csrf_ok = fn($t)=> isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t ?? '');

// flash
$flash = $_SESSION['FLASH'] ?? '';
unset($_SESSION['FLASH']);

// ดึงข้อมูลผู้ใช้
$st = $mysqli->prepare("SELECT id,name,email,phone,role,created_at FROM users WHERE id=? LIMIT 1");
$st->bind_param('i',$uid); $st->execute();
$me = $st->get_result()->fetch_assoc();
if(!$me){ header('Location: logout.php'); exit; }

// โหมดหน้าจอ
$isEdit = isset($_GET['edit']);
$isPass = isset($_GET['pass']);

$err = ''; $ok = '';

// ----- POST actions -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $csrf_ok($_POST['csrf'] ?? '')) {
  $action = $_POST['action'] ?? '';

  if ($action === 'update_profile') {
    $newName  = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newPhone = trim($_POST['phone'] ?? '');

    if ($newName==='' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
      $err = 'กรุณากรอกชื่อและอีเมลให้ถูกต้อง';
      $isEdit = true; // ค้างในโหมดแก้ไข
      $me['name']=$newName; $me['email']=$newEmail; $me['phone']=$newPhone;
    } else {
      // กันอีเมลซ้ำ
      $q = $mysqli->prepare("SELECT id FROM users WHERE email=? AND id<>? LIMIT 1");
      $q->bind_param('si', $newEmail, $uid); $q->execute();
      if ($q->get_result()->fetch_row()) {
        $err = 'อีเมลนี้ถูกใช้งานแล้ว'; $isEdit = true;
        $me['name']=$newName; $me['email']=$newEmail; $me['phone']=$newPhone;
      } else {
        $u = $mysqli->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?");
        $u->bind_param('sssi', $newName, $newEmail, $newPhone, $uid);
        if ($u->execute()) {
          $_SESSION['name'] = $newName;
          $_SESSION['FLASH'] = 'บันทึกข้อมูลเรียบร้อย';
          header('Location: profile.php'); exit; // กลับโหมดดู
        } else {
          $err = 'บันทึกไม่สำเร็จ กรุณาลองใหม่'; $isEdit = true;
        }
      }
    }
  }

  if ($action === 'change_password') {
    $p1 = $_POST['new_password'] ?? '';
    $p2 = $_POST['new_password2'] ?? '';

    if (strlen($p1) < 6) {
      $err = 'รหัสผ่านใหม่ต้องยาวอย่างน้อย 6 ตัวอักษร'; $isPass = true;
    } elseif ($p1 !== $p2) {
      $err = 'ยืนยันรหัสผ่านไม่ตรงกัน'; $isPass = true;
    } else {
      $hash = password_hash($p1, PASSWORD_DEFAULT);
      $u = $mysqli->prepare("UPDATE users SET password_hash=? WHERE id=?");
      $u->bind_param('si', $hash, $uid);
      if ($u->execute()) {
        $_SESSION['FLASH'] = 'เปลี่ยนรหัสผ่านเรียบร้อย';
        header('Location: profile.php'); exit; // กลับโหมดดู
      } else {
        $err = 'เปลี่ยนรหัสผ่านไม่สำเร็จ กรุณาลองใหม่'; $isPass = true;
      }
    }
  }

} elseif($_SERVER['REQUEST_METHOD']==='POST') {
  $err = 'เซสชันหมดอายุ กรุณาลองใหม่';
}

// helper
$h = fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$roleLabel = ($me['role']==='owner' ? 'เจ้าของหอ' : 'ผู้เช่า');
?>
<main class="container">
  <h1 class="title">โปรไฟล์ของฉัน</h1>

  <?php if($flash): ?>
    <div class="alert success" style="margin-bottom:10px;"><?= $h($flash) ?></div>
  <?php endif; ?>
  <?php if($err): ?>
    <div class="alert danger" style="margin-bottom:10px;"><?= $h($err) ?></div>
  <?php endif; ?>

  <?php if(!$isEdit && !$isPass): ?>
    <!-- โหมดแสดงผล -->
    <div class="card">
      <h3 style="margin:0 0 12px;">ข้อมูลสมาชิก</h3>
      <div style="display:grid;grid-template-columns:160px 1fr;row-gap:10px;column-gap:16px">
        <div class="muted">ชื่อ–นามสกุล</div><div><?= $h($me['name'] ?: '-') ?></div>
        <div class="muted">อีเมล</div><div><?= $h($me['email'] ?: '-') ?></div>
        <div class="muted">เบอร์โทรศัพท์</div><div><?= $h($me['phone'] ?: '-') ?></div>
        <div class="muted">บทบาท</div><div><?= $h($roleLabel) ?></div>
        <div class="muted">สมัครเมื่อ</div><div><?= $h($me['created_at']) ?></div>
      </div>

      <div class="row" style="gap:10px;margin-top:14px">
        <a class="btn" href="profile.php?edit=1">แก้ไขข้อมูลสมาชิก</a>
        <a class="btn ghost" href="profile.php?pass=1">เปลี่ยนรหัสผ่าน</a>
      </div>
    </div>

  <?php elseif($isEdit): ?>
    <!-- โหมดแก้ไขข้อมูลสมาชิก -->
    <form class="card" method="post">
      <h3 style="margin:0 0 12px;">แก้ไขข้อมูลสมาชิก</h3>
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="action" value="update_profile">
      <div class="grid-2">
        <label class="field">
          <span>ชื่อ–นามสกุล <b class="req">*</b></span>
          <input name="name" value="<?= $h($me['name']) ?>" required>
        </label>
        <label class="field">
          <span>อีเมล <b class="req">*</b></span>
          <input type="email" name="email" value="<?= $h($me['email']) ?>" required>
        </label>
        <label class="field">
          <span>เบอร์โทรศัพท์</span>
          <input name="phone" value="<?= $h($me['phone']) ?>">
        </label>
        <label class="field">
          <span>บทบาท</span>
          <input value="<?= $h($roleLabel) ?>" disabled>
        </label>
      </div>
      <div class="actions">
        <button class="btn" type="submit">บันทึกข้อมูลสมาชิก</button>
        <a class="btn ghost" href="profile.php">ยกเลิก</a>
      </div>
    </form>

  <?php elseif($isPass): ?>
    <!-- โหมดเปลี่ยนรหัสผ่าน (แบบเดิม ไม่ถามรหัสเดิม) -->
    <form class="card" method="post">
      <h3 style="margin:0 0 12px;">เปลี่ยนรหัสผ่าน</h3>
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="action" value="change_password">

      <label class="field">
        <span>รหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร)</span>
        <div class="pass-wrap">
          <input class="inp" id="p1" type="password" name="new_password" required minlength="6" placeholder="รหัสผ่านใหม่">
          <button type="button" class="eye" data-target="p1" aria-label="toggle password">👁</button>
        </div>
      </label>

      <label class="field">
        <span>ยืนยันรหัสผ่านใหม่</span>
        <div class="pass-wrap">
          <input class="inp" id="p2" type="password" name="new_password2" required minlength="6" placeholder="ยืนยันรหัสผ่านใหม่">
          <button type="button" class="eye" data-target="p2" aria-label="toggle password">👁</button>
        </div>
      </label>

      <div class="actions">
        <button class="btn" type="submit">บันทึกรหัสผ่าน</button>
        <a class="btn ghost" href="profile.php">ยกเลิก</a>
      </div>
    </form>
  <?php endif; ?>
</main>

<style>
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.field{display:flex;flex-direction:column;gap:6px}
.field > span{font-size:13px;color:#5a6b85}
.req{color:#ef4444}
input, .inp{width:100%;padding:10px 12px;border:1px solid #dbe1ea;border-radius:10px;background:#fff}
input:disabled{background:#f5f7fb;color:#64748b}
.actions{display:flex;gap:10px;margin-top:12px}
.alert{padding:10px;border-radius:10px}
.alert.success{background:#f0fdf4;color:#166534;border:1px solid #86efac}
.alert.danger{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.pass-wrap{position:relative}
.pass-wrap .eye{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:transparent;border:none;font-size:16px;cursor:pointer;opacity:.7}
@media(max-width:900px){.grid-2{grid-template-columns:1fr}}
</style>

<script>
document.querySelectorAll('.eye').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    const id = btn.getAttribute('data-target');
    const inp = document.getElementById(id);
    inp.type = (inp.type === 'password') ? 'text' : 'password';
  });
});
</script>

<?php include __DIR__.'/footer.php'; ?>
