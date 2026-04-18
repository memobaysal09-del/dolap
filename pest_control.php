<?php
// =====================================================
// pest_control.php — Pest Control Log with Delete & Invoice Upload
// SFBB Digital Management System
// =====================================================
require 'db.php';

// File upload directory
$uploadDir = 'uploads/pest_invoices/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    // DELETE RECORD
    if ($_POST['action'] === 'delete_record') {
        $id = (int)($_POST['id'] ?? 0);
        
        // Get file path before deleting record
        $stmt = $pdo->prepare("SELECT invoice_path FROM pest_control_log WHERE id = ?");
        $stmt->execute([$id]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($record) {
            // Delete file if exists
            if (!empty($record['invoice_path']) && file_exists($record['invoice_path'])) {
                unlink($record['invoice_path']);
            }
            
            // Delete record from database
            $stmt = $pdo->prepare("DELETE FROM pest_control_log WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['status' => 'success', 'message' => 'Record deleted successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Record not found']);
        }
        exit;
    }
    
    // SAVE RECORD
    if ($_POST['action'] === 'save_record') {
        $checks = ['check_interior','check_exterior','check_bins','check_deliveries',
                   'check_walls','check_food_covered','check_contractor','check_actions'];
        $pests  = ['pest_rodent','pest_flies','pest_cockroach','pest_ants','pest_birds','pest_other'];

        $cols = ['check_date','checked_by','contractor','contractor_phone',
                 'last_visit','next_visit','notes'];
        $vals = [
            $_POST['check_date']  ?? date('Y-m-d'),
            $_POST['checked_by']  ?? '',
            $_POST['contractor']  ?? '',
            $_POST['contractor_phone'] ?? '',
            $_POST['last_visit']  ?: null,
            $_POST['next_visit']  ?: null,
            $_POST['notes']       ?? '',
        ];
        
        // File upload handling
        $invoicePath = null;
        if (isset($_FILES['invoice_file']) && $_FILES['invoice_file']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['invoice_file']['type'], $allowedTypes)) {
                echo json_encode(['status' => 'error', 'message' => 'Only JPG, PNG or PDF files are allowed.']);
                exit;
            }
            
            if ($_FILES['invoice_file']['size'] > $maxSize) {
                echo json_encode(['status' => 'error', 'message' => 'File size must be less than 5MB.']);
                exit;
            }
            
            $fileName = uniqid('pest_') . '_' . basename($_FILES['invoice_file']['name']);
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['invoice_file']['tmp_name'], $targetPath)) {
                $invoicePath = $targetPath;
            }
        }
        
        $cols[] = 'invoice_path';
        $vals[] = $invoicePath;
        
        foreach (array_merge($checks, $pests) as $col) {
            $cols[] = $col;
            $vals[] = isset($_POST[$col]) ? 1 : 0;
        }
        $ph   = implode(',', array_fill(0, count($cols), '?'));
        $stmt = $pdo->prepare("INSERT INTO pest_control_log (" . implode(',', $cols) . ") VALUES ($ph)");
        $stmt->execute($vals);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    }
    exit;
}

$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$selectedYear  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

