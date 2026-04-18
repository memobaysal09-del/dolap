<?php
// =====================================================
// acrylamide.php — Acrylamide Action Plan
// Legal requirement under EU 2017/2158 (retained in UK law)
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $fields = ['food_type','food_desc','oil_supplier','oil_type','cook_temp','target_colour',
                   'soak_method','timer_used','colour_chart','notes','reviewed_by','review_date'];
        $vals = [];
        foreach ($fields as $f) {
            $v = $_POST[$f] ?? '';
            if ($f === 'timer_used' || $f === 'colour_chart') $v = isset($_POST[$f]) ? 1 : 0;
            if ($f === 'cook_temp') $v = $v !== '' ? (float)$v : null;
            $vals[] = $v;
        }
        if ($id) {
            $set = implode('=?,', $fields) . '=?';
            $pdo->prepare("UPDATE acrylamide_actions SET $set WHERE id=?")->execute(array_merge($vals, [$id]));
        } else {
            $ph = implode(',', array_fill(0, count($fields), '?'));
            $pdo->prepare("INSERT INTO acrylamide_actions (" . implode(',', $fields) . ") VALUES ($ph)")->execute($vals);
        }
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'delete') {
        $pdo->prepare("UPDATE acrylamide_actions SET active=0 WHERE id=?")->execute([(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$actions = $pdo->query("SELECT * FROM acrylamide_actions WHERE active=1 ORDER BY food_type,food_desc")->fetchAll(PDO::FETCH_ASSOC);

$foodTypes = [
    'chips_fries'   => 'Chips / French fries / cut potatoes (deep-fried)',
    'bread'         => 'Bread products (loaves, rolls, baguettes, toast)',
    'sweet_bakery'  => 'Sweet bakery (cookies, biscuits, scones, crumpets)',
    'savoury_bakery'=> 'Savoury bakery (crackers, crispbread, breadsticks)',
    'toast'         => 'Toast / toasted sandwiches / panini',
    'other'         => 'Other high-starch food cooked above 120°C',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Acrylamide Action Plan — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#fd7e14;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#fd7e14;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.colour-guide{display:flex;gap:6px;align-items:center;margin:10px 0;}
.colour-block{width:40px;height:30px;border-radius:4px;border:1px solid #dee2e6;display:flex;align-items:center;justify-content:center;font-size:9px;font-weight:600;}
.action-card{border:1px solid #dee2e6;border-radius:8px;padding:12px 14px;margin-bottom:10px;}
.action-card h6{font-size:12px;font-weight:600;color:#fd7e14;margin-bottom:8px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-fire"></i> Acrylamide Action Plan</h1>
    <p>Legal requirement — mitigation measures required under UK retained law (Commission Regulation 2017/2158)</p>
  </div>

  <div class="panel">
    <h5>What is acrylamide and why does it matter?</h5>
    <div style="font-size:11px">
      <p>Acrylamide is a chemical that forms naturally when starchy foods are cooked at high temperatures (above 120°C) — frying, roasting, baking, grilling or toasting. It has the potential to cause cancer in humans.</p>
      <p>UK law requires food businesses that produce the affected food types to put <strong>practical mitigation measures</strong> in place. You must be able to demonstrate these to an Environmental Health Officer.</p>
      <p><strong>The golden rule: aim for a golden yellow colour or lighter — never brown or dark.</strong></p>
      <div class="colour-guide">
        <span style="font-size:11px">Target colour:</span>
        <div class="colour-block" style="background:#f5d78e">Light<br>yellow</div>
        <div class="colour-block" style="background:#e8b84b">Golden<br>yellow ✓</div>
        <div class="colour-block" style="background:#c07c1a;color:#fff">Light<br>brown !</div>
        <div class="colour-block" style="background:#7a4a0a;color:#fff">Brown<br>✗</div>
        <div class="colour-block" style="background:#2a1a0a;color:#fff">Dark<br>✗✗</div>
        <span style="font-size:10px;color:#dc3545">Discard anything darker than light brown</span>
      </div>
    </div>
  </div>

  <!-- ADD FORM -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Add a food type to your action plan</h5>
    <input type="hidden" id="edit-id" value="0">
    <div class="row g-2 mb-3">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Food type</label>
        <select class="form-select form-select-sm" id="a-type">
          <?php foreach ($foodTypes as $k=>$v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Specific dish / product</label>
        <input type="text" class="form-control form-control-sm" id="a-desc" placeholder="e.g. Chunky chips, white toast, shortbread">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Cooking temp (°C)</label>
        <input type="number" class="form-control form-control-sm" id="a-temp" placeholder="e.g. 170" step="1" max="250">
      </div>
      <div class="col-sm-2">
        <label class="form-label" style="font-size:11px">Target colour</label>
        <input type="text" class="form-control form-control-sm" id="a-colour" value="Golden yellow or lighter">
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Oil type (for frying)</label>
        <input type="text" class="form-control form-control-sm" id="a-oil-type" placeholder="e.g. Refined sunflower oil">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Oil supplier</label>
        <input type="text" class="form-control form-control-sm" id="a-oil-supplier" placeholder="Supplier name">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Pre-cooking treatment (e.g. soaking, blanching)</label>
        <input type="text" class="form-control form-control-sm" id="a-soak" placeholder="e.g. Soak in cold water 30 mins, rinse, drain">
      </div>
    </div>
    <div class="row g-2 mb-3">
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Notes / specific instructions for staff</label>
        <textarea class="form-control form-control-sm" id="a-notes" rows="2" placeholder="e.g. Fill basket only halfway. Skim fryer every 30 minutes. Filter oil daily."></textarea>
      </div>
      <div class="col-sm-3">
        <div class="form-check mt-4"><input class="form-check-input" type="checkbox" id="a-timer"><label class="form-check-label" for="a-timer" style="font-size:11px">Timer used to prevent over-cooking</label></div>
        <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="a-chart"><label class="form-check-label" for="a-chart" style="font-size:11px">Colour chart available for staff</label></div>
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Reviewed by</label>
        <input type="text" class="form-control form-control-sm" id="a-reviewed-by">
        <label class="form-label mt-1" style="font-size:11px">Review date</label>
        <input type="date" class="form-control form-control-sm" id="a-review-date">
      </div>
    </div>
    <button class="btn btn-warning btn-sm text-white" onclick="saveAction()"><i class="bi bi-save"></i> Save to action plan</button>
  </div>

  <!-- ACTION PLAN LIST -->
  <div class="panel">
    <h5>Your acrylamide action plan</h5>
    <?php if (empty($actions)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No foods added yet. If you cook any of the food types listed above, add them to your plan.</p>
    <?php else: ?>
      <?php foreach ($actions as $a): ?>
      <div class="action-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <h6><?= htmlspecialchars($a['food_desc'] ?: $foodTypes[$a['food_type']] ?? $a['food_type']) ?></h6>
          <button class="btn btn-outline-danger btn-sm no-print" style="font-size:10px;padding:2px 6px" onclick="deleteAction(<?= $a['id'] ?>)"><i class="bi bi-trash"></i></button>
        </div>
        <div class="row g-1" style="font-size:11px">
          <div class="col-sm-3"><strong>Food type:</strong> <?= $foodTypes[$a['food_type']] ?? $a['food_type'] ?></div>
          <?php if($a['cook_temp']): ?><div class="col-sm-2"><strong>Cook temp:</strong> <?= $a['cook_temp'] ?>°C</div><?php endif; ?>
          <div class="col-sm-3"><strong>Target colour:</strong> <?= htmlspecialchars($a['target_colour']) ?></div>
          <?php if($a['oil_type']): ?><div class="col-sm-3"><strong>Oil:</strong> <?= htmlspecialchars($a['oil_type']) ?></div><?php endif; ?>
          <?php if($a['soak_method']): ?><div class="col-12 mt-1"><strong>Pre-treatment:</strong> <?= htmlspecialchars($a['soak_method']) ?></div><?php endif; ?>
          <?php if($a['notes']): ?><div class="col-12 mt-1"><strong>Instructions:</strong> <?= nl2br(htmlspecialchars($a['notes'])) ?></div><?php endif; ?>
          <div class="col-12 mt-1">
            <?php if($a['timer_used']): ?><span class="badge bg-success me-1" style="font-size:9px">Timer used</span><?php endif; ?>
            <?php if($a['colour_chart']): ?><span class="badge bg-success" style="font-size:9px">Colour chart available</span><?php endif; ?>
            <?php if($a['reviewed_by']): ?><span style="color:#6c757d;font-size:10px;margin-left:6px">Reviewed: <?= htmlspecialchars($a['reviewed_by']) ?> <?= $a['review_date']?date('d/m/Y',strtotime($a['review_date'])):'' ?></span><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- GENERAL MITIGATION MEASURES -->
  <div class="panel">
    <h5>General mitigation measures — applicable to all affected foods</h5>
    <div class="row g-2" style="font-size:11px">
      <div class="col-sm-4"><strong>Potatoes</strong><br>Store raw unpeeled potatoes in fridge or cool dark place. Ask supplier for low-sugar varieties. For chips: soak 30–180 mins in cold water after cutting, rinse and drain (or blanch). Never cook from frozen directly in fryer.</div>
      <div class="col-sm-4"><strong>Frying</strong><br>Oil temperature should not exceed 175°C. Fill basket only halfway. Skim oil frequently to remove crumbs. Filter, change oil and clean equipment regularly. Use the right oil for the cooking method.</div>
      <div class="col-sm-4"><strong>Baking / grilling / toasting</strong><br>Use lowest oven temperature that achieves the desired result. Cook to golden yellow — never brown. Set a timer. For bread and dough: extend yeast fermentation time where possible. Discard burnt or heavily browned food.</div>
    </div>
  </div>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function saveAction(){
  const data=new URLSearchParams({ajax:1,action:'save',
    id:document.getElementById('edit-id').value,
    food_type:document.getElementById('a-type').value,
    food_desc:document.getElementById('a-desc').value,
    cook_temp:document.getElementById('a-temp').value,
    target_colour:document.getElementById('a-colour').value,
    oil_type:document.getElementById('a-oil-type').value,
    oil_supplier:document.getElementById('a-oil-supplier').value,
    soak_method:document.getElementById('a-soak').value,
    notes:document.getElementById('a-notes').value,
    reviewed_by:document.getElementById('a-reviewed-by').value,
    review_date:document.getElementById('a-review-date').value,
  });
  if(document.getElementById('a-timer').checked)data.append('timer_used','1');
  if(document.getElementById('a-chart').checked)data.append('colour_chart','1');
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),800);});
}
function deleteAction(id){if(!confirm('Remove this item?'))return;fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'delete',id})}).then(()=>location.reload());}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
