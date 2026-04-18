<?php
// waste_oil.php — Waste Oil Log 🫙
require 'db.php';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `waste_oil_log` (
        `id`               INT AUTO_INCREMENT PRIMARY KEY,
        `collection_date`  DATE NOT NULL,
        `collector`        VARCHAR(200) DEFAULT '',
        `quantity_litres`  DECIMAL(8,2) DEFAULT NULL,
        `invoice_path`     VARCHAR(500) DEFAULT NULL,
        `notes`            VARCHAR(300) DEFAULT '',
        `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) {}

$uploadDir = 'uploads/waste_oil/';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0755, true); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {

    if ($_POST['action'] === 'delete') {
        $id   = (int)$_POST['id'];
        $stmt = $pdo->prepare("SELECT invoice_path FROM waste_oil_log WHERE id=?");
        $stmt->execute([$id]);
        $row  = $stmt->fetch();
        if ($row && !empty($row['invoice_path']) && file_exists($row['invoice_path'])) {
            unlink($row['invoice_path']);
        }
        $pdo->prepare("DELETE FROM waste_oil_log WHERE id=?")->execute([$id]);
        echo json_encode(['status'=>'success']);
        exit;
    }

    if ($_POST['action'] === 'save') {
        $invoicePath = null;
        if (isset($_FILES['invoice_file']) && $_FILES['invoice_file']['error'] === UPLOAD_ERR_OK) {
            $allowed = array('image/jpeg','image/png','image/jpg','application/pdf');
            if (in_array($_FILES['invoice_file']['type'], $allowed) && $_FILES['invoice_file']['size'] <= 5*1024*1024) {
                $name   = uniqid('oil_') . '_' . basename($_FILES['invoice_file']['name']);
                $target = $uploadDir . $name;
                if (move_uploaded_file($_FILES['invoice_file']['tmp_name'], $target)) {
                    $invoicePath = $target;
                }
            }
        }
        $qty = $_POST['quantity_litres'] !== '' ? (float)$_POST['quantity_litres'] : null;
        $pdo->prepare("INSERT INTO waste_oil_log (collection_date,collector,quantity_litres,invoice_path,notes) VALUES (?,?,?,?,?)")
            ->execute([$_POST['collection_date']??date('Y-m-d'), $_POST['collector']??'', $qty, $invoicePath, $_POST['notes']??'']);
        echo json_encode(['status'=>'success']);
        exit;
    }
}

$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$selectedYear  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

$stmt = $pdo->prepare("SELECT * FROM waste_oil_log WHERE MONTH(collection_date)=? AND YEAR(collection_date)=? ORDER BY collection_date DESC");
$stmt->execute([$selectedMonth, $selectedYear]);
$records = $stmt->fetchAll();

$months = array(1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
                7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December');
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Waste Oil Log 🫙</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#fd7e14;color:#fff;padding:10px;border-radius:8px;margin-bottom:12px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin:0;}
.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#fd7e14;margin-bottom:12px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.upload-area{border:2px dashed #fd7e14;border-radius:8px;padding:16px;text-align:center;background:#fff9f5;cursor:pointer;}
.upload-area:hover{background:#fff3e0;}
.upload-area i{font-size:22px;color:#fd7e14;}
.upload-preview{margin-top:8px;padding:7px 10px;background:#ffe5cc;border-radius:5px;font-size:11px;display:none;}
.upload-preview.show{display:flex;align-items:center;gap:8px;}
.record-row{display:flex;align-items:center;gap:10px;padding:8px 10px;border:1px solid #dee2e6;border-left:4px solid #fd7e14;border-radius:0 6px 6px 0;margin-bottom:6px;font-size:12px;}
.record-date{font-weight:700;color:#fd7e14;min-width:90px;}
.record-qty{background:#fff3e0;color:#7c3700;padding:2px 10px;border-radius:99px;font-size:11px;font-weight:600;white-space:nowrap;}
.record-collector{flex:1;color:#555;}
.invoice-btn{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;background:#fd7e14;color:#fff;border-radius:4px;font-size:10px;text-decoration:none;white-space:nowrap;}
.invoice-btn:hover{background:#e06900;color:#fff;}
.del-btn{background:none;border:none;color:#adb5bd;cursor:pointer;font-size:15px;padding:0 4px;}
.del-btn:hover{color:#dc3545;}
.month-nav{display:flex;gap:6px;align-items:center;justify-content:center;margin-bottom:10px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:999;display:none;font-size:12px;padding:5px 12px;}
@media print{.no-print{display:none!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header">
    <h1>🫙 Waste Oil Collection Log</h1>
    <p>Record of used cooking oil collections</p>
  </div>

  <!-- Month nav -->
  <div class="month-nav no-print">
    <select class="form-select form-select-sm" style="width:130px" onchange="gotoMonth(this.value,<?= $selectedYear ?>)">
      <?php foreach ($months as $n=>$name): ?>
        <option value="<?= $n ?>" <?= $n==$selectedMonth?'selected':'' ?>><?= $name ?></option>
      <?php endforeach; ?>
    </select>
    <select class="form-select form-select-sm" style="width:80px" onchange="gotoMonth(<?= $selectedMonth ?>,this.value)">
      <?php for ($y=date('Y')-3;$y<=date('Y')+1;$y++): ?>
        <option value="<?= $y ?>" <?= $y==$selectedYear?'selected':'' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
    <button class="btn btn-outline-warning btn-sm" onclick="gotoMonth(<?= date('n') ?>,<?= date('Y') ?>)">Today</button>
  </div>

  <!-- Add form -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> New Collection</h5>
    <div class="row g-2 mb-3">
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Date</label>
        <input type="date" class="form-control form-control-sm" id="f-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Collector / company</label>
        <input type="text" class="form-control form-control-sm" id="f-collector" placeholder="Company name">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Quantity (litres)</label>
        <input type="number" class="form-control form-control-sm" id="f-qty" step="0.1" placeholder="e.g. 25">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Notes (optional)</label>
        <input type="text" class="form-control form-control-sm" id="f-notes" placeholder="">
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label" style="font-size:11px;font-weight:600">
        <i class="bi bi-paperclip"></i> Invoice / receipt (optional)
      </label>
      <div class="upload-area" onclick="document.getElementById('f-invoice').click()">
        <i class="bi bi-cloud-upload"></i>
        <div style="font-size:11px;color:#555;margin-top:4px">Click to upload PDF, JPG or PNG &mdash; max 5MB</div>
        <input type="file" id="f-invoice" style="display:none" accept=".pdf,.jpg,.jpeg,.png" onchange="handleFile(this)">
      </div>
      <div class="upload-preview" id="preview">
        <i class="bi bi-file-earmark-check" style="color:#fd7e14;font-size:16px"></i>
        <span id="fileName" style="flex:1"></span>
        <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="clearFile()">Remove</button>
      </div>
    </div>

    <button class="btn btn-warning btn-sm text-white" onclick="save()">
      <i class="bi bi-save"></i> Save
    </button>
  </div>

  <!-- Records -->
  <div class="panel">
    <h5><i class="bi bi-clock-history"></i> <?= $months[$selectedMonth] ?> <?= $selectedYear ?></h5>
    <?php if (empty($records)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No records this month.</p>
    <?php else: ?>
      <?php foreach ($records as $r): ?>
      <div class="record-row" id="row-<?= $r['id'] ?>">
        <span class="record-date"><?= date('d M Y', strtotime($r['collection_date'])) ?></span>
        <?php if ($r['quantity_litres']): ?>
          <span class="record-qty">🫙 <?= number_format((float)$r['quantity_litres'],1) ?> L</span>
        <?php endif; ?>
        <span class="record-collector"><?= htmlspecialchars($r['collector']) ?></span>
        <?php if ($r['notes']): ?><span style="color:#aaa;font-size:11px"><?= htmlspecialchars($r['notes']) ?></span><?php endif; ?>
        <?php if (!empty($r['invoice_path'])): ?>
          <a href="<?= htmlspecialchars($r['invoice_path']) ?>" target="_blank" class="invoice-btn">
            <i class="bi bi-file-earmark-text"></i> Invoice
          </a>
        <?php endif; ?>
        <button class="del-btn no-print" onclick="del(<?= $r['id'] ?>)" title="Delete"><i class="bi bi-trash"></i></button>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:999">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function handleFile(input){
  const p=document.getElementById('preview'), n=document.getElementById('fileName');
  if(input.files&&input.files[0]){n.textContent=input.files[0].name;p.classList.add('show');}
  else p.classList.remove('show');
}
function clearFile(){document.getElementById('f-invoice').value='';document.getElementById('preview').classList.remove('show');}

function save(){
  const fd=new FormData();
  fd.append('ajax','1'); fd.append('action','save');
  fd.append('collection_date', document.getElementById('f-date').value);
  fd.append('collector',       document.getElementById('f-collector').value);
  fd.append('quantity_litres', document.getElementById('f-qty').value);
  fd.append('notes',           document.getElementById('f-notes').value);
  const fi=document.getElementById('f-invoice');
  if(fi.files&&fi.files[0]) fd.append('invoice_file', fi.files[0]);
  fetch(window.location.href,{method:'POST',body:fd})
    .then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),800);});
}

function del(id){
  if(!confirm('Delete this record?'))return;
  const fd=new FormData(); fd.append('ajax','1'); fd.append('action','delete'); fd.append('id',id);
  fetch(window.location.href,{method:'POST',body:fd}).then(r=>r.json()).then(()=>{
    const row=document.getElementById('row-'+id);
    row.style.opacity='0'; setTimeout(()=>row.remove(),250);
  });
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';setTimeout(()=>m.style.display='none',2000);}
function gotoMonth(m,y){window.location.href='?month='+m+'&year='+y;}
</script>
<?php renderNavClose(); ?>
</body>
</html>
