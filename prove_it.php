<?php
// =====================================================
// prove_it.php — Prove It: Temperature Probe Records
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_record') {
        $temp   = $_POST['temperature'] !== '' ? (float)$_POST['temperature'] : null;
        $method = $_POST['safe_method'] ?? '';
        $target = $_POST['target_temp'] ?? '';

        // Auto-determine pass/fail
        $result = 'pass';
        if ($temp !== null) {
            if (str_contains($target,'≥63') && $temp < 63)   $result='fail';
            if (str_contains($target,'≥75') && $temp < 75)   $result='fail';
            if (str_contains($target,'≤5')  && $temp > 5)    $result='fail';
            if (str_contains($target,'≤8')  && $temp > 8)    $result='fail';
            if (str_contains($target,'≤-18')&& $temp > -18)  $result='fail';
            if ($_POST['result_override']??'' === 'fail') $result='fail';
        }

        $pdo->prepare("INSERT INTO prove_it_records (check_date,check_time,safe_method,dish_desc,temperature,target_temp,result,checked_by,action_taken) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([
                $_POST['check_date']   ?? date('Y-m-d'),
                $_POST['check_time']   ?? date('H:i'),
                $method,
                $_POST['dish_desc']    ?? '',
                $temp,
                $target,
                $result,
                $_POST['checked_by']   ?? '',
                $_POST['action_taken'] ?? '',
            ]);
        echo json_encode(['status'=>'success','result'=>$result]);

    } elseif ($action === 'delete_record') {
        $pdo->prepare("DELETE FROM prove_it_records WHERE id=?")->execute([(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$selectedMonth = isset($_GET['month'])?(int)$_GET['month']:(int)date('n');
$selectedYear  = isset($_GET['year']) ?(int)$_GET['year'] :(int)date('Y');

$stmt = $pdo->prepare("SELECT * FROM prove_it_records WHERE MONTH(check_date)=? AND YEAR(check_date)=? ORDER BY check_date DESC,check_time DESC");
$stmt->execute([$selectedMonth,$selectedYear]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$months=[1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
         7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];

$safeMethods = [
    'Cooking — poultry (whole birds)'  => '≥75°C in thickest part (between leg and breast)',
    'Cooking — pork / rolled joints'   => '≥75°C in the centre',
    'Cooking — burgers / sausages'     => '≥75°C in the centre, no pink',
    'Cooking — beef/lamb (rare whole cut)' => 'Outside surfaces fully cooked',
    'Cooking — liver and offal'        => '≥75°C in the centre, no pink',
    'Cooking — liquid dishes (gravy, soups, stews)' => '≥75°C in several places',
    'Cooking — combination dishes'     => '≥75°C in the centre',
    'Cooking — fish'                   => '≥75°C in the centre, colour and texture changed',
    'Reheating'                        => '≥75°C in the centre (reheat once only)',
    'Hot holding'                      => '≥63°C throughout',
    'Chilling — chilled storage'       => '≤5°C (equipment set), ≤8°C (food)',
    'Chilling — display unit'          => '≤8°C',
    'Chilling — chilling down hot food'=> 'Food chilled to ≤8°C within 90 minutes',
    'Freezing'                         => '≤-18°C',
    'Probe calibration check (ice water)' => '-1°C to +1°C',
    'Probe calibration check (boiling water)' => '99°C to 101°C',
];

$timeTempCombinations = [
    '80°C for at least 6 seconds',
    '75°C for at least 30 seconds',
    '70°C for at least 2 minutes',
    '65°C for at least 10 minutes',
    '60°C for at least 45 minutes',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Prove It — Temperature Records — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#fd7e14;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#fd7e14;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.temp-display{font-size:48px;font-weight:700;text-align:center;padding:14px 0;border-radius:8px;margin-bottom:12px;transition:all .3s;}
.temp-pass{background:#d1e7dd;color:#0a3622;}
.temp-fail{background:#f8d7da;color:#58151c;}
.temp-neutral{background:#f8f9fa;color:#212529;}
.record-row{display:flex;align-items:center;gap:10px;padding:8px 10px;border:1px solid #dee2e6;border-radius:6px;margin-bottom:5px;font-size:11px;}
.rr-temp{font-size:16px;font-weight:700;min-width:60px;text-align:center;}
.rr-pass{color:#198754;}
.rr-fail{color:#dc3545;}
.rr-method{flex:1;}
.rr-meta{color:#6c757d;font-size:10px;text-align:right;}
.ref-table{width:100%;border-collapse:collapse;font-size:11px;}
.ref-table th,.ref-table td{border:1px solid #dee2e6;padding:6px 8px;}
.ref-table th{background:#fff3cd;font-weight:600;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
.month-nav{display:flex;gap:6px;align-items:center;justify-content:center;margin-bottom:10px;flex-wrap:wrap;}
@media print{.no-print{display:none!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-thermometer"></i> Prove It — Temperature Probe Records</h1>
    <p>Record temperature checks to prove your safe methods are working correctly</p>
  </div>

  <!-- ENTRY FORM -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Record a temperature check</h5>

    <div class="row g-2 mb-3">
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Date</label>
        <input type="date" class="form-control form-control-sm" id="p-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Time</label>
        <input type="time" class="form-control form-control-sm" id="p-time" value="<?= date('H:i') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Safe method</label>
        <select class="form-select form-select-sm" id="p-method" onchange="setTarget()">
          <option value="">— select —</option>
          <?php foreach($safeMethods as $m=>$t): ?>
            <option value="<?= htmlspecialchars($m) ?>" data-target="<?= htmlspecialchars($t) ?>"><?= $m ?></option>
          <?php endforeach; ?>
          <option value="Other">Other (enter below)</option>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Checked by</label>
        <input type="text" class="form-control form-control-sm" id="p-by" placeholder="Name">
      </div>
    </div>

    <div class="row g-2 mb-3">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Dish / food description</label>
        <input type="text" class="form-control form-control-sm" id="p-dish" placeholder="e.g. Roast chicken, beef burger, fridge 1...">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Target / expected temperature</label>
        <input type="text" class="form-control form-control-sm" id="p-target" placeholder="e.g. ≥75°C">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Pass or fail</label>
        <select class="form-select form-select-sm" id="p-result-override">
          <option value="">Auto-detect from temperature</option>
          <option value="pass">Pass</option>
          <option value="fail">Fail</option>
        </select>
      </div>
    </div>

    <!-- Temperature entry -->
    <div class="row g-2 mb-3 align-items-end">
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Temperature recorded (°C)</label>
        <input type="number" class="form-control" id="p-temp" step="0.1" placeholder="e.g. 76.4" style="font-size:24px;text-align:center;font-weight:700" oninput="updateDisplay()">
      </div>
      <div class="col-sm-9">
        <div class="temp-display temp-neutral" id="temp-display">— °C</div>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label" style="font-size:11px">Action taken (if temperature not reached or if failed)</label>
      <textarea class="form-control form-control-sm" id="p-action" rows="2" placeholder="e.g. Continued cooking for 5 minutes — re-probed at 79.2°C / Dish discarded..."></textarea>
    </div>

    <button class="btn btn-warning btn-sm text-white" onclick="saveRecord()"><i class="bi bi-save"></i> Save temperature record</button>
  </div>

  <!-- MONTH RECORDS -->
  <div class="panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="mb-0">Temperature records — <?= $months[$selectedMonth] ?> <?= $selectedYear ?></h5>
      <div class="d-flex gap-2 no-print">
        <select class="form-select form-select-sm" style="width:120px" onchange="gotoMonth(this.value,<?= $selectedYear ?>)">
          <?php foreach($months as $n=>$name): ?>
            <option value="<?= $n ?>" <?= $n==$selectedMonth?'selected':'' ?>><?= $name ?></option>
          <?php endforeach; ?>
        </select>
        <select class="form-select form-select-sm" style="width:75px" onchange="gotoMonth(<?= $selectedMonth ?>,this.value)">
          <?php for($y=date('Y')-3;$y<=date('Y')+1;$y++): ?>
            <option value="<?= $y ?>" <?= $y==$selectedYear?'selected':'' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
    </div>

    <?php if(empty($records)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No records this month.</p>
    <?php else: ?>
      <?php foreach($records as $r): ?>
      <div class="record-row">
        <div class="rr-temp <?= $r['result']==='pass'?'rr-pass':'rr-fail' ?>">
          <?= $r['temperature']!==null ? number_format((float)$r['temperature'],1).'°C' : '—' ?>
        </div>
        <div class="rr-method">
          <div style="font-weight:600"><?= htmlspecialchars($r['safe_method']) ?></div>
          <div style="color:#6c757d"><?= htmlspecialchars($r['dish_desc']) ?> &middot; Target: <?= htmlspecialchars($r['target_temp']) ?></div>
          <?php if($r['action_taken']): ?><div style="color:#dc3545"><?= htmlspecialchars($r['action_taken']) ?></div><?php endif; ?>
        </div>
        <div class="rr-meta">
          <div><?= date('d/m/Y',strtotime($r['check_date'])) ?> <?= substr($r['check_time'],0,5) ?></div>
          <div><?= htmlspecialchars($r['checked_by']) ?></div>
          <span class="<?= $r['result']==='pass'?'badge bg-success':'badge bg-danger' ?>"><?= ucfirst($r['result']) ?></span>
        </div>
        <button class="btn btn-link btn-sm text-danger no-print p-0" onclick="deleteRecord(<?= $r['id'] ?>)"><i class="bi bi-trash"></i></button>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- REFERENCE -->
  <div class="panel">
    <h5>Safe cooking time / temperature combinations</h5>
    <p style="font-size:11px;color:#6c757d">Any of these time and temperature combinations will make food safe. The higher the temperature, the shorter the time needed.</p>
    <table class="ref-table">
      <thead><tr><th>Temperature</th><th>Time at temperature</th></tr></thead>
      <tbody>
        <?php foreach($timeTempCombinations as $combo): ?>
        <tr><td><?= $combo ?></td><td>Probe must be held in the centre of the food (or thickest part) for this duration</td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="mt-3" style="font-size:11px">
      <strong>Cleaning and disinfecting the probe:</strong>
      Always clean and disinfect your probe before inserting it into food, and again after use. Use single-use probe wipes (BS EN 1276).
      Never use a probe that is damaged or has a low battery. Store the probe safely — avoid leaving it in the fridge, freezer or on hot surfaces.
    </div>
  </div>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setTarget(){
  const sel=document.getElementById('p-method');
  const opt=sel.options[sel.selectedIndex];
  document.getElementById('p-target').value=opt.dataset.target||'';
  updateDisplay();
}
function updateDisplay(){
  const v=parseFloat(document.getElementById('p-temp').value);
  const el=document.getElementById('temp-display');
  if(isNaN(v)){el.className='temp-display temp-neutral';el.textContent='— °C';return;}
  el.textContent=v.toFixed(1)+' °C';
  const target=document.getElementById('p-target').value;
  let pass=true;
  if(target.includes('≥63')&&v<63)pass=false;
  if(target.includes('≥75')&&v<75)pass=false;
  if(target.includes('≤5')&&v>5)pass=false;
  if(target.includes('≤8')&&v>8)pass=false;
  if(target.includes('≤-18')&&v>-18)pass=false;
  el.className='temp-display '+(pass?'temp-pass':'temp-fail');
}
function saveRecord(){
  const data=new URLSearchParams({
    ajax:1,action:'save_record',
    check_date:document.getElementById('p-date').value,
    check_time:document.getElementById('p-time').value,
    safe_method:document.getElementById('p-method').value,
    dish_desc:document.getElementById('p-dish').value,
    temperature:document.getElementById('p-temp').value,
    target_temp:document.getElementById('p-target').value,
    result_override:document.getElementById('p-result-override').value,
    checked_by:document.getElementById('p-by').value,
    action_taken:document.getElementById('p-action').value,
  });
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),800);});
}
function deleteRecord(id){
  if(!confirm('Delete this record?'))return;
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'delete_record',id})}).then(()=>location.reload());
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
function gotoMonth(m,y){window.location.href='?month='+m+'&year='+y;}
</script>
<?php renderNavClose(); ?>
</body>
</html>
