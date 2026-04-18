<?php
// =====================================================
// ppds.php — PPDS Food Labelling (Natasha's Law)
// Legal requirement since 1 October 2021
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';
    $allergenCols = ['gluten','crustaceans','eggs','fish','peanuts','soya','milk',
                     'nuts','celery','mustard','sesame','sulphur','lupin','molluscs'];

    if ($action === 'add_product') {
        $name = trim($_POST['product_name'] ?? '');
        if (!$name) { echo json_encode(['status'=>'error']); exit; }
        $pdo->prepare("INSERT INTO ppds_products (product_name,description) VALUES (?,?)")
            ->execute([$name, $_POST['description']??'']);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'update_field') {
        $id    = (int)$_POST['id'];
        $field = $_POST['field'] ?? '';
        $allowed = array_merge(['product_name','description','ingredients','may_contain',
                                'label_checked','label_date','checked_by'], $allergenCols);
        if (!in_array($field, $allowed)) { echo json_encode(['status'=>'error']); exit; }
        $pdo->prepare("UPDATE ppds_products SET $field=? WHERE id=?")->execute([$_POST['value']??'', $id]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'delete_product') {
        $pdo->prepare("UPDATE ppds_products SET active=0 WHERE id=?")->execute([(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$products = $pdo->query("SELECT * FROM ppds_products WHERE active=1 ORDER BY product_name")->fetchAll(PDO::FETCH_ASSOC);

$allergenCols = [
    'gluten'=>'Gluten','crustaceans'=>'Crustaceans','eggs'=>'Eggs','fish'=>'Fish',
    'peanuts'=>'Peanuts','soya'=>'Soya','milk'=>'Milk','nuts'=>'Nuts',
    'celery'=>'Celery','mustard'=>'Mustard','sesame'=>'Sesame','sulphur'=>'Sulphur',
    'lupin'=>'Lupin','molluscs'=>'Molluscs',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PPDS Food Labelling — Natasha's Law — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#dc3545;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#dc3545;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.law-box{background:#f8d7da;border:1px solid #f5c2c7;border-radius:8px;padding:12px 16px;margin-bottom:12px;}
.law-box h5{color:#58151c;margin-bottom:8px;font-size:13px;}
.law-box ul{font-size:11px;color:#58151c;padding-left:16px;margin:0;}
.law-box li{margin-bottom:3px;}
.product-card{border:1px solid #dee2e6;border-radius:8px;margin-bottom:14px;overflow:hidden;}
.pc-header{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:#f1f5fd;cursor:pointer;border-bottom:1px solid #dee2e6;}
.pc-header:hover{background:#e8f0fe;}
.pc-body{padding:14px;display:none;}
.allergen-check-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:5px;margin-bottom:10px;}
.ac-item{display:flex;flex-direction:column;align-items:center;gap:3px;padding:6px 4px;border:1px solid #dee2e6;border-radius:5px;font-size:9px;text-align:center;cursor:pointer;transition:all .15s;}
.ac-item:hover{background:#fff3cd;}
.ac-item.has-allergen{background:#f8d7da;border-color:#dc3545;color:#58151c;}
.ac-item input[type=checkbox]{accent-color:#dc3545;cursor:pointer;}
.label-preview{background:#fff;border:2px solid #212529;border-radius:4px;padding:10px 12px;font-size:11px;margin-top:12px;}
.lp-title{font-weight:700;font-size:13px;margin-bottom:4px;}
.lp-ingredients{font-size:10px;line-height:1.5;}
.allergen-highlight{font-weight:700;text-transform:uppercase;}
.label-status-ok{background:#d1e7dd;color:#0a3622;padding:3px 10px;border-radius:99px;font-size:10px;}
.label-status-no{background:#f8d7da;color:#58151c;padding:3px 10px;border-radius:99px;font-size:10px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}.pc-body{display:block!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-tag"></i> PPDS Food Labelling — Natasha's Law</h1>
    <p>Pre-Packaged for Direct Sale — legal requirement since 1 October 2021 (Food Information Regulations)</p>
  </div>

  <div class="law-box">
    <h5><i class="bi bi-exclamation-triangle-fill"></i> Legal Requirement — What is PPDS?</h5>
    <ul>
      <li><strong>PPDS food</strong> is any food packaged on your premises <em>before</em> the customer selects or orders it — e.g. pre-made sandwiches, salads in pots, cakes in packaging, pies displayed for sale, burgers kept under a hot lamp.</li>
      <li>Every PPDS product <strong>must carry a label</strong> showing: the name of the food + a full ingredients list with all 14 allergens <strong>emphasised (e.g. in bold or CAPITALS)</strong>.</li>
      <li>Failure to comply can result in <strong>prosecution, unlimited fines and imprisonment</strong>.</li>
      <li>Food packaged <em>after</em> the customer orders (e.g. a freshly made takeaway) is <strong>not</strong> PPDS — but you must still provide allergen information verbally or in writing on request.</li>
    </ul>
  </div>

  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Add a PPDS product</h5>
    <div class="row g-2">
      <div class="col-sm-4"><input type="text" class="form-control form-control-sm" id="p-name" placeholder="Product name *"></div>
      <div class="col-sm-5"><input type="text" class="form-control form-control-sm" id="p-desc" placeholder="Description (e.g. Pre-made chicken salad sandwich)"></div>
      <div class="col-sm-3"><button class="btn btn-danger btn-sm w-100" onclick="addProduct()"><i class="bi bi-plus"></i> Add product</button></div>
    </div>
  </div>

  <?php if (empty($products)): ?>
  <div class="panel">
    <p class="text-muted" style="font-size:12px;font-style:italic">No PPDS products added yet. If your business pre-packages any food before sale, add it above.</p>
  </div>
  <?php endif; ?>

  <?php foreach ($products as $p):
    $hasAllergens = array_filter(array_intersect_key((array)$p, $allergenCols));
    $labelOk = $p['label_checked'];
  ?>
  <div class="product-card">
    <div class="pc-header" onclick="toggleCard('pc-body-<?= $p['id'] ?>')">
      <div>
        <strong style="font-size:13px"><?= htmlspecialchars($p['product_name']) ?></strong>
        <?php if ($p['description']): ?>
          <span style="color:#6c757d;font-size:11px;margin-left:8px"><?= htmlspecialchars($p['description']) ?></span>
        <?php endif; ?>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="<?= $labelOk ? 'label-status-ok' : 'label-status-no' ?>">
          <?= $labelOk ? '&#10003; Label verified' : '&#9888; Label not yet verified' ?>
        </span>
        <button class="btn btn-outline-danger btn-sm no-print" style="font-size:10px;padding:2px 8px"
          onclick="event.stopPropagation();deleteProduct(<?= $p['id'] ?>)"><i class="bi bi-trash"></i></button>
      </div>
    </div>

    <div class="pc-body" id="pc-body-<?= $p['id'] ?>">
      <!-- Ingredients -->
      <div class="mb-3">
        <label style="font-size:11px;font-weight:600;display:block;margin-bottom:4px">
          Full ingredients list
          <span style="color:#dc3545;font-weight:400"> — type allergens in CAPITALS or bold within the list (e.g. WHEAT flour, MILK, EGG)</span>
        </label>
        <textarea class="form-control form-control-sm" rows="3" style="font-size:11px"
          placeholder="e.g. Bread (WHEAT flour, water, yeast, salt), chicken breast, mayonnaise (EGG, sunflower oil), lettuce, tomato"
          onchange="updateField(<?= $p['id'] ?>,'ingredients',this.value)"><?= htmlspecialchars($p['ingredients']??'') ?></textarea>
      </div>

      <!-- Allergen checkboxes -->
      <div style="font-size:11px;font-weight:600;margin-bottom:6px">Allergens present in this product (tick all that apply):</div>
      <div class="allergen-check-grid">
        <?php foreach ($allergenCols as $col => $label): ?>
        <div class="ac-item <?= $p[$col] ? 'has-allergen' : '' ?>" onclick="toggleAllergen(<?= $p['id'] ?>, '<?= $col ?>', this)">
          <input type="checkbox" <?= $p[$col]?'checked':'' ?> onclick="event.stopPropagation();toggleAllergen(<?= $p['id'] ?>,'<?= $col ?>',this.closest('.ac-item'))">
          <span><?= $label ?></span>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- May contain -->
      <div class="mb-3">
        <label style="font-size:11px;font-weight:600;display:block;margin-bottom:3px">Precautionary allergen labelling — "may contain" statement (only if genuine cross-contamination risk after full risk assessment)</label>
        <input type="text" class="form-control form-control-sm" style="font-size:11px"
          value="<?= htmlspecialchars($p['may_contain']) ?>"
          placeholder="e.g. May contain traces of peanuts and tree nuts"
          onchange="updateField(<?= $p['id'] ?>,'may_contain',this.value)">
      </div>

      <!-- Label preview -->
      <div class="label-preview">
        <div class="lp-title" id="lp-name-<?= $p['id'] ?>"><?= htmlspecialchars($p['product_name']) ?></div>
        <div class="lp-ingredients" id="lp-ing-<?= $p['id'] ?>">
          <?= $p['ingredients'] ? nl2br(htmlspecialchars($p['ingredients'])) : '<em style="color:#999">Ingredients list not yet entered</em>' ?>
        </div>
        <?php if ($p['may_contain']): ?>
        <div style="margin-top:4px;font-size:10px;font-weight:600"><?= htmlspecialchars($p['may_contain']) ?></div>
        <?php endif; ?>
      </div>

      <!-- Label verification -->
      <div class="row g-2 mt-3 align-items-end">
        <div class="col-sm-3">
          <label style="font-size:11px">Label verified on</label>
          <input type="date" class="form-control form-control-sm"
            value="<?= $p['label_date']??'' ?>"
            onchange="updateField(<?= $p['id'] ?>,'label_date',this.value)">
        </div>
        <div class="col-sm-3">
          <label style="font-size:11px">Verified by</label>
          <input type="text" class="form-control form-control-sm"
            value="<?= htmlspecialchars($p['checked_by']) ?>"
            placeholder="Name"
            onchange="updateField(<?= $p['id'] ?>,'checked_by',this.value)">
        </div>
        <div class="col-sm-3">
          <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="lc-<?= $p['id'] ?>"
              <?= $p['label_checked']?'checked':'' ?>
              onchange="updateField(<?= $p['id'] ?>,'label_checked',this.checked?1:0);document.getElementById('lc-status-<?= $p['id'] ?>').textContent=this.checked?'&#10003; Label verified':'&#9888; Not verified'">
            <label class="form-check-label" for="lc-<?= $p['id'] ?>" style="font-size:11px">
              Label has been checked and is compliant with Natasha's Law
            </label>
          </div>
        </div>
        <div class="col-sm-3">
          <div style="font-size:11px" id="lc-status-<?= $p['id'] ?>">
            <?= $p['label_checked'] ? '&#10003; Label verified' : '&#9888; Not verified' ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

  <!-- Guidance panel -->
  <div class="panel">
    <h5>PPDS Compliance Checklist</h5>
    <div style="font-size:11px">
      <p><strong>Your PPDS label must include:</strong></p>
      <ul style="padding-left:18px;margin-bottom:10px">
        <li>The <strong>name of the food</strong></li>
        <li>A <strong>full ingredients list</strong> — ingredients listed in descending order by weight</li>
        <li>All 14 allergens <strong>emphasised</strong> every time they appear (e.g. bold, CAPITALS, or different colour)</li>
        <li>Minimum font size: <strong>1.2mm x-height</strong> (or 0.9mm if surface area under 80cm²)</li>
      </ul>
      <p><strong>What does NOT need a PPDS label:</strong></p>
      <ul style="padding-left:18px;margin-bottom:10px">
        <li>Food made fresh to order and handed to the customer (e.g. a freshly made takeaway in a bag)</li>
        <li>Food packed in very small packaging (under 10cm² surface area) — but allergens must still be declared</li>
      </ul>
      <p><strong>Review your labels whenever:</strong></p>
      <ul style="padding-left:18px;margin:0">
        <li>A recipe or ingredient changes</li>
        <li>A supplier changes a product formulation</li>
        <li>You introduce a new product</li>
      </ul>
    </div>
  </div>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleCard(id){const b=document.getElementById(id);b.style.display=b.style.display==='none'?'block':'none';}
function addProduct(){
  const name=document.getElementById('p-name').value.trim();if(!name)return;
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'add_product',product_name:name,description:document.getElementById('p-desc').value})})
    .then(r=>r.json()).then(()=>location.reload());
}
function updateField(id,field,value){
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'update_field',id,field,value})}).then(()=>showStatus());
}
function toggleAllergen(id,col,el){
  const cb=el.querySelector('input[type=checkbox]');
  // If called from checkbox, el is the .ac-item div; toggle checkbox state
  const newState=!cb.checked; cb.checked=newState;
  el.classList.toggle('has-allergen',newState);
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'update_field',id,field:col,value:newState?1:0})}).then(()=>showStatus());
}
function deleteProduct(id){if(!confirm('Remove this product?'))return;fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'delete_product',id})}).then(()=>location.reload());}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
