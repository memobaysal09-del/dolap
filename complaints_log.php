<?php
// =====================================================
// complaints_log.php — Food Safety Complaints Log
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $pdo->prepare("INSERT INTO complaints_log (complaint_date,customer_name,contact,complaint_type,description,dish_involved,date_of_incident,immediate_action,investigation,root_cause,corrective_action,authority_notified,handled_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                $_POST['complaint_date']    ?? date('Y-m-d'),
                $_POST['customer_name']     ?? 'Anonymous',
                $_POST['contact']           ?? '',
                $_POST['complaint_type']    ?? 'other',
                $_POST['description']       ?? '',
                $_POST['dish_involved']     ?? '',
                $_POST['date_of_incident']  ?: null,
                $_POST['immediate_action']  ?? '',
                $_POST['investigation']     ?? '',
                $_POST['root_cause']        ?? '',
                $_POST['corrective_action'] ?? '',
                isset($_POST['authority_notified']) ? 1 : 0,
                $_POST['handled_by']        ?? '',
            ]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'resolve') {
        $pdo->prepare("UPDATE complaints_log SET resolved=1,resolved_date=? WHERE id=?")->execute([date('Y-m-d'),(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$complaints = $pdo->query("SELECT * FROM complaints_log ORDER BY complaint_date DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);

$types = [
    'food_poisoning'   => 'Alleged food poisoning',
    'allergic_reaction'=> 'Alleged allergic reaction',
    'foreign_body'     => 'Foreign body found in food',
    'quality'          => 'Food quality (taste, appearance, temperature)',
    'labelling'        => 'Labelling or allergen information incorrect',
    'other'            => 'Other',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Complaints Log — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#fd7e14;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#fd7e14;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.complaint-card{border-left:4px solid #fd7e14;border-radius:0 6px 6px 0;border:1px solid #dee2e6;border-left:4px solid #fd7e14;padding:10px 12px;margin-bottom:8px;font-size:11px;}
.complaint-card.resolved{border-left-color:#198754;opacity:.85;}
.cc-type{background:#ffe5cc;color:#7c3700;padding:2px 8px;border-radius:99px;font-size:9px;}
.cc-resolved{background:#d1e7dd;color:#0a3622;padding:2px 8px;border-radius:99px;font-size:10px;}
.cc-open{background:#f8d7da;color:#58151c;padding:2px 8px;border-radius:99px;font-size:10px;}
.urgent-box{background:#f8d7da;border:1px solid #f5c2c7;border-radius:8px;padding:10px 14px;margin-bottom:12px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-chat-square-text"></i> Food Safety Complaints Log</h1>
    <p>Record all food safety complaints — required under SFBB Management section</p>
  </div>

  <div class="urgent-box no-print">
    <strong style="color:#58151c"><i class="bi bi-exclamation-triangle-fill"></i> Urgent: If a customer reports food poisoning or a severe allergic reaction</strong>
    <ul style="font-size:11px;color:#58151c;padding-left:16px;margin:4px 0 0">
      <li>Take the complaint seriously — do not dismiss it</li>
      <li>For a severe allergic reaction or anaphylaxis: call 999 immediately</li>
      <li>For reported food poisoning: contact your local Environmental Health Team</li>
      <li>Keep any remaining food from the same batch (refrigerated) in case it is needed for testing</li>
      <li>Record everything below as soon as possible</li>
    </ul>
  </div>

  <!-- NEW COMPLAINT FORM -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Record a complaint</h5>
    <div class="row g-2 mb-3">
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Date received</label>
        <input type="date" class="form-control form-control-sm" id="c-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Customer name</label>
        <input type="text" class="form-control form-control-sm" id="c-name" placeholder="Anonymous if not given">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Contact details</label>
        <input type="text" class="form-control form-control-sm" id="c-contact" placeholder="Phone / email (if given)">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Date of incident</label>
        <input type="date" class="form-control form-control-sm" id="c-incident-date">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Handled by</label>
        <input type="text" class="form-control form-control-sm" id="c-by">
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Type of complaint</label>
        <select class="form-select form-select-sm" id="c-type">
          <?php foreach ($types as $k=>$v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Dish or product involved</label>
        <input type="text" class="form-control form-control-sm" id="c-dish">
      </div>
      <div class="col-sm-4">
        <div class="form-check mt-4">
          <input class="form-check-input" type="checkbox" id="c-authority">
          <label class="form-check-label" for="c-authority" style="font-size:11px">Local authority / Environmental Health notified</label>
        </div>
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-12">
        <label class="form-label" style="font-size:11px">Full description of complaint *</label>
        <textarea class="form-control form-control-sm" id="c-desc" rows="2" placeholder="What exactly did the customer report? Include symptoms, timing, who else was affected..."></textarea>
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Immediate action taken</label>
        <textarea class="form-control form-control-sm" id="c-immediate" rows="2" placeholder="e.g. Customer offered refund, dish removed from menu, EHO contacted, food batch retained..."></textarea>
      </div>
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Investigation findings</label>
        <textarea class="form-control form-control-sm" id="c-investigation" rows="2" placeholder="What did you find when you investigated? Checked temperatures, looked at diary entries, spoke to staff..."></textarea>
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Root cause identified</label>
        <textarea class="form-control form-control-sm" id="c-root" rows="2" placeholder="What caused the complaint? e.g. Cross-contamination risk, incorrect storage temperature..."></textarea>
      </div>
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Corrective action taken to prevent recurrence</label>
        <textarea class="form-control form-control-sm" id="c-corrective" rows="2" placeholder="e.g. Staff retrained, safe method updated, new equipment purchased..."></textarea>
      </div>
    </div>
    <button class="btn btn-warning btn-sm text-white" onclick="saveComplaint()"><i class="bi bi-save"></i> Save complaint record</button>
  </div>

  <!-- COMPLAINTS LIST -->
  <div class="panel">
    <h5><i class="bi bi-list-ul"></i> All complaints</h5>
    <?php if (empty($complaints)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No complaints recorded.</p>
    <?php else: ?>
      <?php foreach ($complaints as $c): ?>
      <div class="complaint-card <?= $c['resolved'] ? 'resolved' : '' ?>">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;margin-bottom:5px">
          <span><strong><?= date('d M Y',strtotime($c['complaint_date'])) ?></strong>
            &nbsp;<span class="cc-type"><?= $types[$c['complaint_type']] ?? $c['complaint_type'] ?></span>
          </span>
          <div class="d-flex gap-2 align-items-center">
            <span class="<?= $c['resolved'] ? 'cc-resolved' : 'cc-open' ?>"><?= $c['resolved']?'Resolved '.$c['resolved_date']:'Open' ?></span>
            <?php if (!$c['resolved']): ?>
            <button class="btn btn-outline-success btn-sm no-print" style="font-size:10px;padding:2px 8px" onclick="resolveComplaint(<?= $c['id'] ?>)">Mark resolved</button>
            <?php endif; ?>
          </div>
        </div>
        <div style="font-weight:600;margin-bottom:3px">
          <?= htmlspecialchars($c['customer_name']) ?>
          <?php if($c['dish_involved']): ?> &mdash; <?= htmlspecialchars($c['dish_involved']) ?><?php endif; ?>
          <?php if($c['authority_notified']): ?> &mdash; <span style="color:#dc3545;font-weight:600;font-size:10px">EHO notified</span><?php endif; ?>
        </div>
        <div style="color:#555;margin-bottom:4px"><?= nl2br(htmlspecialchars($c['description'])) ?></div>
        <?php if($c['immediate_action']): ?><div style="color:#6c757d;font-size:10px">Immediate action: <?= htmlspecialchars($c['immediate_action']) ?></div><?php endif; ?>
        <?php if($c['corrective_action']): ?><div style="color:#198754;font-size:10px;margin-top:2px">Corrective action: <?= htmlspecialchars($c['corrective_action']) ?></div><?php endif; ?>
        <div style="color:#adb5bd;font-size:10px;margin-top:3px">Handled by: <?= htmlspecialchars($c['handled_by']) ?></div>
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
function saveComplaint(){
  const desc=document.getElementById('c-desc').value.trim();if(!desc)return;
  const data=new URLSearchParams({ajax:1,action:'save',
    complaint_date:document.getElementById('c-date').value,
    customer_name:document.getElementById('c-name').value||'Anonymous',
    contact:document.getElementById('c-contact').value,
    complaint_type:document.getElementById('c-type').value,
    description:desc,dish_involved:document.getElementById('c-dish').value,
    date_of_incident:document.getElementById('c-incident-date').value,
    immediate_action:document.getElementById('c-immediate').value,
    investigation:document.getElementById('c-investigation').value,
    root_cause:document.getElementById('c-root').value,
    corrective_action:document.getElementById('c-corrective').value,
    handled_by:document.getElementById('c-by').value,
  });
  if(document.getElementById('c-authority').checked)data.append('authority_notified','1');
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),800);});
}
function resolveComplaint(id){
  if(!confirm('Mark this complaint as resolved?'))return;
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'resolve',id})}).then(()=>location.reload());
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
