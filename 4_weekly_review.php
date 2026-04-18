<?php
// =====================================================
// 4_weekly_review.php — Four-Weekly Review
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_review') {
        $boolFields = ['problems_found','safe_methods_reviewed','allergens_updated',
                       'equipment_changes','new_suppliers','cleaning_updated',
                       'new_staff_trained','refresher_needed','extra_checks_ok',
                       'complaints_reviewed','probes_calibrated','prove_it_recorded'];
        $cols = ['review_date','reviewed_by','week_commencing','problems_detail',
                 'actions_taken','additional_notes','signed'];
        $vals = [
            $_POST['review_date']      ?? date('Y-m-d'),
            $_POST['reviewed_by']      ?? '',
            $_POST['week_commencing']  ?? null,
            $_POST['problems_detail']  ?? '',
            $_POST['actions_taken']    ?? '',
            $_POST['additional_notes'] ?? '',
            $_POST['signed']           ?? '',
        ];
        foreach ($boolFields as $f) {
            $cols[] = $f;
            $vals[] = isset($_POST[$f]) ? 1 : 0;
        }
        $ph   = implode(',', array_fill(0, count($cols), '?'));
        $stmt = $pdo->prepare("INSERT INTO four_weekly_reviews (" . implode(',', $cols) . ") VALUES ($ph)");
        $stmt->execute($vals);
        echo json_encode(['status'=>'success','id'=>$pdo->lastInsertId()]);

    } elseif ($action === 'delete_review') {
        $pdo->prepare("DELETE FROM four_weekly_reviews WHERE id=?")->execute([(int)$_POST['id']]);
        echo json_encode(['status'=>'success']);
    }
    exit;
}

