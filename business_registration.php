<?php
// =====================================================
// business_registration.php — Business Registration & EHO Record
// SFBB Digital Management System
// =====================================================
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $fields = ['business_name','owner_name','address','telephone','email','business_type',
               'registration_date','local_authority','eho_name','eho_telephone','eho_email',
               'last_inspection','hygiene_rating','rating_date','next_review','notes'];
    $vals = [];
    foreach ($fields as $f) $vals[$f] = $_POST[$f] ?? null;

    // upsert row id=1
    $set = implode(',', array_map(fn($f) => "$f=?", $fields));
    $pdo->prepare("UPDATE business_registration SET $set WHERE id=1")->execute(array_values($vals));
    echo json_encode(['status'=>'success']);
    exit;
}

$reg = $pdo->query("SELECT * FROM business_registration WHERE id=1")->fetch(PDO::FETCH_ASSOC);
$reg = $reg ?: [];
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Business Registration — SFBB</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body{background:#f4f6f5;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;font-size:12px;}
.main-container{margin:0;padding:10px 16px;}
.header{background:#198754;color:#fff;padding:10px;border-radius:8px;margin-bottom:10px;box-shadow:0 4px 6px rgba(0,0,0,.1);}
.header h1{font-size:18px;margin-bottom:3px;}.header p{font-size:12px;margin:0;}
.panel{background:#fff;border-radius:8px;padding:16px;box-shadow:0 2px 10px rgba(0,0,0,.1);margin-bottom:12px;}
.panel h5{font-size:14px;font-weight:600;color:#198754;margin-bottom:12px;border-bottom:1px solid #e9ecef;padding-bottom:6px;}
.rating-block{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:6px;font-size:20px;font-weight:700;border:2px solid transparent;cursor:pointer;transition:all .15s;}
.rating-block:hover{transform:scale(1.1);}
.rating-block.selected{border-color:#000;transform:scale(1.15);}
.rb0{background:#f8d7da;color:#58151c;}
.rb1{background:#f8d7da;color:#58151c;}
.rb2{background:#fff3cd;color:#664d03;}
.rb3{background:#fff3cd;color:#664d03;}
.rb4{background:#d1e7dd;color:#0a3622;}
.rb5{background:#d1e7dd;color:#0a3622;}
.info-box{background:#d1e7dd;border:1px solid #a3cfbb;border-radius:6px;padding:10px 14px;margin-bottom:12px;font-size:11px;}
.info-box a{color:#0a3622;}
.status-msg{position:fixed;bottom:70px;right:20px;z-index:1000;display:none;font-size:12px;padding:5px 10px;}
@media print{.no-print{display:none!important;}body{font-size:10px;}.panel{box-shadow:none;border:1px solid #ccc;}}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>
<div class="main-container">

  <div class="header text-center">
    <h1><i class="bi bi-building-check"></i> Business Registration &amp; EHO Record</h1>
    <p>Keep a record of your food business registration and inspection history</p>
  </div>

  <div class="info-box">
    <strong><i class="bi bi-info-circle"></i> Legal requirement:</strong>
    You must register your food business with the Environmental Health Team at your local council
    at least <strong>28 days before you start food operations</strong>. Registration is free. If you have
    bought an existing food business, you must re-register as the new owner.
    Register at: <a href="https://www.food.gov.uk/business-guidance/register-a-food-business" target="_blank">food.gov.uk/business-guidance/register-a-food-business</a>
  </div>

  <form id="reg-form">
  <div class="panel">
    <h5><i class="bi bi-shop"></i> Business details</h5>
    <div class="row g-2">
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Business name *</label>
        <input type="text" class="form-control form-control-sm" name="business_name" value="<?= htmlspecialchars($reg['business_name']??'') ?>">
      </div>
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Owner / proprietor name *</label>
        <input type="text" class="form-control form-control-sm" name="owner_name" value="<?= htmlspecialchars($reg['owner_name']??'') ?>">
      </div>
      <div class="col-sm-6">
        <label class="form-label" style="font-size:11px">Trading address</label>
        <textarea class="form-control form-control-sm" name="address" rows="2"><?= htmlspecialchars($reg['address']??'') ?></textarea>
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Telephone</label>
        <input type="text" class="form-control form-control-sm" name="telephone" value="<?= htmlspecialchars($reg['telephone']??'') ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Email</label>
        <input type="email" class="form-control form-control-sm" name="email" value="<?= htmlspecialchars($reg['email']??'') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Type of food business</label>
        <input type="text" class="form-control form-control-sm" name="business_type" placeholder="e.g. Restaurant, café, takeaway" value="<?= htmlspecialchars($reg['business_type']??'') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Date of registration with local authority</label>
        <input type="date" class="form-control form-control-sm" name="registration_date" value="<?= $reg['registration_date']??'' ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">Local authority / council</label>
        <input type="text" class="form-control form-control-sm" name="local_authority" value="<?= htmlspecialchars($reg['local_authority']??'') ?>">
      </div>
    </div>
  </div>

  <div class="panel">
    <h5><i class="bi bi-person-badge"></i> Environmental Health Officer (EHO) contact</h5>
    <div class="row g-2">
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">EHO / food safety officer name</label>
        <input type="text" class="form-control form-control-sm" name="eho_name" value="<?= htmlspecialchars($reg['eho_name']??'') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">EHO telephone</label>
        <input type="text" class="form-control form-control-sm" name="eho_telephone" value="<?= htmlspecialchars($reg['eho_telephone']??'') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label" style="font-size:11px">EHO email</label>
        <input type="email" class="form-control form-control-sm" name="eho_email" value="<?= htmlspecialchars($reg['eho_email']??'') ?>">
      </div>
    </div>
  </div>

  <div class="panel">
    <h5><i class="bi bi-star"></i> Food Hygiene Rating</h5>
    <p style="font-size:11px;color:#6c757d;margin-bottom:10px">
      Your rating is awarded following an inspection and is based on: hygienic food handling, cleanliness and condition of premises, and food safety management.
      In Wales and Northern Ireland you <strong>must display</strong> your sticker at each entrance. In England it is encouraged. Check your rating at:
      <a href="https://ratings.food.gov.uk" target="_blank">ratings.food.gov.uk</a>
    </p>
    <div class="row g-2">
      <div class="col-12">
        <label class="form-label" style="font-size:11px">Current Food Hygiene Rating</label><br>
        <?php for ($i=0;$i<=5;$i++): ?>
        <span class="rating-block rb<?= $i ?> <?= ($reg['hygiene_rating']??null)==$i?'selected':'' ?>"
          onclick="setRating(<?= $i ?>)"><?= $i ?></span>
        <?php endfor; ?>
        <input type="hidden" name="hygiene_rating" id="hygiene_rating" value="<?= $reg['hygiene_rating']??'' ?>">
        <div style="font-size:10px;color:#6c757d;margin-top:4px">0 = Urgent improvement required &nbsp;&nbsp; 5 = Very good</div>
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Date of last inspection</label>
        <input type="date" class="form-control form-control-sm" name="last_inspection" value="<?= $reg['last_inspection']??'' ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Date rating was awarded</label>
        <input type="date" class="form-control form-control-sm" name="rating_date" value="<?= $reg['rating_date']??'' ?>">
      </div>
      <div class="col-sm-3">
        <label class="form-label" style="font-size:11px">Next review / target date</label>
        <input type="date" class="form-control form-control-sm" name="next_review" value="<?= $reg['next_review']??'' ?>">
      </div>
    </div>
  </div>

  <div class="panel">
    <h5><i class="bi bi-journal-text"></i> Notes</h5>
    <textarea class="form-control form-control-sm" name="notes" rows="3"
      placeholder="Any additional notes — e.g. appeal in progress, improvement notice received, re-inspection requested..."><?= htmlspecialchars($reg['notes']??'') ?></textarea>
  </div>

  <div class="no-print mb-3 d-flex gap-2">
    <button type="button" class="btn btn-success btn-sm" onclick="saveForm()"><i class="bi bi-save"></i> Save</button>
    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
  </div>
  </form>

</div>
<div class="status-msg alert alert-success" id="statusMsg">Saved &#10003;</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setRating(n){
  document.getElementById('hygiene_rating').value=n;
  document.querySelectorAll('.rating-block').forEach((el,i)=>el.classList.toggle('selected',i===n));
}
function saveForm(){
  const fd=new FormData(document.getElementById('reg-form'));
  fd.append('ajax',1);
  fetch(window.location.href,{method:'POST',body:new URLSearchParams(fd)}).then(r=>r.json()).then(()=>{
    const m=document.getElementById('statusMsg');m.style.display='block';
    setTimeout(()=>m.style.display='none',2000);
  });
}
</script>
<?php renderNavClose(); ?>
</body>
</html>
