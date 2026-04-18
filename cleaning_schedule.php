<?php
// =====================================================
// cleaning_schedule.php — Cleaning Schedule
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item') {
        $stmt = $pdo->prepare("INSERT INTO cleaning_schedule (item,after_use,every_shift,daily,weekly,other_freq,precautions,method,chemicals,sort_order) VALUES (?,?,?,?,?,?,?,?,?,(SELECT IFNULL(MAX(s.sort_order),0)+1 FROM cleaning_schedule s))");
        $stmt->execute([
            trim($_POST['item']??'New item'),
            isset($_POST['after_use'])?1:0,
            isset($_POST['every_shift'])?1:0,
            isset($_POST['daily'])?1:0,
            isset($_POST['weekly'])?1:0,
            $_POST['other_freq']??'',
            $_POST['precautions']??'',
            $_POST['method']??'',
            $_POST['chemicals']??'',
        ]);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'update_field') {
        $allowed = ['item','after_use','every_shift','daily','weekly','other_freq','precautions','method','chemicals'];
        $field   = $_POST['field']??'';
        if (!in_array($field,$allowed)) { echo json_encode(['status'=>'error']); exit; }
        $pdo->prepare("UPDATE cleaning_schedule SET $field=? WHERE id=?")->execute([$_POST['value']??'', (int)$_POST['id']]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'delete_item') {
        $pdo->prepare("UPDATE cleaning_schedule SET active=0 WHERE id=?")->execute([(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$items = $pdo->query("SELECT * FROM cleaning_schedule WHERE active=1 ORDER BY sort_order,id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cleaning Schedule — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#0d6efd;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}
.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#0d6efd;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.tbl-wrap{overflow-x:auto;}
.cs-table{border-collapse:collapse;width:100%;min-width:900px;font-size:11px;}
.cs-table th{background:#f1f5fd;padding:7px 8px;border:1px solid #dee2e6;font-weight:600;font-size:10px;text-align:center;vertical-align:middle;}
.cs-table th.left{text-align:left;}
.cs-table td{border:1px solid #dee2e6;padding:4px 6px;vertical-align:middle;text-align:center;}
.cs-table td.left{text-align:left;}
.cs-table input[type=checkbox]{accent-color:#0d6efd;cursor:pointer;}
.cs-table input[type=text]{border:none;background:transparent;font-size:11px;font-family:inherit;color:#212529;width:100%;padding:1px 2px;}
.cs-table input[type=text]:focus{outline:1px solid #0d6efd;border-radius:2px;background:#fff;}
.cs-table textarea{border:none;background:transparent;font-size:10px;font-family:inherit;color:#212529;width:100%;resize:none;min-height:40px;padding:1px 2px;}
.cs-table textarea:focus{outline:1px solid #0d6efd;border-radius:2px;background:#fff;}
.del-btn{background:none;border:none;color:#adb5bd;cursor:pointer;font-size:14px;padding:0 3px;}
.del-btn:hover{color:#dc3545;}
.info-box{background:#e7f3ff;border:1px solid #b8d4f5;border-radius:6px;padding:10px 14px;font-size:11px;margin-bottom:12px;}
.info-box h6{color:#0d6efd;margin-bottom:6px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{
  .no-print{display:none!important;}
  body{font-size:8px;}
  .cs-table th,.cs-table td{padding:2px 3px;font-size:7px;}
  .cs-table textarea{min-height:30px;}
  .header{background:#0d6efd!important;-webkit-print-color-adjust:exact;print-color-adjust:exact;}
}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-droplet"></i> Cleaning Schedule</h1>
    <p>SFBB requirement — record what you clean, how you clean it and how often</p>
  </div>

  <div class="info-box no-print">
    <h6><i class="bi bi-info-circle"></i> How to use this schedule</h6>
    Tick the frequency columns that apply to each item. Write the cleaning method in full, including the chemicals used and their dilution rate and contact time.
    Disinfectants and sanitisers must meet <strong>BS EN 1276</strong> or <strong>BS EN 13697</strong> standards.
    Effective cleaning is always carried out in <strong>two stages</strong>: (1) clean to remove visible dirt and grease, then (2) disinfect.
  </div>

  <div class="panel">
    <div class="d-flex justify-content-between align-items-centre mb-3 no-print">
      <h5 class="mb-0">Cleaning items</h5>
      <button class="btn btn-primary btn-sm" onclick="addItem()"><i class="bi bi-plus"></i> Add item</button>
    </div>
    <div class="tbl-wrap">
    <table class="cs-table" id="cs-table">
      <thead>
        <tr>
          <th class="left" style="min-width:130px">Item</th>
          <th style="width:65px">After<br>each use</th>
          <th style="width:65px">Every<br>shift</th>
          <th style="width:55px">Daily</th>
          <th style="width:60px">Weekly</th>
          <th style="width:80px">Other<br>frequency</th>
          <th style="width:110px">Precautions<br>(e.g. wear gloves)</th>
          <th style="min-width:220px">Method of cleaning</th>
          <th style="min-width:120px">Chemicals used</th>
          <th class="no-print" style="width:30px"></th>
        </tr>
      </thead>
      <tbody id="cs-tbody">
        <?php foreach ($items as $row): ?>
        <tr id="row-<?= $row['id'] ?>">
          <td class="left"><input type="text" value="<?= htmlspecialchars($row['item']) ?>" onchange="updateField(<?= $row['id'] ?>,'item',this.value)"></td>
          <td><input type="checkbox" <?= $row['after_use']?'checked':'' ?> onchange="updateField(<?= $row['id'] ?>,'after_use',this.checked?1:0)"></td>
          <td><input type="checkbox" <?= $row['every_shift']?'checked':'' ?> onchange="updateField(<?= $row['id'] ?>,'every_shift',this.checked?1:0)"></td>
          <td><input type="checkbox" <?= $row['daily']?'checked':'' ?> onchange="updateField(<?= $row['id'] ?>,'daily',this.checked?1:0)"></td>
          <td><input type="checkbox" <?= $row['weekly']?'checked':'' ?> onchange="updateField(<?= $row['id'] ?>,'weekly',this.checked?1:0)"></td>
          <td><input type="text" value="<?= htmlspecialchars($row['other_freq']) ?>" placeholder="e.g. Monthly" onchange="updateField(<?= $row['id'] ?>,'other_freq',this.value)"></td>
          <td><input type="text" value="<?= htmlspecialchars($row['precautions']) ?>" placeholder="e.g. Wear gloves" onchange="updateField(<?= $row['id'] ?>,'precautions',this.value)"></td>
          <td><textarea onchange="updateField(<?= $row['id'] ?>,'method',this.value)"><?= htmlspecialchars($row['method']??'') ?></textarea></td>
          <td><input type="text" value="<?= htmlspecialchars($row['chemicals']) ?>" placeholder="Product name, dilution..." onchange="updateField(<?= $row['id'] ?>,'chemicals',this.value)"></td>
          <td class="no-print"><button class="del-btn" onclick="deleteItem(<?= $row['id'] ?>)"><i class="bi bi-trash"></i></button></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="mt-3 no-print d-flex gap-2">
      <button class="btn btn-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print schedule</button>
    </div>
  </div>

  <div class="panel">
    <h5>Cleaning terms — quick reference</h5>
    <div class="row g-2" style="font-size:11px">
      <div class="col-sm-4">
        <strong>Detergent</strong><br>
        A chemical (e.g. washing-up liquid) used to remove grease, dirt and food. Used for the first stage of cleaning.
      </div>
      <div class="col-sm-4">
        <strong>Disinfectant</strong><br>
        A chemical that kills bacteria. Only works effectively on surfaces that have already been cleaned. Must meet BS EN 1276 or BS EN 13697.
      </div>
      <div class="col-sm-4">
        <strong>Sanitiser</strong><br>
        A combined product that acts as both a detergent and a disinfectant. Apply first to clean, then apply again to disinfect.
      </div>
      <div class="col-sm-4 mt-2">
        <strong>Dilution rate</strong><br>
        Follow the manufacturer's instructions on how much water to add. Too much or too little water means the product may not work effectively.
      </div>
      <div class="col-sm-4 mt-2">
        <strong>Contact time</strong><br>
        The time a disinfectant or sanitiser must be left on the surface to kill bacteria. Always follow the manufacturer's stated contact time.
      </div>
      <div class="col-sm-4 mt-2">
        <strong>Two-stage clean</strong><br>
        Stage 1 — clean with detergent to remove grease and dirt. Stage 2 — apply disinfectant and leave for the required contact time.
      </div>
    </div>
  </div>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function addItem(){
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'add_item',item:'New item'})})
    .then(r=>r.json()).then(()=>location.reload());
}
function updateField(id,field,value){
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'update_field',id,field,value})})
    .then(r=>r.json()).then(()=>showStatus());
}
function deleteItem(id){
  if(!confirm('Remove this item from the cleaning schedule?'))return;
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'delete_item',id})})
    .then(()=>document.getElementById('row-'+id).remove());
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