$stmt = $pdo->prepare("SELECT * FROM pest_control_log WHERE MONTH(check_date)=? AND YEAR(check_date)=? ORDER BY check_date DESC");
$stmt->execute([$selectedMonth, $selectedYear]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$latest = $pdo->query("SELECT * FROM pest_control_log ORDER BY check_date DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

$months = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
           7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];

$checkLabels = [
    'check_interior'     => 'Full interior inspection (corners, behind equipment, under shelves)',
    'check_exterior'     => 'External areas and waste zone inspected',
    'check_bins'         => 'Bin lids closed and secure with close-fitting lids',
    'check_deliveries'   => 'Delivery boxes and packaging checked for signs of pests',
    'check_walls'        => 'Walls, floors and frames checked for holes or cracks',
    'check_food_covered' => 'All food stored covered; nothing left on the floor overnight',
    'check_contractor'   => 'Pest contractor contacted or visit report reviewed',
    'check_actions'      => 'All previous contractor action points completed',
];

$pestLabels = [
    'pest_rodent'    => 'Rodents (mice / rats)',
    'pest_flies'     => 'Flies / flying insects',
    'pest_cockroach' => 'Cockroaches',
    'pest_ants'      => 'Ants',
    'pest_birds'     => 'Birds',
    'pest_other'     => 'Other (beetles, weevils etc.)',
];

$pestSigns = [
    'pest_rodent'    => 'Droppings, footprints in dust, gnaw marks, grease smears, holes in walls',
    'pest_flies'     => 'Insect bodies, webs, nests, maggots, droning or buzzing',
    'pest_cockroach' => 'Egg cases, moulted skins, droppings, live insects',
    'pest_ants'      => 'Small piles of sand or soil, live ants, flying ants on hot days',
    'pest_birds'     => 'Feathers, droppings, nests, noise, the birds themselves',
    'pest_other'     => 'Moving insects in dry food, small maggots or larvae',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pest Control Log — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{max-width:900px;margin:10px auto;padding:0 10px;}
.header{background:#198754;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}
.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#198754;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.check-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px;}
.check-item{display:flex;align-items:flex-start;gap:8px;padding:8px 10px;border:1px solid #dee2e6;border-radius:6px;cursor:pointer;transition:all .2s;font-size:11px;}
.check-item:hover{background:#f1f5fd;}
.check-item input[type=checkbox]{accent-color:#198754;width:16px;height:16px;cursor:pointer;flex-shrink:0;margin-top:1px;}
.check-item.checked-item{background:#d1e7dd;border-color:#198754;}
.pest-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;}
.pest-item{border:1px solid #dee2e6;border-radius:6px;padding:8px;cursor:pointer;transition:all .2s;}
.pest-item:hover{background:#fff3cd;border-color:#ffc107;}
.pest-item.pest-found{background:#f8d7da;border-color:#dc3545;}
.pest-item label{font-size:11px;font-weight:600;cursor:pointer;display:block;margin-bottom:2px;}
.pest-item small{font-size:9px;color:#666;line-height:1.3;display:block;}
.pest-item input[type=checkbox]{accent-color:#dc3545;cursor:pointer;}
.record-card{border:1px solid #dee2e6;border-radius:6px;padding:10px;margin-bottom:8px;position:relative;}
.rc-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;}
.rc-date{font-weight:700;color:#198754;font-size:13px;}
.rc-by{color:#6c757d;font-size:11px;}
.check-badge{display:inline-block;padding:1px 6px;border-radius:99px;font-size:9px;margin:1px;}
.cb-ok{background:#d1e7dd;color:#0a3622;}
.cb-no{background:#e9ecef;color:#6c757d;}
.pest-badge{display:inline-block;padding:1px 6px;border-radius:99px;font-size:9px;margin:1px;background:#f8d7da;color:#58151c;}
.month-nav{display:flex;gap:6px;align-items:center;justify-content:center;margin-bottom:10px;flex-wrap:wrap;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
.file-upload-area {
  border: 2px dashed #198754;
  border-radius: 8px;
  padding: 15px;
  text-align: center;
  background: #f8fff9;
  cursor: pointer;
  transition: all 0.3s;
}
.file-upload-area:hover {
  background: #e8f5e9;
  border-color: #145a32;
}
.file-upload-area i {
  font-size: 24px;
  color: #198754;
  margin-bottom: 5px;
}
.file-preview-box {
  margin-top: 10px;
  padding: 8px;
  background: #e8f5e9;
  border-radius: 4px;
  font-size: 11px;
  display: none;
}
.file-preview-box.show {
  display: block;
}
.invoice-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  background: #198754;
  color: white;
  border-radius: 4px;
  font-size: 11px;
  text-decoration: none;
  margin-top: 6px;
}
.invoice-link:hover {
  background: #145a32;
  color: white;
}
.delete-btn {
  position: absolute;
  top: 10px;
  right: 10px;
  background: #dc3545;
  color: white;
  border: none;
  border-radius: 4px;
  padding: 4px 10px;
  font-size: 11px;
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.2s;
}
.record-card:hover .delete-btn {
  opacity: 1;
}
.delete-btn:hover {
  background: #bb2d3b;
}
@media(max-width:576px){
  .check-grid{grid-template-columns:1fr;}
  .pest-grid{grid-template-columns:1fr 1fr;}
  .delete-btn {opacity: 1; position: static; float: right; margin-top: -5px;}
}
@media print{.no-print{display:none!important;}body{font-size:9px;}.panel{box-shadow:none;border:1px solid #ccc;}.delete-btn{display:none!important;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-bug"></i> Pest Control Log</h1>
    <p>Regular pest monitoring — Safer Food Better Business requirement</p>
  </div>

  <div class="month-nav no-print">
    <select class="form-select form-select-sm" style="width:130px" onchange="gotoMonth(this.value,<?= $selectedYear ?>)">
      <?php foreach ($months as $n => $name): ?>
        <option value="<?= $n ?>" <?= $n==$selectedMonth?'selected':'' ?>><?= $name ?></option>
      <?php endforeach; ?>
    </select>
    <select class="form-select form-select-sm" style="width:80px" onchange="gotoMonth(<?= $selectedMonth ?>,this.value)">
      <?php for ($y=date('Y')-3;$y<=date('Y')+1;$y++): ?>
        <option value="<?= $y ?>" <?= $y==$selectedYear?'selected':'' ?>><?= $y ?></option>
      <?php endfor; ?>
    </select>
    <button class="btn btn-outline-success btn-sm" onclick="gotoMonth(<?= date('n') ?>,<?= date('Y') ?>)">This month</button>
  </div>

  <!-- NEW RECORD FORM -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> New Pest Control Record</h5>
    <div class="row g-2 mb-3">
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Date of check</label>
        <input type="date" class="form-control form-control-sm" id="f-check-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Checked by</label>
        <input type="text" class="form-control form-control-sm" id="f-checked-by" placeholder="Full name">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Pest contractor name</label>
        <input type="text" class="form-control form-control-sm" id="f-contractor" value="<?= htmlspecialchars($latest['contractor'] ?? '') ?>" placeholder="Company name">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Contractor telephone</label>
        <input type="text" class="form-control form-control-sm" id="f-contractor-phone" value="<?= htmlspecialchars($latest['contractor_phone'] ?? '') ?>">
      </div>
    </div>
    
    <div class="row g-2 mb-3">
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Contractor's last visit</label>
        <input type="date" class="form-control form-control-sm" id="f-last-visit" value="<?= $latest['last_visit'] ?? '' ?>">
      </div>
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Next scheduled visit</label>
        <input type="date" class="form-control form-control-sm" id="f-next-visit" value="<?= $latest['next_visit'] ?? '' ?>">
      </div>
    </div>

    <!-- INVOICE UPLOAD AREA -->
    <div class="mb-3">
      <label class="form-label" style="font-size:11px; font-weight:600; color:#198754;">
        <i class="bi bi-paperclip"></i> Upload Invoice or Report
      </label>
      <div class="file-upload-area" onclick="document.getElementById('f-invoice').click()">
        <i class="bi bi-cloud-upload"></i>
        <div style="font-size:12px; color:#333;">Drag & drop PDF, JPG or PNG here or click to browse</div>
        <div style="font-size:10px; color:#666;">Maximum file size: 5MB</div>
        <input type="file" id="f-invoice" style="display:none;" accept=".pdf,.jpg,.jpeg,.png" onchange="handleFileSelect(this)">
      </div>
      <div class="file-preview-box" id="filePreviewBox">
        <i class="bi bi-file-earmark-check-fill" style="color:#198754;"></i>
        <span id="selectedFileName"></span>
        <button type="button" class="btn btn-sm btn-link text-danger" style="font-size:10px; padding:0; margin-left:10px;" onclick="clearFile()">Remove</button>
      </div>
    </div>

    <h6 style="font-size:12px;font-weight:600;margin-bottom:8px">Checks completed</h6>
    <div class="check-grid mb-3">
      <?php foreach ($checkLabels as $key => $label): ?>
      <div class="check-item" onclick="toggleCheckItem(this)">
        <input type="checkbox" name="<?= $key ?>" id="<?= $key ?>">
        <label for="<?= $key ?>" style="cursor:pointer;margin:0"><?= $label ?></label>
      </div>
      <?php endforeach; ?>
    </div>

    <h6 style="font-size:12px;font-weight:600;margin-bottom:8px">Evidence of pests found?</h6>
    <p style="font-size:10px;color:#6c757d;margin-bottom:6px">Tick any types where evidence was found. If none, leave all unticked.</p>
    <div class="pest-grid mb-3">
      <?php foreach ($pestLabels as $key => $label): ?>
      <div class="pest-item" onclick="togglePestItem(this)">
        <div style="display:flex;align-items:center;gap:6px">
          <input type="checkbox" name="<?= $key ?>" id="<?= $key ?>">
          <label for="<?= $key ?>"><?= $label ?></label>
        </div>
        <small><?= $pestSigns[$key] ?></small>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="mb-3">
      <label class="form-label" style="font-size:11px">Observations and actions taken</label>
      <textarea class="form-control form-control-sm" id="f-notes" rows="3"
        placeholder="Describe any issues found, what action was taken and when it will be resolved..."></textarea>
    </div>

    <div class="alert alert-warning" style="font-size:11px;padding:8px 12px">
      <strong>If you find evidence of a pest infestation:</strong> Contact your pest contractor immediately.
      If any equipment, surfaces or food may have been contaminated, wash, disinfect and dry them.
      Throw away any food that may have been touched by pests. Write details in the diary.
    </div>

    <button class="btn btn-success btn-sm" onclick="saveRecord()">
      <i class="bi bi-save"></i> Save Record
    </button>
  </div>

  <!-- RECORDS -->
  <div class="panel">
    <h5><i class="bi bi-clock-history"></i> Records — <?= $months[$selectedMonth] ?> <?= $selectedYear ?></h5>
    <?php if (empty($records)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No records for this month.</p>
    <?php else: ?>
      <?php foreach ($records as $r): ?>
      <div class="record-card" id="record-<?= $r['id'] ?>">
        <button class="delete-btn no-print" onclick="deleteRecord(<?= $r['id'] ?>)" title="Delete this record">
          <i class="bi bi-trash"></i> Delete
        </button>
        <div class="rc-header">
          <span class="rc-date"><?= date('d M Y', strtotime($r['check_date'])) ?></span>
          <span class="rc-by">
            <?= htmlspecialchars($r['checked_by']) ?>
            <?php if ($r['contractor']): ?> &middot; <?= htmlspecialchars($r['contractor']) ?><?php endif; ?>
            <?php if ($r['next_visit']): ?> &middot; Next visit: <?= date('d M Y', strtotime($r['next_visit'])) ?><?php endif; ?>
          </span>
        </div>
        <div style="margin-bottom:4px">
          <?php foreach ($checkLabels as $key => $label): ?>
            <span class="check-badge <?= $r[$key] ? 'cb-ok' : 'cb-no' ?>">
              <?= $r[$key] ? '&#10003;' : '&ndash;' ?> <?= strtok($label,' ') ?>
            </span>
          <?php endforeach; ?>
        </div>
        <?php $anyPest = false; foreach ($pestLabels as $k => $l) { if ($r[$k]) { $anyPest=true; break; } } ?>
        <?php if ($anyPest): ?>
          <div style="margin-bottom:4px">
            <strong style="color:#dc3545;font-size:10px">Evidence found: </strong>
            <?php foreach ($pestLabels as $key => $label): ?>
              <?php if ($r[$key]): ?><span class="pest-badge"><?= $label ?></span><?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div><span class="check-badge cb-ok">&#10003; No evidence of pests found</span></div>
        <?php endif; ?>
        <?php if ($r['notes']): ?>
          <div style="color:#555;font-size:11px;margin-top:6px;padding-top:6px;border-top:1px solid #f0f0f0">
            <?= nl2br(htmlspecialchars($r['notes'])) ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($r['invoice_path'])): ?>
          <div style="margin-top:8px;">
            <a href="<?= htmlspecialchars($r['invoice_path']) ?>" target="_blank" class="invoice-link">
              <i class="bi bi-file-earmark-text"></i> 
              <?php echo (stripos($r['invoice_path'], '.pdf') !== false) ? 'View Invoice (PDF)' : 'View Invoice (Image)'; ?>
              <i class="bi bi-box-arrow-up-right" style="font-size:9px;"></i>
            </a>
          </div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

</div>

<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="status-msg alert alert-danger" id="errorMsg" style="background:#f8d7da;color:#721c24;display:none;"></div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleCheckItem(el){const cb=el.querySelector('input[type=checkbox]');cb.checked=!cb.checked;el.classList.toggle('checked-item',cb.checked);}
function togglePestItem(el){const cb=el.querySelector('input[type=checkbox]');cb.checked=!cb.checked;el.classList.toggle('pest-found',cb.checked);}

function handleFileSelect(input) {
  const previewBox = document.getElementById('filePreviewBox');
  const fileNameSpan = document.getElementById('selectedFileName');
  
  if (input.files && input.files[0]) {
    const file = input.files[0];
    const sizeMB = (file.size / 1024 / 1024).toFixed(2);
    fileNameSpan.innerHTML = '<strong>' + file.name + '</strong> (' + sizeMB + ' MB)';
    previewBox.classList.add('show');
  } else {
    previewBox.classList.remove('show');
  }
}

function clearFile() {
  document.getElementById('f-invoice').value = '';
  document.getElementById('filePreviewBox').classList.remove('show');
}

function saveRecord(){
  const formData = new FormData();
  formData.append('ajax', '1');
  formData.append('action', 'save_record');
  formData.append('check_date', document.getElementById('f-check-date').value);
  formData.append('checked_by', document.getElementById('f-checked-by').value);
  formData.append('contractor', document.getElementById('f-contractor').value);
  formData.append('contractor_phone', document.getElementById('f-contractor-phone').value);
  formData.append('last_visit', document.getElementById('f-last-visit').value);
  formData.append('next_visit', document.getElementById('f-next-visit').value);
  formData.append('notes', document.getElementById('f-notes').value);
  
  // Add file if selected
  const fileInput = document.getElementById('f-invoice');
  if (fileInput.files && fileInput.files[0]) {
    formData.append('invoice_file', fileInput.files[0]);
  }
  
  // Add checkboxes
  document.querySelectorAll('.check-item input:checked, .pest-item input:checked').forEach(cb => {
    formData.append(cb.name, '1');
  });
  
  fetch(window.location.href, {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.status === 'error') {
      showError(data.message);
    } else {
      showStatus();
      setTimeout(() => location.reload(), 800);
    }
  })
  .catch(err => {
    showError('An error occurred: ' + err.message);
  });
}

function deleteRecord(id) {
  if (!confirm('Are you sure you want to delete this record? This action cannot be undone and any attached invoice will be permanently deleted.')) {
    return;
  }
  
  const formData = new FormData();
  formData.append('ajax', '1');
  formData.append('action', 'delete_record');
  formData.append('id', id);
  
  fetch(window.location.href, {
    method: 'POST',
    body: formData
  })
  .then(r => r.json())
  .then(data => {
    if (data.status === 'error') {
      showError(data.message);
    } else {
      // Remove the record card from DOM with animation
      const card = document.getElementById('record-' + id);
      card.style.opacity = '0';
      card.style.transform = 'translateX(-20px)';
      setTimeout(() => {
        card.remove();
        showStatus();
      }, 300);
    }
  })
  .catch(err => {
    showError('Failed to delete record: ' + err.message);
  });
}

function showStatus(){
  const m = document.getElementById('statusMsg');
  m.style.display = 'block';
  setTimeout(() => m.style.display = 'none', 2000);
}

function showError(msg){
  const m = document.getElementById('errorMsg');
  m.textContent = msg;
  m.style.display = 'block';
  setTimeout(() => m.style.display = 'none', 3000);
}

function gotoMonth(m,y){window.location.href='?month='+m+'&year='+y;}
</script>
<?php renderNavClose(); ?>
</body>
</html>