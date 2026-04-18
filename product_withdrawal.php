<?php
// =====================================================
// product_withdrawal.php — Product Withdrawal & Recall Log
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $bools = ['stock_removed','staff_informed','customers_informed','authority_informed','supplier_contacted'];
        $cols  = ['report_date','product_name','supplier','batch_lot','reason','reason_detail',
                  'source','quantity_affected','disposal_method','action_taken','reported_by'];
        $vals  = [
            $_POST['report_date']     ?? date('Y-m-d'),
            trim($_POST['product_name'] ?? ''),
            $_POST['supplier']         ?? '',
            $_POST['batch_lot']        ?? '',
            $_POST['reason']           ?? 'other',
            $_POST['reason_detail']    ?? '',
            $_POST['source']           ?? 'other',
            $_POST['quantity_affected']?? '',
            $_POST['disposal_method']  ?? '',
            $_POST['action_taken']     ?? '',
            $_POST['reported_by']      ?? '',
        ];
        foreach ($bools as $b) { $cols[] = $b; $vals[] = isset($_POST[$b]) ? 1 : 0; }
        $ph   = implode(',', array_fill(0, count($cols), '?'));
        $pdo->prepare("INSERT INTO product_withdrawals (" . implode(',', $cols) . ") VALUES ($ph)")->execute($vals);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'save_fsa_alert') {
        $pdo->prepare("INSERT INTO fsa_alerts (alert_date,product_name,brand,reason,checked_by) VALUES (?,?,?,?,?)")
            ->execute([$_POST['alert_date']??date('Y-m-d'), $_POST['product_name']??'', $_POST['brand']??'', $_POST['reason']??'', $_POST['checked_by']??'']);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'mark_fsa_actioned') {
        $pdo->prepare("UPDATE fsa_alerts SET action_taken=1,action_notes=? WHERE id=?")
            ->execute([$_POST['notes']??'', (int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$withdrawals = $pdo->query("SELECT * FROM product_withdrawals ORDER BY report_date DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
$fsaAlerts   = $pdo->query("SELECT * FROM fsa_alerts ORDER BY alert_date DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);

$reasons = [
    'bacteria'           => 'Contains or may contain harmful bacteria',
    'physical_contamination' => 'Physical contamination (e.g. glass, metal, plastic)',
    'wrong_labelling'    => 'Incorrect or missing labelling',
    'allergen'           => 'Undeclared or incorrect allergen information',
    'other'              => 'Other reason',
];
$sources = [
    'manufacturer'       => 'Notification from manufacturer',
    'supplier'           => 'Notification from supplier or wholesaler',
    'fsa_alert'          => 'FSA / food safety alert',
    'own_discovery'      => 'Discovered by own staff',
    'customer_complaint' => 'Customer complaint',
    'other'              => 'Other',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Product Withdrawal & Recall — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#6f42c1;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#6f42c1;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.action-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:10px;}
.action-item{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid #dee2e6;border-radius:5px;font-size:11px;cursor:pointer;transition:all .15s;}
.action-item:hover{background:#f0e6ff;}
.action-item input[type=checkbox]{accent-color:#6f42c1;cursor:pointer;}
.action-item.checked{background:#e8d5ff;border-color:#6f42c1;}
.record-card{border-left:4px solid #6f42c1;border-radius:0 6px 6px 0;border-top:1px solid #dee2e6;border-right:1px solid #dee2e6;border-bottom:1px solid #dee2e6;padding:10px 12px;margin-bottom:8px;font-size:11px;}
.rc-date{font-weight:700;color:#6f42c1;font-size:13px;}
.badge-reason{background:#e8d5ff;color:#3d1a7a;padding:2px 8px;border-radius:99px;font-size:9px;}
.badge-action{background:#d1e7dd;color:#0a3622;padding:1px 6px;border-radius:99px;font-size:9px;margin:1px;}
.badge-noaction{background:#e9ecef;color:#6c757d;padding:1px 6px;border-radius:99px;font-size:9px;margin:1px;}
.fsa-card{border:1px solid #ffc107;border-radius:6px;padding:8px 10px;margin-bottom:6px;background:#fffdf0;font-size:11px;}
.fsa-actioned{border-color:#198754;background:#f0faf5;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-exclamation-octagon"></i> Product Withdrawal &amp; Recall Log</h1>
    <p>Legal requirement — record all product withdrawals, recalls and FSA food alerts</p>
  </div>

  <!-- NEW WITHDRAWAL -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Record a product withdrawal or recall</h5>
    <div class="row g-2 mb-3">
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Date reported</label>
        <input type="date" class="form-control form-control-sm" id="w-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Product name *</label>
        <input type="text" class="form-control form-control-sm" id="w-product" placeholder="e.g. Fresh cream cakes — Brand X">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Supplier</label>
        <input type="text" class="form-control form-control-sm" id="w-supplier">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Batch / lot number</label>
        <input type="text" class="form-control form-control-sm" id="w-batch">
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Reason for withdrawal</label>
        <select class="form-select form-select-sm" id="w-reason">
          <?php foreach ($reasons as $k=>$v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">How did you find out?</label>
        <select class="form-select form-select-sm" id="w-source">
          <?php foreach ($sources as $k=>$v): ?>
            <option value="<?= $k ?>"><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Quantity affected</label>
        <input type="text" class="form-control form-control-sm" id="w-qty" placeholder="e.g. 3 packs">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Reported by</label>
        <input type="text" class="form-control form-control-sm" id="w-by">
      </div>
    </div>
    <div class="mb-2">
      <label class="form-label" style="font-size:11px">Full details of the problem</label>
      <textarea class="form-control form-control-sm" id="w-detail" rows="2"></textarea>
    </div>

    <p style="font-size:11px;font-weight:600;margin-bottom:6px">Actions completed</p>
    <div class="action-grid">
      <div class="action-item" onclick="toggleAction(this)"><input type="checkbox" name="stock_removed"> Affected stock removed from sale immediately</div>
      <div class="action-item" onclick="toggleAction(this)"><input type="checkbox" name="staff_informed"> All staff informed</div>
      <div class="action-item" onclick="toggleAction(this)"><input type="checkbox" name="supplier_contacted"> Supplier or manufacturer contacted</div>
      <div class="action-item" onclick="toggleAction(this)"><input type="checkbox" name="customers_informed"> Customers informed (where applicable)</div>
      <div class="action-item" onclick="toggleAction(this)"><input type="checkbox" name="authority_informed"> Local authority / Environmental Health notified</div>
    </div>

    <div class="row g-2 mb-3">
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">How was the stock disposed of?</label>
        <input type="text" class="form-control form-control-sm" id="w-disposal" placeholder="e.g. Quarantined and returned to supplier / Destroyed on site">
      </div>
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Further action taken / planned</label>
        <input type="text" class="form-control form-control-sm" id="w-action" placeholder="e.g. Supplier changed, staff retrained">
      </div>
    </div>

    <button class="btn btn-danger btn-sm" onclick="saveWithdrawal()"><i class="bi bi-save"></i> Save withdrawal record</button>
  </div>

  <!-- FSA ALERT TRACKER -->
  <div class="panel no-print">
    <h5><i class="bi bi-bell"></i> Log an FSA / Food Safety Alert</h5>
    <p style="font-size:11px;color:#6c757d">Check <a href="https://www.food.gov.uk/news-alerts/alerts" target="_blank">food.gov.uk/news-alerts</a> regularly for product alerts. Log any that may affect your business.</p>
    <div class="row g-2">
      <div class="col-sm-2"><input type="date" class="form-control form-control-sm" id="fa-date" value="<?= date('Y-m-d') ?>"></div>
      <div class="col-sm-3"><input type="text" class="form-control form-control-sm" id="fa-product" placeholder="Product name"></div>
      <div class="col-sm-2"><input type="text" class="form-control form-control-sm" id="fa-brand" placeholder="Brand"></div>
      <div class="col-sm-3"><input type="text" class="form-control form-control-sm" id="fa-reason" placeholder="Reason for alert"></div>
      <div class="col-sm-2">
        <div class="input-group input-group-sm">
          <input type="text" class="form-control" id="fa-by" placeholder="Your name">
          <button class="btn btn-warning" onclick="saveFSAAlert()"><i class="bi bi-plus"></i></button>
        </div>
      </div>
    </div>
  </div>

  <!-- FSA ALERTS LIST -->
  <?php if (!empty($fsaAlerts)): ?>
  <div class="panel">
    <h5><i class="bi bi-bell-fill"></i> FSA Alert Log</h5>
    <?php foreach ($fsaAlerts as $a): ?>
    <div class="fsa-card <?= $a['action_taken'] ? 'fsa-actioned' : '' ?>">
      <div style="display:flex;justify-content:space-between;align-items:center">
        <span><strong><?= date('d M Y',strtotime($a['alert_date'])) ?></strong> &mdash; <?= htmlspecialchars($a['product_name']) ?>
          <?php if ($a['brand']): ?> (<?= htmlspecialchars($a['brand']) ?>)<?php endif; ?>
          &mdash; <?= htmlspecialchars($a['reason']) ?>
        </span>
        <?php if (!$a['action_taken']): ?>
        <button class="btn btn-outline-success btn-sm no-print" style="font-size:10px;padding:2px 8px"
          onclick="markActioned(<?= $a['id'] ?>)"><i class="bi bi-check"></i> Mark actioned</button>
        <?php else: ?>
        <span style="color:#198754;font-size:11px">&#10003; Actioned by <?= htmlspecialchars($a['checked_by']) ?></span>
        <?php endif; ?>
      </div>
      <?php if ($a['action_notes']): ?><div style="color:#555;font-size:10px;margin-top:3px"><?= htmlspecialchars($a['action_notes']) ?></div><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- WITHDRAWAL HISTORY -->
  <div class="panel">
    <h5><i class="bi bi-clock-history"></i> Withdrawal &amp; recall records</h5>
    <?php if (empty($withdrawals)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No withdrawals or recalls recorded.</p>
    <?php else: ?>
      <?php foreach ($withdrawals as $w): ?>
      <div class="record-card">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;margin-bottom:5px">
          <span class="rc-date"><?= date('d M Y',strtotime($w['report_date'])) ?></span>
          <span class="badge-reason"><?= $reasons[$w['reason']] ?? $w['reason'] ?></span>
        </div>
        <div style="font-weight:600;margin-bottom:4px"><?= htmlspecialchars($w['product_name']) ?>
          <?php if($w['supplier']): ?> &mdash; <?= htmlspecialchars($w['supplier']) ?><?php endif; ?>
          <?php if($w['batch_lot']): ?> &mdash; Batch: <?= htmlspecialchars($w['batch_lot']) ?><?php endif; ?>
        </div>
        <div style="color:#555;margin-bottom:5px;font-size:11px"><?= htmlspecialchars($w['reason_detail']) ?></div>
        <div>
          <?php $actions=['stock_removed'=>'Stock removed','staff_informed'=>'Staff informed','supplier_contacted'=>'Supplier contacted','customers_informed'=>'Customers informed','authority_informed'=>'Authority notified']; ?>
          <?php foreach ($actions as $k=>$lbl): ?>
            <span class="<?= $w[$k] ? 'badge-action' : 'badge-noaction' ?>"><?= $w[$k]?'&#10003;':'&#8211;' ?> <?= $lbl ?></span>
          <?php endforeach; ?>
        </div>
        <?php if ($w['action_taken']): ?>
          <div style="color:#555;font-size:10px;margin-top:5px">Further action: <?= htmlspecialchars($w['action_taken']) ?></div>
        <?php endif; ?>
        <div style="color:#999;font-size:10px;margin-top:3px">Reported by: <?= htmlspecialchars($w['reported_by']) ?></div>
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
function toggleAction(el){const cb=el.querySelector('input');cb.checked=!cb.checked;el.classList.toggle('checked',cb.checked);}
function saveWithdrawal(){
  const name=document.getElementById('w-product').value.trim();if(!name)return;
  const data=new URLSearchParams({ajax:1,action:'save',
    report_date:document.getElementById('w-date').value,
    product_name:name,supplier:document.getElementById('w-supplier').value,
    batch_lot:document.getElementById('w-batch').value,
    reason:document.getElementById('w-reason').value,
    reason_detail:document.getElementById('w-detail').value,
    source:document.getElementById('w-source').value,
    quantity_affected:document.getElementById('w-qty').value,
    disposal_method:document.getElementById('w-disposal').value,
    action_taken:document.getElementById('w-action').value,
    reported_by:document.getElementById('w-by').value,
  });
  document.querySelectorAll('.action-item input:checked').forEach(cb=>data.append(cb.name,'1'));
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),800);});
}
function saveFSAAlert(){
  const data=new URLSearchParams({ajax:1,action:'save_fsa_alert',
    alert_date:document.getElementById('fa-date').value,
    product_name:document.getElementById('fa-product').value,
    brand:document.getElementById('fa-brand').value,
    reason:document.getElementById('fa-reason').value,
    checked_by:document.getElementById('fa-by').value,
  });
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),800);});
}
function markActioned(id){
  const notes=prompt('Brief description of action taken:');
  if(notes===null)return;
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'mark_fsa_actioned',id,notes})}).then(()=>location.reload());
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