$reviews = $pdo->query("SELECT * FROM four_weekly_reviews ORDER BY review_date DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);

$checklistItems = [
    'safe_methods_reviewed' => 'Have you reviewed your safe methods?',
    'allergens_updated'     => 'Has allergen information been updated to reflect any menu or ingredient changes?',
    'equipment_changes'     => 'Have you changed any equipment or processes which affect your safe methods?',
    'new_suppliers'         => 'Have any new suppliers been recorded with contact information?',
    'cleaning_updated'      => 'Does the cleaning schedule require updating?',
    'new_staff_trained'     => 'Have new staff (if applicable) been trained in all safe methods?',
    'refresher_needed'      => 'Do any existing staff require safe method refresher training?',
    'extra_checks_ok'       => 'Have extra checks been completed and recorded each week?',
    'complaints_reviewed'   => 'If any food complaints have been received, have they been investigated and safe methods reviewed?',
    'probes_calibrated'     => 'Have temperature probes been calibrated in the last four weeks and results recorded?',
    'prove_it_recorded'     => 'Are "Prove It" temperature checks being completed regularly and recorded?',
];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>4-Weekly Review — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#198754;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:14px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#198754;margin-bottom:10px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.checklist-item{display:flex;align-items:center;gap:12px;padding:9px 12px;border:1px solid #dee2e6;border-radius:6px;margin-bottom:5px;font-size:12px;cursor:pointer;transition:all .15s;}
.checklist-item:hover{background:#f8f9fa;}
.checklist-item input[type=radio]{accent-color:#198754;cursor:pointer;width:14px;height:14px;}
.ci-label{flex:1;}
.ci-yes,.ci-no{display:flex;align-items:center;gap:4px;min-width:55px;font-size:11px;}
.checklist-item.yes-selected{background:#d1e7dd;border-color:#198754;}
.checklist-item.no-selected{background:#fff3cd;border-color:#ffc107;}
.review-card{border:1px solid #dee2e6;border-radius:8px;margin-bottom:12px;overflow:hidden;}
.rc-hdr{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:#f1f5fd;cursor:pointer;border-bottom:1px solid #dee2e6;}
.rc-hdr:hover{background:#e8f0fe;}
.rc-body{padding:12px 14px;display:none;}
.badge-yes{background:#d1e7dd;color:#0a3622;padding:1px 7px;border-radius:99px;font-size:9px;}
.badge-no{background:#fff3cd;color:#664d03;padding:1px 7px;border-radius:99px;font-size:9px;}
.badge-prob{background:#f8d7da;color:#58151c;padding:2px 8px;border-radius:99px;font-size:11px;}
.badge-ok{background:#d1e7dd;color:#0a3622;padding:2px 8px;border-radius:99px;font-size:11px;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}.rc-body{display:block!important;}body{font-size:9px;}.header{background:#198754!important;-webkit-print-color-adjust:exact;print-color-adjust:exact;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-clipboard2-check"></i> 4-Weekly Review</h1>
    <p>Look back over the past four weeks' diary entries and identify any persistent problems — SFBB requirement</p>
  </div>

  <!-- NEW REVIEW FORM -->
  <div class="panel no-print">
    <h5><i class="bi bi-plus-circle"></i> Complete a 4-weekly review</h5>

    <div class="row g-2 mb-3">
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Date of review</label>
        <input type="date" class="form-control form-control-sm" id="r-date" value="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Reviewed by</label>
        <input type="text" class="form-control form-control-sm" id="r-by" placeholder="Manager name">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Week commencing (start of review period)</label>
        <input type="date" class="form-control form-control-sm" id="r-week">
      </div>
    </div>

    <div class="alert alert-info" style="font-size:11px;padding:8px 12px">
      Take some time to walk around the kitchen and observe whether safe methods are being followed.
      Also look back over the past four weeks' diary entries.
      If you had a serious problem, or the same thing went wrong three times or more, record it below.
      <strong>This review must be completed even if no problems were found.</strong>
    </div>

    <div class="mb-3">
      <label class="form-label" style="font-size:12px;font-weight:600">
        Did you observe any problems, or did the same issue appear in the diary three or more times?
      </label>
      <div class="d-flex gap-3 mb-2">
        <div class="form-check">
          <input class="form-check-input" type="radio" name="problems_found" id="prob-yes" value="1" onchange="toggleProblems(true)">
          <label class="form-check-label" for="prob-yes">Yes</label>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="problems_found" id="prob-no" value="0" checked onchange="toggleProblems(false)">
          <label class="form-check-label" for="prob-no">No</label>
        </div>
      </div>
      <div id="problems-fields" style="display:none">
        <div class="row g-2">
          <div class="col-sm-6">
            <label class="form-label" style="font-size:11px">Details of problems</label>
            <textarea class="form-control form-control-sm" id="r-prob-detail" rows="3" placeholder="Describe what problems were observed or what recurred in the diary..."></textarea>
          </div>
          <div class="col-sm-6">
            <label class="form-label" style="font-size:11px">What did you do about it?</label>
            <textarea class="form-control form-control-sm" id="r-actions" rows="3" placeholder="Describe the actions taken to resolve the problems..."></textarea>
          </div>
        </div>
      </div>
    </div>

    <h6 style="font-size:12px;font-weight:600;margin-bottom:8px">Safe method checklist</h6>
    <div id="checklist-items">
      <?php foreach($checklistItems as $key=>$question): ?>
      <div class="checklist-item" id="ci-<?= $key ?>">
        <span class="ci-label"><?= $question ?></span>
        <div class="ci-yes">
          <input type="radio" name="<?= $key ?>" id="<?= $key ?>-yes" value="1" onchange="styleItem('<?= $key ?>','yes')">
          <label for="<?= $key ?>-yes">Yes</label>
        </div>
        <div class="ci-no">
          <input type="radio" name="<?= $key ?>" id="<?= $key ?>-no" value="0" onchange="styleItem('<?= $key ?>','no')">
          <label for="<?= $key ?>-no">No</label>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-2 mt-3">
      <div class="col-12">
        <label class="form-label" style="font-size:11px">Additional details and notes</label>
        <textarea class="form-control form-control-sm" id="r-notes" rows="3" placeholder="e.g. allergen matrix updated, staff retraining planned, cleaning schedule revised..."></textarea>
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Signature / name</label>
        <input type="text" class="form-control form-control-sm" id="r-signed" placeholder="Sign or print name">
      </div>
    </div>

    <div class="mt-3">
      <button class="btn btn-success btn-sm" onclick="saveReview()"><i class="bi bi-save"></i> Save review</button>
    </div>
  </div>

  <!-- REVIEW HISTORY -->
  <div class="panel">
    <h5><i class="bi bi-clock-history"></i> Previous reviews</h5>
    <?php if(empty($reviews)): ?>
      <p class="text-muted" style="font-size:12px;font-style:italic">No reviews recorded yet.</p>
    <?php else: ?>
      <?php foreach($reviews as $rv): ?>
      <div class="review-card">
        <div class="rc-hdr" onclick="toggleCard('rv-body-<?= $rv['id'] ?>')">
          <div>
            <strong><?= date('d M Y',strtotime($rv['review_date'])) ?></strong>
            <span style="color:#6c757d;font-size:11px;margin-left:8px">Reviewed by: <?= htmlspecialchars($rv['reviewed_by']) ?></span>
          </div>
          <div class="d-flex gap-2 align-items-center">
            <?php if($rv['problems_found']): ?>
              <span class="badge-prob"><i class="bi bi-exclamation-triangle"></i> Problems recorded</span>
            <?php else: ?>
              <span class="badge-ok"><i class="bi bi-check-circle"></i> No problems found</span>
            <?php endif; ?>
            <button class="btn btn-outline-danger btn-sm no-print" style="font-size:10px;padding:2px 8px"
              onclick="event.stopPropagation();deleteReview(<?= $rv['id'] ?>)"><i class="bi bi-trash"></i></button>
          </div>
        </div>
        <div class="rc-body" id="rv-body-<?= $rv['id'] ?>">
          <?php if($rv['problems_found'] && $rv['problems_detail']): ?>
          <div class="row g-2 mb-3">
            <div class="col-sm-6">
              <strong style="font-size:11px">Problems noted:</strong>
              <p style="font-size:11px;margin-top:3px"><?= nl2br(htmlspecialchars($rv['problems_detail'])) ?></p>
            </div>
            <div class="col-sm-6">
              <strong style="font-size:11px">Actions taken:</strong>
              <p style="font-size:11px;margin-top:3px"><?= nl2br(htmlspecialchars($rv['actions_taken'])) ?></p>
            </div>
          </div>
          <?php endif; ?>
          <div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:8px">
            <?php foreach($checklistItems as $key=>$question): ?>
              <span class="<?= $rv[$key]?'badge-yes':'badge-no' ?>">
                <?= $rv[$key]?'Yes':'No' ?> — <?= strtok($question,' ') ?> <?= strtok(' ') ?> <?= strtok(' ') ?>...
              </span>
            <?php endforeach; ?>
          </div>
          <?php if($rv['additional_notes']): ?>
          <div style="font-size:11px;color:#555;border-top:1px solid #f0f0f0;padding-top:6px">
            <?= nl2br(htmlspecialchars($rv['additional_notes'])) ?>
          </div>
          <?php endif; ?>
          <?php if($rv['signed']): ?>
          <div style="font-size:11px;color:#6c757d;margin-top:6px">Signed: <?= htmlspecialchars($rv['signed']) ?></div>
          <?php endif; ?>
        </div>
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
function toggleProblems(show){document.getElementById('problems-fields').style.display=show?'block':'none';}
function styleItem(key,choice){const el=document.getElementById('ci-'+key);el.className='checklist-item '+(choice==='yes'?'yes-selected':'no-selected');}
function toggleCard(id){const b=document.getElementById(id);b.style.display=b.style.display==='none'?'block':'none';}
function saveReview(){
  const boolFields=['safe_methods_reviewed','allergens_updated','equipment_changes','new_suppliers',
    'cleaning_updated','new_staff_trained','refresher_needed','extra_checks_ok',
    'complaints_reviewed','probes_calibrated','prove_it_recorded'];
  const data=new URLSearchParams({
    ajax:1,action:'save_review',
    review_date:document.getElementById('r-date').value,
    reviewed_by:document.getElementById('r-by').value,
    week_commencing:document.getElementById('r-week').value,
    problems_found:document.querySelector('input[name=problems_found]:checked')?.value||'0',
    problems_detail:document.getElementById('r-prob-detail')?.value||'',
    actions_taken:document.getElementById('r-actions')?.value||'',
    additional_notes:document.getElementById('r-notes').value,
    signed:document.getElementById('r-signed').value,
  });
  boolFields.forEach(f=>{
    const el=document.querySelector(`input[name="${f}"]:checked`);
    if(el?.value==='1')data.append(f,'1');
  });
  fetch(window.location.href,{method:'POST',body:data}).then(r=>r.json()).then(()=>{showStatus();setTimeout(()=>location.reload(),900);});
}
function deleteReview(id){if(!confirm('Delete this review record?'))return;fetch(window.location.href,{method:'POST',body:new URLSearchParams({ajax:1,action:'delete_review',id})}).then(()=>location.reload());}
function showStatus(){const m=document.getElementById('statusMsg');m.style.display='block';clearTimeout(window._st);window._st=setTimeout(()=>m.style.display='none',2000);}
</script>
<?php renderNavClose(); ?>
</body>
</html>
