<?php
$title = 'รายงานภาพรวม';
$active = 'reports';
include __DIR__.'/header.php';
include __DIR__.'/conn.php';

$owner = (int)($_SESSION['user_id'] ?? 0);
if (($ _SESSION['role'] ?? '') !== 'owner') { header('Location: login.php'); exit; }


$q1 = $mysqli->prepare("
  SELECT COUNT(*) total,
         SUM(status='active') active_count,
         ROUND(AVG(price)) avg_price
  FROM listings WHERE owner_id=?");
$q1->bind_param('i',$owner);
$q1->execute();
$summary = $q1->get_result()->fetch_assoc();
$q2 = $mysqli->prepare("
  SELECT area, COUNT(*) cnt,
         SUM(status='active') active_cnt,
         ROUND(AVG(price)) avg_price
  FROM listings WHERE owner_id=?
  GROUP BY area ORDER BY cnt DESC");
$q2->bind_param('i',$owner);
$q2->execute();
$areas = $q2->get_result()->fetch_all(MYSQLI_ASSOC);
$q3 = $mysqli->prepare("
  SELECT CASE
    WHEN price < 3000 THEN '< 3,000'
    WHEN price BETWEEN 3000 AND 5000 THEN '3,000–5,000'
    WHEN price BETWEEN 5001 AND 8000 THEN '5,001–8,000'
    ELSE '> 8,000' END bucket,
    COUNT(*) cnt
  FROM listings WHERE owner_id=?
  GROUP BY bucket ORDER BY bucket");
$q3->bind_param('i',$owner);
$q3->execute();
$ranges = $q3->get_result()->fetch_all(MYSQLI_ASSOC);
$q4 = $mysqli->prepare("
  SELECT DATE_FORMAT(move_in_date,'%Y-%m') ym,
         COUNT(*) total,
         SUM(L.price) revenue
  FROM bookings B
  JOIN listings L ON L.id=B.listing_id
  WHERE L.owner_id=? AND B.status='confirmed'
  GROUP BY ym ORDER BY ym DESC LIMIT 12");
$q4->bind_param('i',$owner);
$q4->execute();
$revenues = $q4->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<main class="container">
  <h1 class="title">รายงานภาพรวมสำหรับเจ้าของหอ</h1>
  <section class="card">
    <h2>📊 สรุปประกาศของฉัน</h2>
    <div class="row between center">
      <div>ประกาศทั้งหมด: <strong><?= $summary['total'] ?></strong></div>
      <div>Active: <strong><?= $summary['active_count'] ?></strong></div>
      <div>ราคาเฉลี่ย: <strong>฿<?= number_format($summary['avg_price']) ?></strong></div>
    </div>

    <h3 style="margin-top:1em;">ตามพื้นที่</h3>
    <table class="table">
      <thead><tr><th>พื้นที่</th><th class="right">จำนวน</th><th class="right">Active</th><th class="right">ราคาเฉลี่ย</th></tr></thead>
      <tbody>
        <?php foreach($areas as $a): ?>
          <tr>
            <td><?= htmlspecialchars($a['area']) ?></td>
            <td class="right"><?= $a['cnt'] ?></td>
            <td class="right"><?= $a['active_cnt'] ?></td>
            <td class="right">฿<?= number_format($a['avg_price']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h3 style="margin-top:1em;">ตามช่วงราคา</h3>
    <table class="table">
      <thead><tr><th>ช่วงราคา (บาท/เดือน)</th><th class="right">จำนวน</th></tr></thead>
      <tbody>
        <?php foreach($ranges as $r): ?>
          <tr><td><?= htmlspecialchars($r['bucket']) ?></td><td class="right"><?= $r['cnt'] ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <section class="card" style="margin-top:25px;">
    <h2>💰 รายได้จากการจอง (12 เดือนล่าสุด)</h2>
    <table class="table">
      <thead><tr><th>เดือน</th><th class="right">จำนวนจอง</th><th class="right">รายได้ (บาท)</th></tr></thead>
      <tbody>
        <?php foreach($revenues as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['ym']) ?></td>
            <td class="right"><?= $r['total'] ?></td>
            <td class="right">฿<?= number_format($r['revenue']??0) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>

<?php include __DIR__.'/footer.php'; ?>
