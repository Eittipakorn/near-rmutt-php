<?php
$title='รายงาน'; $active='owner_reports';
include __DIR__.'/header.php';
include __DIR__.'/conn.php';
if (!$user || $role !== 'owner') { header('Location: login.php'); exit; }
$owner = (int)$_SESSION['user_id'];
$sum = $mysqli->prepare("SELECT COUNT(*) total,
  SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) active_cnt,
  ROUND(AVG(price),0) avg_price
  FROM listings WHERE owner_id=?");
$sum->bind_param('i',$owner); $sum->execute();
$sumStat = $sum->get_result()->fetch_assoc() ?: ['total'=>0,'active_cnt'=>0,'avg_price'=>0];
$areaStmt = $mysqli->prepare("
  SELECT area,
    COUNT(*) cnt,
    SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) active_cnt,
    ROUND(AVG(price),0) avg_price
  FROM listings
  WHERE owner_id=?
  GROUP BY area
  ORDER BY cnt DESC, area ASC
");
$areaStmt->bind_param('i',$owner); $areaStmt->execute();
$areas = $areaStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$priceRanges = [
  ['<= 3,000',   0,    3000],
  ['3,001–5,000',3001, 5000],
  ['5,001–8,000',5001, 8000],
  ['> 8,000',    8001, null]
];
$rangeData = [];
foreach($priceRanges as [$label,$min,$max]){
  if ($max === null) {
    $q=$mysqli->prepare("SELECT COUNT(*) c FROM listings WHERE owner_id=? AND price>=?");
    $q->bind_param('id',$owner,$min);
  } else {
    $q=$mysqli->prepare("SELECT COUNT(*) c FROM listings WHERE owner_id=? AND price BETWEEN ? AND ?");
    $q->bind_param('idd',$owner,$min,$max);
  }
  $q->execute(); $c=(int)$q->get_result()->fetch_column();
  $rangeData[]=['label'=>$label,'count'=>$c];
}


$today = date('Y-m-d');
$defaultStart = date('Y-m-d', strtotime('-14 days'));

$start = $_GET['start'] ?? $defaultStart;
$end   = $_GET['end']   ?? $today;


$startDt = $start.' 00:00:00';
$endDt   = $end  .' 23:59:59';

$recentStmt = $mysqli->prepare("
  SELECT id,title,area,type,price,status,created_at
  FROM listings
  WHERE owner_id=? AND created_at BETWEEN ? AND ?
  ORDER BY created_at DESC
");
$recentStmt->bind_param('iss', $owner, $startDt, $endDt);
$recentStmt->execute();
$recent = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);


