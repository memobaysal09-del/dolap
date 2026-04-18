<?php
// =====================================================
// stock_control.php — Stock Control
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_item') {
        $pdo->prepare("INSERT INTO stock_items (item_name,category,supplier,unit,min_stock) VALUES (?,?,?,?,?)")
            ->execute([trim($_POST['item_name']??''), $_POST['category']??'', $_POST['supplier']??'', $_POST['unit']??'', (float)($_POST['min_stock']??0)]);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'update_item') {
        $allowed=['item_name','category','supplier','unit','min_stock'];
        $field=$_POST['field']??'';
        if(!in_array($field,$allowed)){echo json_encode(['status'=>'error']);exit;}
        $pdo->prepare("UPDATE stock_items SET $field=? WHERE id=?")->execute([$_POST['value']??'',(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'delete_item') {
        $pdo->prepare("UPDATE stock_items SET active=0 WHERE id=?")->execute([(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'save_check') {
        $pdo->prepare("INSERT INTO stock_checks (check_date,item_id,quantity,use_by_date,batch_no,condition_ok,action,notes,checked_by) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([
                $_POST['check_date']??date('Y-m-d'),
                (int)$_POST['item_id'],
                (float)($_POST['quantity']??0),
                $_POST['use_by_date']?:null,
                $_POST['batch_no']??'',
                isset($_POST['condition_ok'])?1:0,
                $_POST['action']??'ok',
                $_POST['notes']??'',
                $_POST['checked_by']??'',
            ]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$stockItems = $pdo->query("SELECT * FROM stock_items WHERE active=1 ORDER BY category,item_name")->fetchAll(PDO::FETCH_ASSOC);

$selectedMonth = isset($_GET['month'])?(int)$_GET['month']:(int)date('n');
$selectedYear  = isset($_GET['year']) ?(int)$_GET['year'] :(int)date('Y');

$stmt = $pdo->prepare(
    "SELECT sc.*,si.item_name,si.unit,si.min_stock,si.category
     FROM stock_checks sc
     JOIN stock_items si ON sc.item_id=si.id
     WHERE MONTH(sc.check_date)=? AND YEAR(sc.check_date)=?
     ORDER BY sc.check_date DESC,si.item_name"
);
$stmt->execute([$selectedMonth,$selectedYear]);
$checks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$months=[1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
         7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];

$categories=['Meat & poultry','Fish & seafood','Dairy & eggs','Fruit & vegetables',
             'Dry goods & tins','Frozen','Drinks','Cleaning products','Packaging','Other'];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Stock Control — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#6f42c1;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#6f42c1;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.stock-table{width:100%;border-collapse:collapse;font-size:11px;}
.stock-table th{background:#f1f5fd;padding:7px 8px;border:1px solid #dee2e6;font-weight:600;font-size:10px;text-align:center;}
.stock-table th.left{text-align:left;}
.stock-table td{border:1px solid #dee2e6;padding:5px 7px;vertical-align:middle;text-align:center;}
.stock-table td.left{text-align:left;}
.stock-table input[type=text],.stock-table input[type=number]{border:none;background:transparent;font-size:11px;font-family:inherit;text-align:center;width:100%;}
.stock-table input:focus{outline:1px solid #6f42c1;border-radius:2px;background:#fff;}
.stock-table select{border:none;background:transparent;font-size:11px;font-family:inherit;}
.del-btn{background:none;border:none;color:#adb5bd;cursor:pointer;font-size:14px;padding:0 3px;}
.del-btn:hover{color:#dc3545;}
.check-record{border:1px solid #dee2e6;border-radius:6px;padding:8px 10px;margin-bottom:5px;font-size:11px;}
.cr-header{display:flex;justify-content:space-between;margin-bottom:4px;}
.cr-date{font-weight:700;color:#6f42c1;}
.badge-action-ok{background:#d1e7dd;color:#0a3622;padding:1px 7px;border-radius:99px;font-size:9px;}
.badge-action-order{background:#cfe2ff;color:#084298;padding:1px 7px;border-radius:99px;font-size:9px;}
.badge-action-discard{background:#f8d7da;color:#58151c;padding:1px 7px;border-radius:99px;font-size:9px;}
.badge-cond-ok{background:#d1e7dd;color:#0a3622;padding:1px 7px;border-radius:99px;font-size:9px;}
.badge-cond-fail{background:#f8d7da;color:#58151c;padding:1px 7px;border-radius:99px;font-size:9px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-box-seam"></i> Stock Control</h1>
    <p>It is a legal requirement to keep a record of food products purchased, their source and quantity</p>
  </div>

  <!-- ADD STOCK ITEM -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Add a stock item</h5>
    <div class="row g-2">
      <div class="col-sm-3"><input type="text" class="form-control form-control-sm" id="si-name" placeholder="Item name *"></div>
      <div class="col-sm-2">
        <select class="form-select form-select-sm" id="si-cat">
          <option value="">Category</option>
          <?php foreach($categories as $c): ?><option value="<?= $c ?>"><?= $c ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-2"><input type="text" class="form-control form-control-sm" id="si-supplier" placeholder="Supplier"></div>
      <div class="col-sm-2"><input type="text" class="form-control form-control-sm" id="si-unit" placeholder="Unit (e.g. kg, litres)"></div>
      <div class="col-sm-1"><input type="number" class="form-control form-control-sm" id="si-min" placeholder="Min" step="0.1"></div>
      <div class="col-sm-2"><button class="btn btn-success btn-sm w-100" onclick="addItem()"><i class="bi bi-plus"></i> Add</button></div>
    </div>
  </div>

  <!-- STOCK LIST -->
  <div class="panel">
    <h5><i class="bi bi-table"></i> Stock items</h5>
    <?php if(empty($stockItems)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No stock items added yet.</p>
    <?php else: ?>
    <div style="overflow-x:auto">
    <table class="stock-table">
      <thead>
        <tr>
          <th class="left">Item name</th>
          <th>Category</th>
          <th>Supplier</th>
          <th>Unit</th>
          <th>Min stock</th>
          <th class="no-print">Record check</th>
          <th class="no-print"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($stockItems as $item): ?>
        <tr id="srow-<?= $item['id'] ?>">
          <td class="left"><input type="text" value="<?= htmlspecialchars($item['item_name']) ?>" onchange="updateItem(<?= $item['id'] ?>,'item_name',this.value)"></td>
          <td>
            <select onchange="updateItem(<?= $item['id'] ?>,'category',this.value)" style="width:100%">
              <option value="">—</option>
              <?php foreach($categories as $c): ?>
                <option value="<?= $c ?>" <?= $item['category']===$c?'selected':'' ?>><?= $c ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input type="text" value="<?= htmlspecialchars($item['supplier']) ?>" onchange="updateItem(<?= $item['id'] ?>,'supplier',this.value)"></td>
          <td><input type="text" value="<?= htmlspecialchars($item['unit']) ?>" onchange="updateItem(<?= $item['id'] ?>,'unit',this.value)"></td>
          <td><input type="number" value="<?= $item['min_stock'] ?>" step="0.1" onchange="updateItem(<?= $item['id'] ?>,'min_stock',this.value)"></td>
          <td class="no-print">
            <button class="btn btn-outline-success btn-sm" style="font-size:10px;padding:2px 8px" data-bs-toggle="modal" data-bs-target="#checkModal" onclick="openCheckModal(<?= $item['id'] ?>,'<?= htmlspecialchars($item['item_name']) ?>','<?= htmlspecialchars($item['unit']) ?>')">
              <i class="bi bi-clipboard-plus"></i> Check
            </button>
          </td>
          <td class="no-print"><button class="del-btn" onclick="deleteItem(<?= $item['id'] ?>)"><i class="bi bi-trash"></i></button></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- STOCK CHECK RECORDS -->
  <div class="panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="mb-0">Stock check records — <?= $months[$selectedMonth] ?> <?= $selectedYear ?></h5>
      <div class="d-flex gap-2 no-print">
        <select class="form-select form-select-sm" style="width:120px" onchange="gotoMonth(this.value,<?= $selectedYear ?>)">
          <?php foreach($months as $n=>$name): ?><option value="<?= $n ?>" <?= $n==$selectedMonth?'selected':'' ?>><?= $name ?></option><?php endforeach; ?>
        </select>
        <select class="form-select form-select-sm" style="width:75px" onchange="gotoMonth(<?= $selectedMonth ?>,this.value)">
          <?php for($y=date('Y')-3;$y<=date('Y')+1;$y++): ?><option value="<?= $y ?>" <?= $y==$selectedYear?'selected':'' ?>><?= $y ?></option><?php endfor; ?>
        </select>
      </div>
    </div>
    <?php if(empty($checks)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No stock checks recorded this month.</p>
    <?php else: ?>
      <?php foreach($checks as $c): ?>
      <div class="check-record">
        <div class="cr-header">
          <span class="cr-date"><?= date('d M Y',strtotime($c['check_date'])) ?></span>
          <span style="color:#6c757d"><?= htmlspecialchars($c['checked_by']) ?></span>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <strong><?= htmlspecialchars($c['item_name']) ?></strong>
          <span><?= number_format((float)$c['quantity'],2) ?> <?= htmlspecialchars($c['unit']) ?></span>
          <?php if($c['use_by_date']): ?><span>Use by: <?= date('d/m/Y',strtotime($c['use_by_date'])) ?></span><?php endif; ?>
          <?php if($c['batch_no']): ?><span>Batch: <?= htmlspecialchars($c['batch_no']) ?></span><?php endif; ?>
          <span class="<?= $c['condition_ok']?'badge-cond-ok':'badge-cond-fail' ?>"><?= $c['condition_ok']?'Condition OK':'Condition not OK' ?></span>
          <?php $aCls=['ok'=>'badge-action-ok','order'=>'badge-action-order','discard'=>'badge-action-discard']; ?>
          <span class="<?= $aCls[$c['action']]??'badge-action-ok' ?>"><?= ucfirst($c['action']??'ok') ?></span>
        </div>
        <?php if($c['notes']): ?><div style="color:#555;margin-top:4px"><?= htmlspecialchars($c['notes']) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h5>Stock control guidance</h5>
    <div class="row g-3" style="font-size:11px">
      <div class="col-sm-4"><strong>First in, first out (FIFO)</strong><br>Always use older stock before newer stock. Place new deliveries behind existing stock.</div>
      <div class="col-sm-4"><strong>Use-by dates</strong><br>It is against the law to serve or sell food after its use-by date. Check dates every day and discard any out-of-date items immediately.</div>
      <div class="col-sm-4"><strong>Damaged packaging</strong><br>Reject swollen packs, badly dented tins, broken seals and punctured vacuum packs. These may indicate bacterial growth or contamination.</div>
      <div class="col-sm-4 mt-2"><strong>Legal record-keeping</strong><br>You must record what food products you have bought, who you bought them from, the quantity and the date. Keep all invoices and receipts.</div>
      <div class="col-sm-4 mt-2"><strong>Freezing stock</strong><br>Label all food placed in the freezer with the item name, date frozen and use-by or best-before date. Use within the manufacturer's recommended timescale.</div>
      <div class="col-sm-4 mt-2"><strong>Allergen information</strong><br>If you substitute an ingredient, check that the allergen information for the dish is still correct and update your allergen matrix if needed.</div>
    </div>
  </div>

</div>

<!-- CHECK MODAL -->
<div class="modal fade" id="checkModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="check-modal-title">Record stock check</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="cm-item-id">
        <div class="row g-2">
          <div class="col-sm-6">
            <label class="form-label" style="font-size:11px">Date of check</label>
            <input type="date" class="form-control form-control-sm" id="cm-date" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label" style="font-size:11px">Checked by</label>
            <input type="text" class="form-control form-control-sm" id="cm-by" placeholder="Name">
          </div>
          <div class="col-sm-4">
            <label class="form-label" style="font-size:11px">Quantity <span id="cm-unit-label"></span></label>
            <input type="number" class="form-control form-control-sm" id="cm-qty" step="0.01" placeholder="0">
          </div>
          <div class="col-sm-4">
            <label class="form-label" style="font-size:11px">Use-by date</label>
            <input type="date" class="form-control form-control-sm" id="cm-ubd">
          </div>
          <div class="col-sm-4">
            <label class="form-label" style="font-size:11px">Batch / lot number</label>
            <input type="text" class="form-control form-control-sm" id="cm-batch" placeholder="Optional">
          </div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="cm-condition" checked>
              <label class="form-check-label" for="cm-condition" style="font-size:11px">Condition is acceptable (no damage, swelling or off smells)</label>
            </div>
          </div>
          <div class="col-sm-6">
            <label class="form-label" style="font-size:11px">Action required</label>
            <select class="form-select form-select-sm" id="cm-action">
              <option value="ok">OK — stock is fine</option>
              <option value="order">Order more stock</option>
              <option value="discard">Discard — date expired or condition not acceptable</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" style="font-size:11px">Notes</label>
            <textarea class="form-control form-control-sm" id="cm-notes" rows="2" placeholder="Any issues, supplier details, batch issues..."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success btn-sm" onclick="saveCheck()"><i class="bi bi-save"></i> Save check</button>
      </div>
    </div>
  </div>
</div>

<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function addItem(){
  const name=document.getElementById('si-name').value.trim();if(!name)return;
  const data=new URLSearchParams({ajax:1,action:'add_item',item_name:name,category:document.getElementById('si-cat').value,supplier:document.getElementById('si-supplier').value,unit:document.getElementById('si-unit').value,min_stock:document.getElementById('si-min').value||0});
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>location.reload());
}
function updateItem(id,field,value){fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'update_item',id,field,value})}).then(()=>showStatus());}
function deleteItem(id){if(!confirm('Remove this stock item?'))return;fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'delete_item',id})}).then(()=>location.reload());}
function openCheckModal(id,name,unit){
  document.getElementById('cm-item-id').value=id;
  document.getElementById('check-modal-title').textContent='Stock check — '+name;
  document.getElementById('cm-unit-label').textContent=unit?'('+unit+')':'';
  document.getElementById('cm-qty').value='';
  document.getElementById('cm-ubd').value='';
  document.getElementById('cm-batch').value='';
  document.getElementById('cm-notes').value='';
  document.getElementById('cm-condition').checked=true;
  document.getElementById('cm-action').value='ok';
}
function saveCheck(){
  const data=new URLSearchParams({
    ajax:1,action:'save_check',
    item_id:document.getElementById('cm-item-id').value,
    check_date:document.getElementById('cm-date').value,
    checked_by:document.getElementById('cm-by').value,
    quantity:document.getElementById('cm-qty').value,
    use_by_date:document.getElementById('cm-ubd').value,
    batch_no:document.getElementById('cm-batch').value,
    action:document.getElementById('cm-action').value,
    notes:document.getElementById('cm-notes').value,
  });
  if(document.getElementById('cm-condition').checked)data.append('condition_ok','1');
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{bootstrap.Modal.getInstance(document.getElementById('checkModal')).hide();showStatus();setTimeout(()=>location.reload(),800);});
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
function gotoMonth(m,y){window.location.href='?month='+m+'&year='+y;}
</script>
<?php renderNavClose(); ?>
</body>
</html>
