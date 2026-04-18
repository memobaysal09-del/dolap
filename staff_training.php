<?php
// =====================================================
// staff_training.php — Staff Training Record
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_staff') {
        $name = trim($_POST['name'] ?? '');
        if (!$name) { echo json_encode(['status'=>'error']); exit; }
        $pdo->prepare("INSERT INTO staff_training (staff_name,staff_role,staff_phone,staff_email) VALUES (?,?,?,?)")
            ->execute([$name, $_POST['role']??'', $_POST['phone']??'', $_POST['email']??'']);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'toggle_training') {
        $staffId   = (int)$_POST['staff_id'];
        $moduleKey = $_POST['module_key'];
        $stmt = $pdo->prepare("SELECT id FROM staff_training_records WHERE staff_id=? AND module_key=?");
        $stmt->execute([$staffId, $moduleKey]);
        if ($stmt->fetch()) {
            $pdo->prepare("DELETE FROM staff_training_records WHERE staff_id=? AND module_key=?")->execute([$staffId,$moduleKey]);
            echo json_encode(['status'=>'removed']);
        } else {
            $pdo->prepare("INSERT INTO staff_training_records (staff_id,module_key,trained_date,trained_by) VALUES (?,?,?,?)")
                ->execute([$staffId,$moduleKey,$_POST['trained_date']??date('Y-m-d'),$_POST['trained_by']??'']);
            echo json_encode(['status'=>'added']);
        }

    } elseif ($action === 'remove_staff') {
        $pdo->prepare("UPDATE staff_training SET active=0 WHERE id=?")->execute([(int)$_POST['staff_id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$staffList  = $pdo->query("SELECT * FROM staff_training WHERE active=1 ORDER BY staff_name")->fetchAll(PDO::FETCH_ASSOC);
$allRecords = $pdo->query("SELECT * FROM staff_training_records")->fetchAll(PDO::FETCH_ASSOC);
$trainingMap = [];
foreach ($allRecords as $r) {
    $trainingMap[$r['staff_id']][$r['module_key']] = $r;
}

$modules = [
    'First day' => [
        'working_with_food'  => 'Working with food — factsheet',
        'opening_closing'    => 'Opening and closing checks',
    ],
    'Cross-contamination' => [
        'personal_hygiene'   => 'Personal hygiene and fitness to work',
        'cloths'             => 'Cloths',
        'separating_foods'   => 'Separating foods',
        'food_allergies'     => 'Food hypersensitivity (allergy, intolerance, Coeliac)',
        'physical_chemical'  => 'Physical and chemical contamination',
        'pest_control'       => 'Pest control',
        'maintenance'        => 'Maintenance',
    ],
    'Cleaning' => [
        'handwashing'        => 'Handwashing',
        'cleaning_eff'       => 'Cleaning effectively (two-stage clean)',
        'clear_clean'        => 'Clear and clean as you go',
        'cleaning_schedule'  => 'Cleaning schedule',
    ],
    'Chilling' => [
        'chilled_storage'    => 'Chilled storage and displaying chilled food',
        'chilling_down'      => 'Chilling down hot food',
        'defrosting'         => 'Defrosting',
        'freezing'           => 'Freezing',
    ],
    'Cooking' => [
        'cooking_safely'     => 'Cooking safely',
        'foods_extra_care'   => 'Foods that need extra care',
        'reheating'          => 'Reheating',
        'checking_menu'      => 'Checking your menu',
        'hot_holding'        => 'Hot holding',
        'ready_to_eat'       => 'Ready-to-eat food',
        'acrylamide'         => 'Acrylamide',
    ],
    'Management' => [
        'extra_checks'       => 'Extra checks',
        'prove_it'           => 'Prove it (temperature probe use)',
        'allergen_info'      => 'Managing food allergen information',
        'suppliers'          => 'Suppliers and contractors',
        'stock_control'      => 'Stock control',
        'product_withdrawal' => 'Product withdrawal and recall',
    ],
    'Additional training' => [
        'level2_food_safety' => 'Level 2 Award in Food Safety',
        'allergen_training'  => 'Allergen awareness training',
        'fire_safety'        => 'Fire safety',
        'first_aid'          => 'First aid',
    ],
];

$totalModules = array_sum(array_map('count', $modules));
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Training Record — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#198754;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}
.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel>h5{font-size:14px;font-weight:600;color:#198754;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.staff-card{border:1px solid #dee2e6;border-radius:8px;margin-bottom:12px;overflow:hidden;}
.staff-hdr{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:#f1f5fd;cursor:pointer;border-bottom:1px solid #dee2e6;}
.staff-hdr:hover{background:#e8f0fe;}
.avatar{width:36px;height:36px;border-radius:50%;background:#198754;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:13px;flex-shrink:0;}
.prog-bar{height:6px;background:#dee2e6;border-radius:99px;overflow:hidden;width:120px;}
.prog-fill{height:100%;background:#198754;border-radius:99px;transition:width .3s;}
.staff-body{padding:14px;display:none;}
.ts-group{margin-bottom:12px;}
.ts-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#6c757d;margin-bottom:6px;}
.training-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:5px;}
.ti{display:flex;align-items:center;gap:6px;padding:6px 8px;border:1px solid #dee2e6;border-radius:5px;font-size:11px;cursor:pointer;transition:all .15s;}
.ti:hover{border-color:#198754;background:#f0faf5;}
.ti.trained{background:#d1e7dd;border-color:#198754;}
.ti input[type=checkbox]{accent-color:#198754;cursor:pointer;flex-shrink:0;}
.ti .ti-name{flex:1;}
.ti .ti-date{font-size:9px;color:#6c757d;white-space:nowrap;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}.staff-body{display:block!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-people"></i> Staff Training Record</h1>
    <p>Record all safe-method training for each member of staff — SFBB legal requirement</p>
  </div>

  <div class="panel no-print">
    <h5><i class="bi bi-person-plus"></i> Add a member of staff</h5>
    <div class="row g-2">
      <div class="col-sm-3"><input type="text" class="form-control form-control-sm" id="s-name" placeholder="Full name *"></div>
      <div class="col-sm-2"><input type="text" class="form-control form-control-sm" id="s-role" placeholder="Role (e.g. Chef)"></div>
      <div class="col-sm-2"><input type="text" class="form-control form-control-sm" id="s-phone" placeholder="Telephone"></div>
      <div class="col-sm-3"><input type="email" class="form-control form-control-sm" id="s-email" placeholder="Email address"></div>
      <div class="col-sm-2"><button class="btn btn-success btn-sm w-100" onclick="addStaff()"><i class="bi bi-plus"></i> Add</button></div>
    </div>
  </div>

  <div class="panel">
    <h5><i class="bi bi-card-list"></i> Training records</h5>
    <?php if (empty($staffList)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No staff members added yet.</p>
    <?php endif; ?>

    <?php foreach ($staffList as $staff):
      $recs      = $trainingMap[$staff['id']] ?? [];
      $doneCount = count($recs);
      $pct       = $totalModules > 0 ? round($doneCount/$totalModules*100) : 0;
      $initials  = strtoupper(implode('',array_map(fn($w)=>$w[0],explode(' ',$staff['staff_name']))));
      $initials  = substr($initials,0,2);
    ?>
    <div class="staff-card" id="sc-<?= $staff['id'] ?>">
      <div class="staff-hdr" onclick="toggleCard(<?= $staff['id'] ?>)">
        <div class="d-flex align-items-center gap-2">
          <div class="avatar"><?= $initials ?></div>
          <div>
            <div style="font-weight:600;font-size:13px"><?= htmlspecialchars($staff['staff_name']) ?></div>
            <div style="font-size:11px;color:#6c757d">
              <?= htmlspecialchars($staff['staff_role']) ?>
              <?php if($staff['staff_phone']): ?>&middot; <?= htmlspecialchars($staff['staff_phone']) ?><?php endif; ?>
            </div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <div>
            <div style="font-size:10px;color:#6c757d;text-align:right"><?= $doneCount ?>/<?= $totalModules ?> modules</div>
            <div class="prog-bar"><div class="prog-fill" style="width:<?= $pct ?>%"></div></div>
          </div>
          <button class="btn btn-outline-danger btn-sm no-print" style="font-size:10px;padding:2px 8px"
            onclick="event.stopPropagation();removeStaff(<?= $staff['id'] ?>)">
            <i class="bi bi-person-x"></i>
          </button>
        </div>
      </div>

      <div class="staff-body" id="body-<?= $staff['id'] ?>">
        <div class="row g-2 mb-3 no-print">
          <div class="col-auto">
            <label style="font-size:11px">Trained by:</label>
            <input type="text" class="form-control form-control-sm d-inline-block" id="trainer-<?= $staff['id'] ?>" placeholder="Manager's name" style="width:170px">
          </div>
          <div class="col-auto">
            <label style="font-size:11px">Date of training:</label>
            <input type="date" class="form-control form-control-sm d-inline-block" id="tdate-<?= $staff['id'] ?>" value="<?= date('Y-m-d') ?>" style="width:155px">
          </div>
        </div>

        <?php foreach ($modules as $groupName => $items): ?>
        <div class="ts-group">
          <div class="ts-label"><?= $groupName ?></div>
          <div class="training-grid">
            <?php foreach ($items as $key => $name):
              $rec     = $recs[$key] ?? null;
              $trained = !empty($rec);
            ?>
            <div class="ti <?= $trained?'trained':'' ?>" id="ti-<?= $staff['id'] ?>-<?= $key ?>"
                 onclick="toggleTraining(<?= $staff['id'] ?>,'<?= $key ?>')">
              <input type="checkbox" <?= $trained?'checked':'' ?>
                     onclick="event.stopPropagation();toggleTraining(<?= $staff['id'] ?>,'<?= $key ?>')">
              <span class="ti-name"><?= $name ?></span>
              <span class="ti-date"><?= $rec ? date('d/m/y',strtotime($rec['trained_date'])) : '' ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleCard(id){const b=document.getElementById('body-'+id);b.style.display=b.style.display==='none'?'block':'none';}
function addStaff(){
  const name=document.getElementById('s-name').value.trim();
  if(!name)return;
  const data=new URLSearchParams({ajax:1,action:'add_staff',name,role:document.getElementById('s-role').value,phone:document.getElementById('s-phone').value,email:document.getElementById('s-email').value});
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>location.reload());
}
function toggleTraining(staffId,key){
  const by=document.getElementById('trainer-'+staffId)?.value||'';
  const dt=document.getElementById('tdate-'+staffId)?.value||'';
  const data=new URLSearchParams({ajax:1,action:'toggle_training',staff_id:staffId,module_key:key,trained_by:by,trained_date:dt});
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(resp=>{
    const el=document.getElementById('ti-'+staffId+'-'+key);
    const cb=el.querySelector('input');
    if(resp.status==='added'){el.classList.add('trained');cb.checked=true;el.querySelector('.ti-date').textContent=new Date().toLocaleDateString('en-GB',{day:'2-digit',month:'2-digit',year:'2-digit'});}
    else{el.classList.remove('trained');cb.checked=false;el.querySelector('.ti-date').textContent='';}
    showStatus();
  });
}
function removeStaff(id){if(!confirm('Remove this member of staff?'))return;fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'remove_staff',staff_id:id})}).then(()=>location.reload());}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
