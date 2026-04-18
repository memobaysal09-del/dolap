<?php
// =====================================================
// visitor_log.php — Visitor & Contractor Log
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';
    if ($action === 'sign_in') {
        $pdo->prepare("INSERT INTO visitor_log (visit_date,visit_time,visitor_name,company,purpose,purpose_detail,areas_visited,inducted,signed_in,recorded_by) VALUES (?,?,?,?,?,?,?,?,1,?)")
            ->execute([
                $_POST['visit_date']    ?? date('Y-m-d'),
                $_POST['visit_time']    ?? date('H:i'),
                trim($_POST['visitor_name'] ?? ''),
                $_POST['company']       ?? '',
                $_POST['purpose']       ?? 'other',
                $_POST['purpose_detail']?? '',
                $_POST['areas_visited'] ?? '',
                isset($_POST['inducted']) ? 1 : 0,
                $_POST['recorded_by']   ?? '',
            ]);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'sign_out') {
        $pdo->prepare("UPDATE visitor_log SET signed_out=1,time_out=?,notes=? WHERE id=?")
            ->execute([$_POST['time_out']??date('H:i'), $_POST['notes']??'', (int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$selectedMonth = isset($_GET['month'])?(int)$_GET['month']:(int)date('n');
$selectedYear  = isset($_GET['year']) ?(int)$_GET['year'] :(int)date('Y');

$stmt = $pdo->prepare("SELECT * FROM visitor_log WHERE MONTH(visit_date)=? AND YEAR(visit_date)=? ORDER BY visit_date DESC, visit_time DESC");
$stmt->execute([$selectedMonth, $selectedYear]);
$visits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Still on premises (signed in but not out, today)
$stmt2 = $pdo->prepare("SELECT * FROM visitor_log WHERE visit_date=? AND signed_out=0 AND signed_in=1 ORDER BY visit_time");
$stmt2->execute([date('Y-m-d')]);
$onsite = $stmt2->fetchAll(PDO::FETCH_ASSOC);

$months=[1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
         7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];

$purposes=[
    'pest_control' =>'Pest control contractor',
    'maintenance'  =>'Maintenance / repair',
    'delivery'     =>'Delivery driver / supplier',
    'eho_inspection'=>'Environmental Health Officer inspection',
    'cleaning'     =>'Contract cleaner',
    'other'        =>'Other',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Visitor & Contractor Log — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#0dcaf0;color:#000;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#0a9bbf;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.onsite-card{border:2px solid #0dcaf0;border-radius:8px;padding:10px 14px;margin-bottom:6px;background:#e8f9fd;}
.visit-row{display:flex;align-items:flex-start;gap:12px;padding:8px 0;border-bottom:1px solid #dee2e6;font-size:11px;}
.visit-row:last-child{border-bottom:none;}
.vr-time{font-family:monospace;color:#0a9bbf;min-width:45px;font-weight:600;}
.vr-name{font-weight:600;min-width:130px;}
.vr-purpose{color:#6c757d;flex:1;}
.badge-in{background:#d1e7dd;color:#0a3622;padding:1px 6px;border-radius:99px;font-size:9px;}
.badge-out{background:#e9ecef;color:#6c757d;padding:1px 6px;border-radius:99px;font-size:9px;}
.badge-eho{background:#f8d7da;color:#58151c;padding:2px 8px;border-radius:99px;font-size:10px;}
.month-nav{display:flex;gap:6px;align-items:center;justify-content:center;margin-bottom:10px;flex-wrap:wrap;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-person-badge"></i> Visitor &amp; Contractor Log</h1>
    <p>Record all contractors, deliveries and visitors who enter the kitchen or food preparation areas</p>
  </div>

  <!-- CURRENTLY ON SITE -->
  <?php if (!empty($onsite)): ?>
  <div class="panel" style="border:2px solid #0dcaf0">
    <h5><i class="bi bi-person-check"></i> Currently on premises</h5>
    <?php foreach ($onsite as $v): ?>
    <div class="onsite-card">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
        <div>
          <strong><?= htmlspecialchars($v['visitor_name']) ?></strong>
          <?php if($v['company']): ?> &mdash; <?= htmlspecialchars($v['company']) ?><?php endif; ?>
          <span style="color:#6c757d;margin-left:6px"><?= $purposes[$v['purpose']] ?? $v['purpose'] ?></span>
          <span style="color:#999;margin-left:6px;font-size:10px">Arrived: <?= substr($v['visit_time'],0,5) ?></span>
        </div>
        <button class="btn btn-outline-success btn-sm no-print" onclick="signOut(<?= $v['id'] ?>)">
          <i class="bi bi-box-arrow-right"></i> Sign out
        </button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- SIGN IN FORM -->
  <div class="panel no-print">
    <h5><i class="bi bi-person-plus"></i> Sign in a visitor or contractor</h5>
    <div class="row g-2 mb-3">
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Date</label>
        <input type="date" class="form-control form-control-sm" id="v-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Time in</label>
        <input type="time" class="form-control form-control-sm" id="v-time" value="<?= date('H:i') ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Visitor name *</label>
        <input type="text" class="form-control form-control-sm" id="v-name" placeholder="Full name">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Company / organisation</label>
        <input type="text" class="form-control form-control-sm" id="v-company">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Recorded by</label>
        <input type="text" class="form-control form-control-sm" id="v-by">
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Purpose of visit</label>
        <select class="form-select form-select-sm" id="v-purpose">
          <?php foreach ($purposes as $k=>$v2): ?>
            <option value="<?= $k ?>"><?= $v2 ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Details</label>
        <input type="text" class="form-control form-control-sm" id="v-detail" placeholder="e.g. Annual boiler service, fridge repair...">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Areas to be visited</label>
        <input type="text" class="form-control form-control-sm" id="v-areas" placeholder="e.g. Kitchen, cold store, roof">
      </div>
    </div>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" id="v-inducted">
      <label class="form-check-label" for="v-inducted" style="font-size:11px">
        Visitor has been given food safety induction (clean clothing, no eating/drinking, hand hygiene requirements explained)
      </label>
    </div>
    <button class="btn btn-info btn-sm text-white" onclick="signIn()"><i class="bi bi-box-arrow-in-right"></i> Sign in</button>
  </div>

  <!-- MONTHLY RECORDS -->
  <div class="panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="mb-0">Visitor records — <?= $months[$selectedMonth] ?> <?= $selectedYear ?></h5>
      <div class="d-flex gap-2 no-print">
        <select class="form-select form-select-sm" style="width:120px" onchange="gotoMonth(this.value,<?= $selectedYear ?>)">
          <?php foreach($months as $n=>$name): ?><option value="<?= $n ?>" <?= $n==$selectedMonth?'selected':'' ?>><?= $name ?></option><?php endforeach; ?>
        </select>
        <select class="form-select form-select-sm" style="width:75px" onchange="gotoMonth(<?= $selectedMonth ?>,this.value)">
          <?php for($y=date('Y')-3;$y<=date('Y')+1;$y++): ?><option value="<?= $y ?>" <?= $y==$selectedYear?'selected':'' ?>><?= $y ?></option><?php endfor; ?>
        </select>
      </div>
    </div>
    <?php if (empty($visits)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No visitor records this month.</p>
    <?php else: ?>
      <?php $curDate=''; foreach ($visits as $v): ?>
        <?php if ($v['visit_date'] !== $curDate): $curDate=$v['visit_date']; ?>
          <div style="font-size:11px;font-weight:600;color:#6c757d;margin:8px 0 4px;padding-top:6px;border-top:1px solid #f0f0f0"><?= date('l d F Y',strtotime($v['visit_date'])) ?></div>
        <?php endif; ?>
        <div class="visit-row">
          <span class="vr-time"><?= substr($v['visit_time'],0,5) ?></span>
          <span class="vr-name"><?= htmlspecialchars($v['visitor_name']) ?></span>
          <span class="vr-purpose">
            <?= htmlspecialchars($v['company']) ?>
            <?php if($v['company']): ?> &mdash; <?php endif; ?>
            <?= $purposes[$v['purpose']] ?? $v['purpose'] ?>
            <?php if($v['purpose_detail']): ?> (<?= htmlspecialchars($v['purpose_detail']) ?>)<?php endif; ?>
            <?php if($v['purpose']==='eho_inspection'): ?> <span class="badge-eho">EHO Inspection</span><?php endif; ?>
          </span>
          <span>
            <?php if($v['inducted']): ?><span class="badge-in">Inducted</span><?php endif; ?>
            <?php if($v['signed_out']): ?>
              <span class="badge-out">Out <?= $v['time_out']?substr($v['time_out'],0,5):'' ?></span>
            <?php else: ?>
              <span class="badge-in">On site</span>
            <?php endif; ?>
          </span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function signIn(){
  const name=document.getElementById('v-name').value.trim();if(!name)return;
  const data=new URLSearchParams({ajax:1,action:'sign_in',
    visit_date:document.getElementById('v-date').value,
    visit_time:document.getElementById('v-time').value,
    visitor_name:name,company:document.getElementById('v-company').value,
    purpose:document.getElementById('v-purpose').value,
    purpose_detail:document.getElementById('v-detail').value,
    areas_visited:document.getElementById('v-areas').value,
    recorded_by:document.getElementById('v-by').value,
  });
  if(document.getElementById('v-inducted').checked)data.append('inducted','1');
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),700);});
}
function signOut(id){
  const notes=prompt('Any notes about this visit? (Leave blank if none)');
  if(notes===null)return;
  const data=new URLSearchParams({ajax:1,action:'sign_out',id,time_out:new Date().toTimeString().slice(0,5),notes});
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),700);});
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
function gotoMonth(m,y){window.location.href='?month='+m+'&year='+y;}
</script>
<?php renderNavClose(); ?>
</body>
</html>