$recentSumStmt = $mysqli->prepare("
  SELECT COUNT(*) cnt, ROUND(AVG(price),0) avg_price
  FROM listings
  WHERE owner_id=? AND created_at BETWEEN ? AND ?
");
$recentSumStmt->bind_param('iss', $owner, $startDt, $endDt);
$recentSumStmt->execute();
$recentStat = $recentSumStmt->get_result()->fetch_assoc() ?: ['cnt'=>0,'avg_price'=>0];
if (isset($_GET['export']) && $_GET['export']==='csv') {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="owner-new-listings-'.$start.'_to_'.$end.'.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, ['ID','ชื่อประกาศ','พื้นที่','ประเภท','ราคา','สถานะ','วันที่เพิ่ม']);
  foreach ($recent as $r) {
    fputcsv($out, [
      $r['id'], $r['title'], $r['area'], $r['type'],
      $r['price'], $r['status'], $r['created_at']
    ]);
  }
  fclose($out);
  exit;
}
?>
<main class="container">

  <h1 class="title">รายงานสำหรับเจ้าของหอ</h1>
  <div class="tabs">
    <button class="tab-link active" data-tab="sum">สรุปภาพรวม</button>
    <button class="tab-link" data-tab="new">ประกาศใหม่ช่วงวันที่</button>
  </div>
  <section id="tab-sum" class="tab-panel show">
    <div class="grid-3">
      <div class="metric-card">
        <div class="metric-title">จำนวนประกาศทั้งหมด</div>
        <div class="metric-value"><?= (int)$sumStat['total'] ?></div>
      </div>
      <div class="metric-card">
        <div class="metric-title">สถานะ Active</div>
        <div class="metric-value"><?= (int)$sumStat['active_cnt'] ?></div>
      </div>
      <div class="metric-card">
        <div class="metric-title">ราคาเฉลี่ย (บาท/เดือน)</div>
        <div class="metric-value">฿<?= number_format((int)$sumStat['avg_price']) ?></div>
      </div>
    </div>

    <div class="card mt">
      <h3>สรุปตามพื้นที่</h3>
      <table class="table">
        <thead>
          <tr><th>พื้นที่</th><th class="right">จำนวน</th><th class="right">Active</th><th class="right">ราคาเฉลี่ย</th></tr>
        </thead>
        <tbody>
          <?php if(empty($areas)): ?>
            <tr><td colspan="4" class="muted">ยังไม่มีข้อมูล</td></tr>
          <?php else: foreach($areas as $a): ?>
            <tr>
              <td><?= htmlspecialchars($a['area']) ?></td>
              <td class="right"><?= (int)$a['cnt'] ?></td>
              <td class="right"><?= (int)$a['active_cnt'] ?></td>
              <td class="right">฿<?= number_format((int)$a['avg_price']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <div class="card mt">
      <h3>สรุปตามช่วงราคา (บาท/เดือน)</h3>
      <table class="table">
        <thead><tr><th>ช่วงราคา</th><th class="right">จำนวน</th></tr></thead>
        <tbody>
          <?php foreach($rangeData as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['label']) ?></td>
              <td class="right"><?= (int)$r['count'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section id="tab-new" class="tab-panel">
    <div class="card">
      <h3>ประกาศใหม่ของฉัน (ช่วงวันที่)</h3>

      <form class="row v-gap" method="get" action="reports_owner.php#tab=new">
        <input type="date" name="start" value="<?= htmlspecialchars($start) ?>">
        <span>ถึง</span>
        <input type="date" name="end"   value="<?= htmlspecialchars($end) ?>">
        <button class="btn" type="submit">ค้นหา</button>
        <a class="btn ghost" href="?start=<?= date('Y-m-d') ?>&end=<?= date('Y-m-d') ?>#tab=new">วันนี้</a>
        <a class="btn ghost" href="?start=<?= date('Y-m-d', strtotime('monday this week')) ?>&end=<?= date('Y-m-d') ?>#tab=new">สัปดาห์นี้</a>
        <a class="btn ghost" href="?start=<?= date('Y-m-01') ?>&end=<?= date('Y-m-d') ?>#tab=new">เดือนนี้</a>

        <span class="grow"></span>
      </form>

      <div class="grid-2 mt">
        <div class="metric-card">
          <div class="metric-title">จำนวนประกาศช่วงนี้</div>
          <div class="metric-value"><?= (int)$recentStat['cnt'] ?></div>
        </div>
        <div class="metric-card">
          <div class="metric-title">ราคาเฉลี่ย (บาท/เดือน)</div>
          <div class="metric-value">฿<?= number_format((int)$recentStat['avg_price']) ?></div>
        </div>
      </div>

      <div class="card mt">
        <table class="table">
          <thead>
            <tr>
              <th>#</th><th>ชื่อประกาศ</th><th>พื้นที่</th><th>ประเภท</th>
              <th class="right">ราคา</th><th>สถานะ</th><th>วันที่เพิ่ม</th><th></th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($recent)): ?>
              <tr><td colspan="8" class="muted">ไม่พบประกาศในช่วงวันที่ที่เลือก</td></tr>
            <?php else: foreach($recent as $i=>$L): ?>
              <tr>
                <td><?= $i+1 ?></td>
                <td><?= htmlspecialchars($L['title']) ?></td>
                <td><?= htmlspecialchars($L['area']) ?></td>
                <td><?= htmlspecialchars($L['type']) ?></td>
                <td class="right">฿<?= number_format($L['price'],0) ?></td>
                <td><?= htmlspecialchars($L['status']) ?></td>
                <td><?= htmlspecialchars(substr($L['created_at'],0,16)) ?></td>
                <td><a class="btn small" href="listing_view.php?id=<?= (int)$L['id'] ?>" target="_blank">ดู</a></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</main>

<style>
.tabs{display:flex;gap:8px;margin-bottom:10px}
.tab-link{border:1px solid #dbe3f0;padding:8px 12px;border-radius:10px;background:#fff}
.tab-link.active{background:#1e66ff;color:#fff;border-color:#1e66ff}
.tab-panel{display:none}
.tab-panel.show{display:block}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.grid-2{display:grid;grid-template-columns:repeat(2,1fr);gap:12px}
.metric-card{background:#fff;border:1px solid #e6eef7;border-radius:14px;padding:14px}
.metric-title{font-size:13px;color:#6b7a90}
.metric-value{font-size:28px;font-weight:800}

.mt{margin-top:14px}
.table{width:100%;border-collapse:collapse}
.table th,.table td{padding:10px;border-bottom:1px solid #eef2f7}
.table th{background:#f7faff;text-align:left}
.right{text-align:right}
.muted{color:#90a3bf}

.row{display:flex;align-items:center}
.row.v-gap{gap:8px}
.grow{flex:1}
.btn{background:#1e66ff;color:#fff;border:0;border-radius:10px;padding:8px 12px;text-decoration:none}
.btn.ghost{background:#eef3ff;color:#1e66ff}
.btn.small{padding:6px 8px;font-size:13px}
.card{background:#fff;border:1px solid #e6eef7;border-radius:14px;padding:14px}
@media(max-width:900px){
  .grid-3{grid-template-columns:1fr}
  .grid-2{grid-template-columns:1fr}
}
</style>

<script>
document.querySelectorAll('.tab-link').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    document.querySelectorAll('.tab-link').forEach(b=>b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p=>p.classList.remove('show'));
    btn.classList.add('active');
    document.getElementById('tab-'+btn.dataset.tab).classList.add('show');
    history.replaceState(null,'','#tab='+btn.dataset.tab);
  });
});
(function(){
  const h = location.hash.replace('#','');
  if (h==='tab=new'){
    document.querySelector('.tab-link[data-tab="new"]').click();
  } else {
    document.querySelector('.tab-link[data-tab="sum"]').click();
  }
})();
</script>

<?php include __DIR__.'/footer.php'; ?>
