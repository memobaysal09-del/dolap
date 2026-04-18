<?php
// =====================================================
// allergens.php — Allergen Information Matrix
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';
    $allergenFields = ['gluten','crustaceans','eggs','fish','peanuts','soya','milk',
                       'nuts','celery','mustard','sesame','sulphur','lupin','molluscs','notes'];

    if ($action === 'add_dish') {
        $name = trim($_POST['dish_name'] ?? '');
        if (!$name) { echo json_encode(['status'=>'error']); exit; }
        $pdo->prepare("INSERT INTO allergen_dishes (dish_name) VALUES (?)")->execute([$name]);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'update_allergen') {
        $id    = (int)$_POST['dish_id'];
        $field = $_POST['field'];
        if (!in_array($field, $allergenFields)) { echo json_encode(['status'=>'error']); exit; }
        $val = ($field === 'notes') ? $_POST['value'] : (int)$_POST['value'];
        $pdo->prepare("UPDATE allergen_dishes SET $field=? WHERE id=?")->execute([$val, $id]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'delete_dish') {
        $pdo->prepare("UPDATE allergen_dishes SET active=0 WHERE id=?")->execute([(int)$_POST['dish_id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$dishes = $pdo->query("SELECT * FROM allergen_dishes WHERE active=1 ORDER BY dish_name")->fetchAll(PDO::FETCH_ASSOC);

$allergenCols = [
    'gluten'      => 'Cereals containing gluten',
    'crustaceans' => 'Crustaceans',
    'eggs'        => 'Eggs',
    'fish'        => 'Fish',
    'peanuts'     => 'Peanuts',
    'soya'        => 'Soya',
    'milk'        => 'Milk',
    'nuts'        => 'Nuts',
    'celery'      => 'Celery',
    'mustard'     => 'Mustard',
    'sesame'      => 'Sesame seeds',
    'sulphur'     => 'Sulphur dioxide',
    'lupin'       => 'Lupin',
    'molluscs'    => 'Molluscs',
];

$allergenShort = [
    'gluten'=>'Gluten','crustaceans'=>'Crustaceans','eggs'=>'Eggs','fish'=>'Fish',
    'peanuts'=>'Peanuts','soya'=>'Soya','milk'=>'Milk','nuts'=>'Nuts',
    'celery'=>'Celery','mustard'=>'Mustard','sesame'=>'Sesame','sulphur'=>'Sulphur',
    'lupin'=>'Lupin','molluscs'=>'Molluscs',
];

$allergenDetails = [
    'gluten'      => 'Wheat (including spelt and Khorasan wheat), barley, rye and oats — bread, pasta, cakes, pastry, sauces, soups',
    'crustaceans' => 'Prawns, lobster, scampi, crab, shrimp paste',
    'eggs'        => 'Cakes, mousses, sauces, pasta, quiche, foods brushed with egg or containing mayonnaise',
    'fish'        => 'Some salad dressings, pizzas, relishes, fish sauce, some soy and Worcestershire sauces',
    'peanuts'     => 'Sauces, cakes, desserts — including groundnut oil and peanut flour',
    'soya'        => 'Tofu or beancurd, edamame, tempeh, soya flour, some ice cream, sauces, meat products',
    'milk'        => 'Yoghurt, cream, cheese, butter, milk powders; also foods glazed with milk',
    'nuts'        => 'Almonds, hazelnuts, walnuts, pecan nuts, Brazil nuts, pistachio, cashew, macadamia — sauces, desserts, bread, ice cream, marzipan',
    'celery'      => 'Celery stalks, leaves, seeds and celeriac — salads, soups, celery salt, some meat products',
    'mustard'     => 'Liquid mustard, mustard cress, mustard powder, mustard seeds — dressings, marinades, soups, curries, meat products',
    'sesame'      => 'Bread, breadsticks, tahini, houmous, sesame oil',
    'sulphur'     => 'Meat products, dried fruit and vegetables, wine, beer, fruit juice drinks — when above 10 mg/kg in finished product',
    'lupin'       => 'Some bread and pastry types — lupin flour and seeds',
    'molluscs'    => 'Mussels, whelks, squid, land snails, oyster sauce',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Allergen Matrix — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#198754;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}
.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#198754;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.matrix-wrap{overflow-x:auto;}
.matrix-table{border-collapse:collapse;font-size:11px;min-width:900px;}
.matrix-table th,.matrix-table td{border:1px solid #dee2e6;padding:4px 5px;vertical-align:middle;text-align:center;}
.matrix-table th{background:#f1f5fd;font-weight:600;font-size:9px;line-height:1.2;}
.matrix-table th.dish-col{text-align:left;min-width:150px;font-size:10px;}
.matrix-table td.dish-cell{text-align:left;font-weight:600;font-size:11px;}
.matrix-table input[type=checkbox]{accent-color:#198754;width:13px;height:13px;cursor:pointer;}
.allergen-on{background:#fff3cd!important;}
.del-btn{background:none;border:none;color:#dc3545;cursor:pointer;font-size:14px;padding:0 3px;}
.ref-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px;}
.ref-card{border:1px solid #dee2e6;border-radius:6px;padding:8px 10px;background:#f8f9fa;}
.ref-card strong{font-size:11px;color:#198754;display:block;margin-bottom:2px;}
.ref-card small{font-size:10px;color:#555;line-height:1.4;}
.emergency-box{background:#f8d7da;border:1px solid #f5c2c7;border-radius:8px;padding:12px 16px;margin-bottom:12px;}
.emergency-box h5{color:#58151c;margin-bottom:8px;}
.emergency-box ol{font-size:12px;color:#58151c;padding-left:18px;margin:0;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}body{font-size:8px;}.matrix-table th,.matrix-table td{padding:2px 3px;font-size:7px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-exclamation-triangle"></i> Allergen Information Matrix</h1>
    <p>Legal requirement — provide allergen information for all food you prepare (Food Information Regulations 2014)</p>
  </div>

  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Add a dish or menu item</h5>
    <div class="input-group input-group-sm" style="max-width:420px">
      <input type="text" class="form-control" id="new-dish-name" placeholder="e.g. Chicken tikka masala, Prawn cocktail..." onkeydown="if(event.key==='Enter')addDish()">
      <button class="btn btn-success" onclick="addDish()"><i class="bi bi-plus"></i> Add</button>
    </div>
  </div>

  <div class="panel">
    <h5><i class="bi bi-table"></i> Allergen Matrix</h5>
    <?php if (empty($dishes)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No dishes added yet. Use the form above to add your first menu item.</p>
    <?php else: ?>
    <div class="matrix-wrap">
    <table class="matrix-table">
      <thead>
        <tr>
          <th class="dish-col">Dish / Ingredient</th>
          <?php foreach ($allergenShort as $key => $short): ?>
          <th title="<?= htmlspecialchars($allergenCols[$key]) ?>"><?= $short ?></th>
          <?php endforeach; ?>
          <th style="min-width:110px">Notes (e.g. may contain)</th>
          <th class="no-print"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($dishes as $d): ?>
        <tr id="row-<?= $d['id'] ?>">
          <td class="dish-cell"><?= htmlspecialchars($d['dish_name']) ?></td>
          <?php foreach ($allergenShort as $key => $short): ?>
          <td id="cell-<?= $d['id'] ?>-<?= $key ?>" class="<?= $d[$key] ? 'allergen-on' : '' ?>">
            <input type="checkbox" <?= $d[$key]?'checked':'' ?> onchange="updateAllergen(<?= $d['id'] ?>,'<?= $key ?>',this.checked)">
          </td>
          <?php endforeach; ?>
          <td>
            <input type="text" class="form-control form-control-sm" style="font-size:10px;min-width:100px"
              value="<?= htmlspecialchars($d['notes']) ?>" placeholder="May contain..."
              onchange="updateNotes(<?= $d['id'] ?>,this.value)">
          </td>
          <td class="no-print">
            <button class="del-btn" onclick="deleteDish(<?= $d['id'] ?>)" title="Remove"><i class="bi bi-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="mt-2 no-print">
      <button class="btn btn-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print matrix</button>
    </div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h5><i class="bi bi-info-circle"></i> The 14 Regulated Allergens — Reference Guide</h5>
    <div class="ref-grid">
      <?php foreach ($allergenCols as $key => $label): ?>
      <div class="ref-card">
        <strong><?= $label ?></strong>
        <small><?= $allergenDetails[$key] ?></small>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="emergency-box">
    <h5><i class="bi bi-alarm"></i> Severe Allergic Reaction — Emergency Procedure</h5>
    <ol>
      <li>Do <strong>not</strong> move the customer</li>
      <li>Call <strong>999</strong> immediately — state "anaphylaxis suspected"</li>
      <li>Send someone outside to wait for the ambulance</li>
      <li>If the customer has an adrenalin auto-injector (Epi-pen), help them to use it</li>
    </ol>
  </div>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function addDish(){
  const name=document.getElementById('new-dish-name').value.trim();
  if(!name)return;
  send({action:'add_dish',dish_name:name},()=>location.reload());
}
function updateAllergen(id,field,checked){
  document.getElementById('cell-'+id+'-'+field).className=checked?'allergen-on':'';
  send({action:'update_allergen',dish_id:id,field:field,value:checked?1:0});
}
function updateNotes(id,val){send({action:'update_allergen',dish_id:id,field:'notes',value:val});}
function deleteDish(id){if(!confirm('Remove this dish from the matrix?'))return;send({action:'delete_dish',dish_id:id},()=>location.reload());}
function send(params,cb){
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,...params})})
    .then(r=>r.json()).then(()=>{showStatus();if(cb)cb();});
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
