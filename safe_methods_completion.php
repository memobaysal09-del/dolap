<?php
// =====================================================
// safe_methods_completion.php — Safe Methods Completion Record
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';
    $key    = $_POST['method_key'] ?? '';

    if ($action === 'toggle') {
        $stmt = $pdo->prepare("SELECT completed FROM safe_methods_completion WHERE method_key=?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if (!$row) { echo json_encode(['status'=>'error']); exit; }
        if ($row['completed']) {
            $pdo->prepare("UPDATE safe_methods_completion SET completed=0,completed_by='',completed_date=NULL WHERE method_key=?")->execute([$key]);
            echo json_encode(['status'=>'unmarked']);
        } else {
            $pdo->prepare("UPDATE safe_methods_completion SET completed=1,completed_by=?,completed_date=? WHERE method_key=?")
                ->execute([$_POST['completed_by']??'', date('Y-m-d'), $key]);
            echo json_encode(['status'=>'completed']);
        }

    } elseif ($action === 'set_review') {
        $pdo->prepare("UPDATE safe_methods_completion SET review_date=? WHERE method_key=?")->execute([$_POST['review_date']??null, $key]);
        echo json_encode(['status'=>'success']);

    } elseif ($action === 'save_notes') {
        $pdo->prepare("UPDATE safe_methods_completion SET notes=? WHERE method_key=?")->execute([$_POST['notes']??'', $key]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$methods = $pdo->query(
    "SELECT * FROM safe_methods_completion
     ORDER BY FIELD(category,'cross_contamination','cleaning','chilling','cooking','management'), method_name"
)->fetchAll(PDO::FETCH_ASSOC);

$byCategory = [];
foreach ($methods as $m) $byCategory[$m['category']][] = $m;

$cats = [
    'cross_contamination' => ['label'=>'Cross-Contamination', 'icon'=>'bi-shield-x',      'colour'=>'#dc3545'],
    'cleaning'            => ['label'=>'Cleaning',            'icon'=>'bi-droplet',        'colour'=>'#0d6efd'],
    'chilling'            => ['label'=>'Chilling',            'icon'=>'bi-thermometer-snow','colour'=>'#0dcaf0'],
    'cooking'             => ['label'=>'Cooking',             'icon'=>'bi-fire',            'colour'=>'#fd7e14'],
    'management'          => ['label'=>'Management',          'icon'=>'bi-clipboard-check', 'colour'=>'#198754'],
];

$total     = count($methods);
$completed = count(array_filter($methods, fn($m) => $m['completed']));
$pct       = $total > 0 ? round($completed/$total*100) : 0;
$today     = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Safe Methods Completion Record — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#198754;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}
.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel>h5{font-size:14px;font-weight:600;margin-bottom:12px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.overall{display:flex;gap:20px;align-items:center;margin-bottom:12px;}
.op-num{font-size:36px;font-weight:700;color:#198754;line-height:1;}
.op-lbl{font-size:11px;color:#6c757d;}
.op-bar{flex:1;height:12px;background:#e9ecef;border-radius:99px;overflow:hidden;}
.op-fill{height:100%;background:#198754;border-radius:99px;transition:width .4s;}
.cat-pills{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;}
.cat-pill{display:flex;align-items:center;gap:5px;padding:4px 12px;border-radius:99px;font-size:11px;border:1px solid currentColor;cursor:pointer;transition:all .15s;}
.cat-pill.active{font-weight:600;}
.method-card{border:1px solid #dee2e6;border-radius:6px;margin-bottom:5px;overflow:hidden;transition:border-color .2s;}
.method-card.done{border-left:4px solid #198754;}
.method-card.overdue{border-left:4px solid #dc3545;}
.method-row{display:flex;align-items:center;gap:10px;padding:8px 12px;cursor:pointer;}
.method-row:hover{background:#f8f9fa;}
.method-chk{accent-color:#198754;width:16px;height:16px;cursor:pointer;flex-shrink:0;}
.method-name{flex:1;font-size:12px;font-weight:500;}
.method-meta{display:flex;gap:6px;align-items:center;font-size:10px;color:#6c757d;flex-shrink:0;flex-wrap:wrap;}
.bdone{background:#d1e7dd;color:#0a3622;padding:2px 7px;border-radius:99px;font-size:10px;}
.bpend{background:#e9ecef;color:#6c757d;padding:2px 7px;border-radius:99px;font-size:10px;}
.bover{background:#f8d7da;color:#58151c;padding:2px 7px;border-radius:99px;font-size:10px;}
.method-detail{display:none;padding:8px 12px 10px;border-top:1px solid #f0f0f0;background:#fafafa;font-size:11px;}
.detail-field{margin-bottom:8px;}
.detail-field label{font-size:10px;color:#6c757d;display:block;margin-bottom:2px;}
.detail-field input,.detail-field textarea{border:1px solid #dee2e6;border-radius:4px;padding:3px 6px;font-size:11px;font-family:inherit;}
.detail-field input:focus,.detail-field textarea:focus{outline:none;border-color:#198754;}
.detail-field textarea{width:100%;resize:vertical;min-height:48px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}.method-detail{display:block!important;}body{font-size:9px;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-shield-check"></i> Safe Methods Completion Record</h1>
    <p>Record when each safe method has been completed and when it is due for review</p>
  </div>

  <div class="panel">
    <div class="overall">
      <div>
        <div class="op-num"><?= $completed ?>/<?= $total ?></div>
        <div class="op-lbl">Safe methods completed</div>
      </div>
      <div style="flex:1">
        <div class="op-bar"><div class="op-fill" style="width:<?= $pct ?>%"></div></div>
        <div style="font-size:10px;color:#6c757d;margin-top:3px"><?= $pct ?>% complete</div>
      </div>
      <?php if($pct===100): ?><span class="bdone" style="font-size:13px;padding:6px 14px">&#10003; All complete</span><?php endif; ?>
    </div>

    <div class="cat-pills">
      <div class="cat-pill active" style="color:#198754" onclick="filterCat('all',this)">All (<?= $total ?>)</div>
      <?php foreach ($cats as $catKey => $cat):
        $catDone = count(array_filter($byCategory[$catKey]??[], fn($m)=>$m['completed']));
        $catTot  = count($byCategory[$catKey]??[]);
      ?>
      <div class="cat-pill" style="color:<?= $cat['colour'] ?>" onclick="filterCat('<?= $catKey ?>',this)">
        <i class="bi <?= $cat['icon'] ?>"></i> <?= $cat['label'] ?> (<?= $catDone ?>/<?= $catTot ?>)
      </div>
      <?php endforeach; ?>
    </div>

    <div class="no-print d-flex align-items-center gap-2" style="font-size:11px">
      <label>Your name (used when marking complete):</label>
      <input type="text" id="g-completed-by" class="form-control form-control-sm" style="width:190px" placeholder="Manager or supervisor name">
    </div>
  </div>

  <?php foreach ($cats as $catKey => $cat):
    $catMethods = $byCategory[$catKey] ?? [];
    if (empty($catMethods)) continue;
    $catDone = count(array_filter($catMethods, fn($m)=>$m['completed']));
  ?>
  <div class="panel category-panel" data-cat="<?= $catKey ?>">
    <h5 style="color:<?= $cat['colour'] ?>">
      <i class="bi <?= $cat['icon'] ?>"></i> <?= $cat['label'] ?>
      <span class="bdone" style="float:right"><?= $catDone ?>/<?= count($catMethods) ?></span>
    </h5>

    <?php foreach ($catMethods as $m):
      $overdue   = ($m['review_date'] && $m['review_date'] < $today && $m['completed']);
      $cardClass = $m['completed'] ? 'done' : '';
      if ($overdue) $cardClass = 'overdue';
    ?>
    <div class="method-card <?= $cardClass ?>" id="mc-<?= $m['method_key'] ?>">
      <div class="method-row" onclick="toggleDetail('<?= $m['method_key'] ?>')">
        <input type="checkbox" class="method-chk" <?= $m['completed']?'checked':'' ?>
               onclick="event.stopPropagation();toggleComplete('<?= $m['method_key'] ?>')">
        <div class="method-name"><?= htmlspecialchars($m['method_name']) ?></div>
        <div class="method-meta" id="meta-<?= $m['method_key'] ?>">
          <?php if($m['completed_date']): ?><span>&#10003; <?= date('d/m/Y',strtotime($m['completed_date'])) ?></span><?php endif; ?>
          <?php if($m['completed_by']): ?><span><?= htmlspecialchars($m['completed_by']) ?></span><?php endif; ?>
          <?php if($overdue): ?>
            <span class="bover">Review overdue</span>
          <?php elseif($m['review_date']): ?>
            <span>Review: <?= date('d/m/Y',strtotime($m['review_date'])) ?></span>
          <?php endif; ?>
          <span class="<?= $m['completed']?'bdone':'bpend' ?>"><?= $m['completed']?'Done':'Pending' ?></span>
          <i class="bi bi-chevron-down" id="chev-<?= $m['method_key'] ?>" style="font-size:10px"></i>
        </div>
      </div>
      <div class="method-detail" id="detail-<?= $m['method_key'] ?>">
        <div class="d-flex gap-3 flex-wrap">
          <div class="detail-field">
            <label>Completed by</label>
            <input type="text" id="cb-<?= $m['method_key'] ?>" value="<?= htmlspecialchars($m['completed_by']) ?>" placeholder="Name">
          </div>
          <div class="detail-field">
            <label>Review date</label>
            <input type="date" id="rd-<?= $m['method_key'] ?>" value="<?= $m['review_date']??'' ?>"
                   onchange="saveReview('<?= $m['method_key'] ?>',this.value)">
          </div>
        </div>
        <div class="detail-field">
          <label>Notes</label>
          <textarea id="notes-<?= $m['method_key'] ?>" placeholder="Any notes about completing or reviewing this safe method..."
                    onchange="saveNotes('<?= $m['method_key'] ?>',this.value)"><?= htmlspecialchars($m['notes']??'') ?></textarea>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<div class="no-print" style="position:fixed;bottom:20px;right:120px;z-index:1000">
  <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleDetail(k){
  const d=document.getElementById('detail-'+k),c=document.getElementById('chev-'+k);
  const open=d.style.display==='block';
  d.style.display=open?'none':'block';
  c.className='bi '+(open?'bi-chevron-down':'bi-chevron-up');
}
function toggleComplete(k){
  const name=document.getElementById('cb-'+k)?.value.trim()||document.getElementById('g-completed-by').value.trim();
  fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'toggle',method_key:k,completed_by:name})})
    .then(r=>r.json()).then(resp=>{
      const card=document.getElementById('mc-'+k),cb=card.querySelector('.method-chk');
      const meta=document.getElementById('meta-'+k);
      const today=new Date().toLocaleDateString('en-GB');
      if(resp.status==='completed'){
        cb.checked=true;card.className='method-card done';
        meta.innerHTML=`<span>&#10003; ${today}</span><span>${name}</span><span class="bdone">Done</span><i class="bi bi-chevron-down" style="font-size:10px"></i>`;
      } else {
        cb.checked=false;card.className='method-card';
        meta.innerHTML=`<span class="bpend">Pending</span><i class="bi bi-chevron-down" style="font-size:10px"></i>`;
      }
      showStatus();updateProgress();
    });
}
function saveReview(k,v){fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'set_review',method_key:k,review_date:v})}).then(()=>showStatus());}
function saveNotes(k,v){fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'save_notes',method_key:k,notes:v})}).then(()=>showStatus());}
function filterCat(cat,btn){
  document.querySelectorAll('.cat-pill').forEach(p=>p.classList.remove('active'));btn.classList.add('active');
  document.querySelectorAll('.category-panel').forEach(p=>{p.style.display=(cat==='all'||p.dataset.cat===cat)?'block':'none';});
}
function updateProgress(){
  const total=document.querySelectorAll('.method-card').length,done=document.querySelectorAll('.method-card.done').length,pct=total>0?Math.round(done/total*100):0;
  const fill=document.querySelector('.op-fill'),num=document.querySelector('.op-num'),pctEl=document.querySelector('.op-bar+div');
  if(fill)fill.style.width=pct+'%';if(num)num.textContent=done+'/'+total;if(pctEl)pctEl.textContent=pct+'% complete';
}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
