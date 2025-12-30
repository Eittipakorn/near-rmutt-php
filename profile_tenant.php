<?php
session_name('HOTELSESSID');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require __DIR__.'/conn.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'tenant') {
  header('Location: login.php'); exit;
}

$user_id = (int)$_SESSION['user_id'];
$ok = $err = '';

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$csrf_ok = fn($t)=> isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'],$t??'');

$st = $mysqli->prepare("SELECT id,name,email,phone,created_at,password_hash FROM users WHERE id=?");
$st->bind_param('i',$user_id); $st->execute();
$me = $st->get_result()->fetch_assoc();
if(!$me){ header('Location: logout.php'); exit; }

if ($_SERVER['REQUEST_METHOD']==='POST' && $csrf_ok($_POST['csrf'] ?? '')) {
  $action = $_POST['action'] ?? '';
  if ($action === 'update_profile') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($name==='' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $err = 'กรุณากรอกชื่อ/อีเมลให้ถูกต้อง';
    } else {
      $q = $mysqli->prepare("SELECT id FROM users WHERE email=? AND id<>? LIMIT 1");
      $q->bind_param('si',$email,$user_id); $q->execute();
      if ($q->get_result()->fetch_row()) {
        $err = 'อีเมลนี้ถูกใช้งานแล้ว';
      } else {
        $u = $mysqli->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?");
        $u->bind_param('sssi',$name,$email,$phone,$user_id);
        if ($u->execute()) {
          $_SESSION['name'] = $name;
          $me['name']=$name; $me['email']=$email; $me['phone']=$phone;
          $ok = 'บันทึกข้อมูลสมาชิกเรียบร้อย';
        } else {
          $err = 'บันทึกไม่สำเร็จ';
        }
      }
    }
  } elseif ($action === 'change_password') {
    $n1  = $_POST['new_password'] ?? '';
    $n2  = $_POST['new_password2'] ?? '';

    if (strlen($n1) < 6) {
      $err = 'รหัสผ่านใหม่ต้องยาวอย่างน้อย 6 ตัวอักษร';
    } elseif ($n1 !== $n2) {
      $err = 'ยืนยันรหัสผ่านไม่ตรงกัน';
    } else {
      $newHash = password_hash($n1, PASSWORD_DEFAULT);
      $u = $mysqli->prepare("UPDATE users SET password_hash=? WHERE id=?");
      $u->bind_param('si',$newHash,$user_id);
      $ok = $u->execute() ? 'เปลี่ยนรหัสผ่านเรียบร้อย' : 'เปลี่ยนรหัสผ่านไม่สำเร็จ';
    }
  }
} elseif($_SERVER['REQUEST_METHOD']==='POST') {
  $err = 'เซสชันหมดอายุ กรุณาลองใหม่';
}

$title='โปรไฟล์ของฉัน'; $active='profile_tenant';
include __DIR__.'/header.php';
$h = fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<main class="container">
  <h1 class="title">ข้อมูลสมาชิก</h1>

  <?php if($ok):?>
    <div class="card" style="border-left:4px solid #16a34a;background:#f0fdf4;color:#166534;"><?=$h($ok)?></div>
  <?php endif;?>
  <?php if($err):?>
    <div class="card" style="border-left:4px solid #dc2626;background:#fef2f2;color:#991b1b;"><?=$h($err)?></div>
  <?php endif;?>

  <div class="profile-wrap">
    <section class="card profile-card">
      <h2>ข้อมูลสมาชิก</h2>
      <form class="form" method="post">
        <input type="hidden" name="csrf" value="<?=$csrf?>">
        <input type="hidden" name="action" value="update_profile">

        <label class="lbl">ชื่อ–นามสกุล</label>
        <input class="inp" name="name" required value="<?=$h($me['name'])?>">

        <label class="lbl">อีเมล</label>
        <input class="inp" type="email" name="email" required value="<?=$h($me['email'])?>">

        <label class="lbl">เบอร์โทรศัพท์</label>
        <input class="inp" name="phone" value="<?=$h($me['phone'] ?? '')?>">

        <button class="btn primary" type="submit">บันทึกข้อมูลสมาชิก</button>
      </form>
    </section>

    <section class="card profile-card">
      <h2>เปลี่ยนรหัสผ่าน</h2>
      <form class="form" method="post">
        <input type="hidden" name="csrf" value="<?=$csrf?>">
        <input type="hidden" name="action" value="change_password">

        <label class="lbl">รหัสผ่าน</label>
        <div class="pass-wrap">
          <input class="inp" id="p1" type="password" name="new_password" placeholder="Password" required>
          <button type="button" class="eye" data-target="p1" aria-label="toggle password">👁</button>
        </div>

        <label class="lbl">ยืนยันรหัสผ่าน</label>
        <div class="pass-wrap">
          <input class="inp" id="p2" type="password" name="new_password2" placeholder="Password Confirmation" required>
          <button type="button" class="eye" data-target="p2" aria-label="toggle password">👁</button>
        </div>

        <button class="btn primary" type="submit">เปลี่ยนรหัสผ่าน</button>
      </form>
    </section>
  </div>
</main>

<style>
.profile-wrap{display:grid;grid-template-columns:1fr;gap:18px;max-width:760px;margin:0 auto}
.profile-card h2{margin:0 0 10px}
.lbl{display:block;font-weight:600;margin:10px 0 6px}
.inp{width:100%;padding:12px 14px;border:1px solid #e1e5ee;border-radius:8px;background:#fff}
.inp:focus{border-color:#9bb8ff;outline:none;box-shadow:0 0 0 3px rgba(30,102,255,.12)}
.btn.primary{display:block;width:100%;padding:12px 14px;border:none;border-radius:8px;background:#1e88e5;color:#fff;font-weight:700;margin-top:12px}
.btn.primary:hover{filter:brightness(1.05)}
.pass-wrap{position:relative}
.pass-wrap .eye{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:transparent;border:none;font-size:16px;cursor:pointer;opacity:.7}
@media(min-width:980px){.profile-wrap{grid-template-columns:1fr 1fr}}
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
