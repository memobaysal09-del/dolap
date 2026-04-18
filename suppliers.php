<?php
// =====================================================
// suppliers.php — Suppliers & Delivery Checks
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_supplier') {
        $pdo->prepare("INSERT INTO suppliers (business_name,contact_name,telephone,email,address,goods,delivery_days,lead_time,notes) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([trim($_POST['business_name']??''), $_POST['contact_name']??'', $_POST['telephone']??'', $_POST['email']??'', $_POST['address']??'', $_POST['goods']??'', $_POST['delivery_days']??'', $_POST['lead_time']??'', $_POST['notes']??'']);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'update_supplier') {
        $allowed=['business_name','contact_name','telephone','email','address','goods','delivery_days','lead_time','notes'];
        $field=$_POST['field']??'';
        if(!in_array($field,$allowed)){echo json_encode(['status'=>'error']);exit;}
        $pdo->prepare("UPDATE suppliers SET $field=? WHERE id=?")->execute([$_POST['value']??'',(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'delete_supplier') {
        $pdo->prepare("UPDATE suppliers SET active=0 WHERE id=?")->execute([(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'save_delivery') {
        $pdo->prepare("INSERT INTO delivery_checks (supplier_id,supplier_name,check_date,checked_by,temp_ok,packaging_ok,dates_ok,quantity_ok,labelling_ok,accepted,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                $_POST['supplier_id']??null,
                $_POST['supplier_name']??'',
                $_POST['check_date']??date('Y-m-d'),
                $_POST['checked_by']??'',
                isset($_POST['temp_ok'])?1:0,
                isset($_POST['packaging_ok'])?1:0,
                isset($_POST['dates_ok'])?1:0,
                isset($_POST['quantity_ok'])?1:0,
                isset($_POST['labelling_ok'])?1:0,
                ($_POST['accepted']??'1') === '1' ? 1 : 0,
                $_POST['notes']??'',
            ]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$suppliers = $pdo->query("SELECT * FROM suppliers WHERE active=1 ORDER BY business_name")->fetchAll(PDO::FETCH_ASSOC);

$selectedMonth = isset($_GET['month'])?(int)$_GET['month']:(int)date('n');
$selectedYear  = isset($_GET['year']) ?(int)$_GET['year'] :(int)date('Y');

$stmt = $pdo->prepare("SELECT * FROM delivery_checks WHERE MONTH(check_date)=? AND YEAR(check_date)=? ORDER BY check_date DESC");
$stmt->execute([$selectedMonth,$selectedYear]);
$deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$months=[1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
         7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Suppliers & Delivery Checks — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#198754;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#198754;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.supplier-card{border:1px solid #dee2e6;border-radius:8px;margin-bottom:10px;overflow:hidden;}
.supplier-hdr{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:#f1f5fd;border-bottom:1px solid #dee2e6;cursor:pointer;}
.supplier-hdr:hover{background:#e8f0fe;}
.supplier-body{padding:12px 14px;display:none;}
.field-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:8px;margin-bottom:10px;}
.fg-item label{font-size:10px;color:#6c757d;display:block;margin-bottom:2px;}
.fg-item input,.fg-item textarea{border:1px solid #dee2e6;border-radius:4px;padding:4px 8px;font-size:11px;font-family:inherit;width:100%;}
.fg-item input:focus,.fg-item textarea:focus{outline:none;border-color:#198754;}
.fg-item textarea{resize:vertical;min-height:44px;}
.del-check-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:6px;margin-bottom:8px;}
.del-check-item{display:flex;align-items:center;gap:8px;padding:7px 10px;border:1px solid #dee2e6;border-radius:5px;cursor:pointer;font-size:11px;transition:all .15s;}
.del-check-item:hover{background:#f1f5fd;}
.del-check-item input[type=checkbox]{accent-color:#198754;cursor:pointer;}
.del-check-item.checked{background:#d1e7dd;border-color:#198754;}
.delivery-record{border:1px solid #dee2e6;border-radius:6px;padding:8px 10px;margin-bottom:6px;font-size:11px;}
.dr-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;}
.dr-date{font-weight:700;color:#198754;}
.badge-ok{background:#d1e7dd;color:#0a3622;padding:1px 7px;border-radius:99px;font-size:9px;margin:1px;}
.badge-fail{background:#f8d7da;color:#58151c;padding:1px 7px;border-radius:99px;font-size:9px;margin:1px;}
.badge-acc{background:#d1e7dd;color:#0a3622;padding:2px 8px;border-radius:99px;font-size:10px;}
.badge-rej{background:#f8d7da;color:#58151c;padding:2px 8px;border-radius:99px;font-size:10px;}
.month-nav{display:flex;gap:6px;align-items:center;justify-content:center;margin-bottom:10px;flex-wrap:wrap;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}.supplier-body{display:block!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-truck"></i> Suppliers &amp; Delivery Checks</h1>
    <p>Keep a record of all suppliers and check each delivery — SFBB legal requirement</p>
  </div>

  <!-- ADD SUPPLIER -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Add a supplier</h5>
    <div class="row g-2">
      <div class="col-sm-4"><input type="text" class="form-control form-control-sm" id="s-name" placeholder="Business name *"></div>
      <div class="col-sm-3"><input type="text" class="form-control form-control-sm" id="s-contact" placeholder="Contact name"></div>
      <div class="col-sm-2"><input type="text" class="form-control form-control-sm" id="s-tel" placeholder="Telephone"></div>
      <div class="col-sm-3"><input type="text" class="form-control form-control-sm" id="s-goods" placeholder="Goods supplied"></div>
    </div>
    <div class="mt-2">
      <button class="btn btn-success btn-sm" onclick="addSupplier()"><i class="bi bi-plus"></i> Add supplier</button>
    </div>
  </div>

  <!-- SUPPLIER LIST -->
  <div class="panel">
    <h5><i class="bi bi-list-ul"></i> Supplier list</h5>
    <?php if(empty($suppliers)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No suppliers added yet.</p>
    <?php endif; ?>
    <?php foreach($suppliers as $s): ?>
    <div class="supplier-card" id="sc-<?= $s['id'] ?>">
      <div class="supplier-hdr" onclick="toggleCard('sc-body-<?= $s['id'] ?>')">
        <div>
          <strong style="font-size:13px"><?= htmlspecialchars($s['business_name']) ?></strong>
          <span style="font-size:11px;color:#6c757d;margin-left:8px"><?= htmlspecialchars($s['goods']) ?></span>
        </div>
        <div class="d-flex gap-2 align-items-center">
          <?php if($s['telephone']): ?><span style="font-size:11px;color:#6c757d"><?= htmlspecialchars($s['telephone']) ?></span><?php endif; ?>
          <button class="btn btn-outline-danger btn-sm no-print" style="font-size:10px;padding:2px 8px"
            onclick="event.stopPropagation();deleteSupplier(<?= $s['id'] ?>)"><i class="bi bi-trash"></i></button>
        </div>
      </div>
      <div class="supplier-body" id="sc-body-<?= $s['id'] ?>">
        <div class="field-grid">
          <?php $fields=[
            'business_name'=>'Business name','contact_name'=>'Contact name','telephone'=>'Telephone',
            'email'=>'Email address','goods'=>'Goods supplied','delivery_days'=>'Delivery day(s)',
            'lead_time'=>'Lead time for orders',
          ]; foreach($fields as $f=>$lbl): ?>
          <div class="fg-item">
            <label><?= $lbl ?></label>
            <input type="text" value="<?= htmlspecialchars($s[$f]) ?>" onchange="updateSupplier(<?= $s['id'] ?>,'<?= $f ?>',this.value)">
          </div>
          <?php endforeach; ?>
          <div class="fg-item" style="grid-column:span 2">
            <label>Address</label>
            <textarea onchange="updateSupplier(<?= $s['id'] ?>,'address',this.value)"><?= htmlspecialchars($s['address']??'') ?></textarea>
          </div>
          <div class="fg-item" style="grid-column:span 2">
            <label>Notes</label>
            <textarea onchange="updateSupplier(<?= $s['id'] ?>,'notes',this.value)"><?= htmlspecialchars($s['notes']??'') ?></textarea>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- NEW DELIVERY CHECK -->
  <div class="panel no-print">
    <h5><i class="bi bi-clipboard-check"></i> Record a delivery check</h5>
    <div class="row g-2 mb-3">
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Date of delivery</label>
        <input type="date" class="form-control form-control-sm" id="d-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Supplier</label>
        <select class="form-select form-select-sm" id="d-supplier">
          <option value="">— select or type below —</option>
          <?php foreach($suppliers as $s): ?>
            <option value="<?= $s['id'] ?>" data-name="<?= htmlspecialchars($s['business_name']) ?>">
              <?= htmlspecialchars($s['business_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Supplier name (if not listed)</label>
        <input type="text" class="form-control form-control-sm" id="d-supplier-name" placeholder="Supplier name">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Checked by</label>
        <input type="text" class="form-control form-control-sm" id="d-checked-by" placeholder="Full name">
      </div>
    </div>
    <p style="font-size:11px;font-weight:600;margin-bottom:6px">Delivery checks</p>
    <div class="del-check-grid mb-3">
      <div class="del-check-item" onclick="toggleDelCheck(this)"><input type="checkbox" name="temp_ok"> Temperature on delivery acceptable</div>
      <div class="del-check-item" onclick="toggleDelCheck(this)"><input type="checkbox" name="packaging_ok"> Packaging undamaged, no gnaw marks</div>
      <div class="del-check-item" onclick="toggleDelCheck(this)"><input type="checkbox" name="dates_ok"> Use-by / best-before dates acceptable</div>
      <div class="del-check-item" onclick="toggleDelCheck(this)"><input type="checkbox" name="quantity_ok"> Correct quantity received</div>
      <div class="del-check-item" onclick="toggleDelCheck(this)"><input type="checkbox" name="labelling_ok"> Labelling and allergen information present</div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Delivery accepted or rejected?</label>
        <select class="form-select form-select-sm" id="d-accepted">
          <option value="1">Accepted</option>
          <option value="0">Rejected</option>
        </select>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label" style="font-size:11px">Notes (e.g. reason for rejection, issues noted)</label>
      <textarea class="form-control form-control-sm" id="d-notes" rows="2" placeholder="Any issues found..."></textarea>
    </div>
    <button class="btn btn-success btn-sm" onclick="saveDelivery()"><i class="bi bi-save"></i> Save delivery check</button>
  </div>

  <!-- DELIVERY HISTORY -->
  <div class="panel">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="mb-0">Delivery records</h5>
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
    <?php if(empty($deliveries)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No delivery records for this month.</p>
    <?php else: ?>
      <?php foreach($deliveries as $d): ?>
      <div class="delivery-record">
        <div class="dr-header">
          <span class="dr-date"><?= date('d M Y',strtotime($d['check_date'])) ?></span>
          <div class="d-flex gap-2 align-items-center">
            <span><?= htmlspecialchars($d['supplier_name']) ?></span>
            <span>Checked by: <?= htmlspecialchars($d['checked_by']) ?></span>
            <span class="<?= $d['accepted']?'badge-acc':'badge-rej' ?>"><?= $d['accepted']?'Accepted':'Rejected' ?></span>
          </div>
        </div>
        <div>
          <?php $chks=['temp_ok'=>'Temperature','packaging_ok'=>'Packaging','dates_ok'=>'Dates','quantity_ok'=>'Quantity','labelling_ok'=>'Labelling']; ?>
          <?php foreach($chks as $f=>$lbl): ?>
            <span class="<?= $d[$f]?'badge-ok':'badge-fail' ?>"><?= $d[$f]?'&#10003;':'&#10007;' ?> <?= $lbl ?></span>
          <?php endforeach; ?>
        </div>
        <?php if($d['notes']): ?>
          <div style="color:#555;font-size:11px;margin-top:5px;padding-top:5px;border-top:1px solid #f0f0f0"><?= nl2br(htmlspecialchars($d['notes'])) ?></div>
        <?php endif; ?>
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
function toggleCard(id){const b=document.getElementById(id);b.style.display=b.style.display==='none'?'block':'none';}
function addSupplier(){
  const name=document.getElementById('s-name').value.trim();if(!name)return;
  const data=new URLSearchParams({ajax:1,action:'add_supplier',business_name:name,contact_name:document.getElementById('s-contact').value,telephone:document.getElementById('s-tel').value,goods:document.getElementById('s-goods').value});
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>location.reload());
}
function updateSupplier(id,field,value){
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'update_supplier',id,field,value})}).then(()=>showStatus());
}
function deleteSupplier(id){if(!confirm('Remove this supplier?'))return;fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'delete_supplier',id})}).then(()=>location.reload());}
function toggleDelCheck(el){const cb=el.querySelector('input');cb.checked=!cb.checked;el.classList.toggle('checked',cb.checked);}
function saveDelivery(){
  const sel=document.getElementById('d-supplier');
  const suppId=sel.value||null;
  const suppName=suppId?sel.options[sel.selectedIndex].dataset.name:document.getElementById('d-supplier-name').value;
  const data=new URLSearchParams({ajax:1,action:'save_delivery',supplier_id:suppId||'',supplier_name:suppName,check_date:document.getElementById('d-date').value,checked_by:document.getElementById('d-checked-by').value,accepted:document.getElementById('d-accepted').value,notes:document.getElementById('d-notes').value});
  document.querySelectorAll('.del-check-item input:checked').forEach(cb=>data.append(cb.name,'1'));
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),800);});
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
function gotoMonth(m,y){window.location.href='?month='+m+'&year='+y;}
</script>
<?php renderNavClose(); ?>
</body>
</html>
