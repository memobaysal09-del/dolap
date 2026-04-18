<?php
// =====================================================
// Food Standards Agency - Safe Methods Weekly Log
// SFBB Digital Management System
// =====================================================

require_once 'db.php';
require 'auto_fill_safe_food.php';
autoFillSafeMethods($pdo, 52);

// ── AJAX SAVE ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $week_start  = $_POST['week_start'];
    $day_name    = $_POST['day_name'];
    $field       = $_POST['field'];
    $value       = $_POST['value'];

    $allowed = ['problems','opening_check','closing_check','staff_name','signed','safe_confirmed'];
    if (!in_array($field, $allowed)) {
        echo json_encode(['status' => 'error', 'msg' => 'Invalid field']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM safe_methods_log WHERE week_start = ? AND day_name = ?");
    $stmt->execute([$week_start, $day_name]);
    $exists = $stmt->fetch();

    if ($exists) {
        $sql  = "UPDATE safe_methods_log SET $field = ? WHERE week_start = ? AND day_name = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$value, $week_start, $day_name]);
    } else {
        $sql  = "INSERT INTO safe_methods_log (week_start, day_name, $field) VALUES (?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$week_start, $day_name, $value]);
    }
    echo json_encode(['status' => 'success']);
    exit;
}

// ── DATE HELPERS ───────────────────────────────────────
function getMonday($dateStr) {
    $d = new DateTime($dateStr);
    $dow = (int)$d->format('N');
    $d->modify('-' . ($dow - 1) . ' days');
    return $d->format('Y-m-d');
}

function getMondaysInMonth($month, $year) {
    $mondays = [];
    $days = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    for ($d = 1; $d <= $days; $d++) {
        $date = new DateTime("$year-$month-$d");
        if ($date->format('N') == 1) {
            $mondays[] = $date->format('Y-m-d');
        }
    }
    return $mondays;
}

// Belirli bir ayın ilk Pazartesi'sini hesapla
function getFirstMondayOfMonth($month, $year) {
    $date = new DateTime("$year-$month-01");
    $dayOfWeek = (int)$date->format('N');
    
    if ($dayOfWeek === 1) {
        return $date->format('Y-m-d');
    } else {
        $date->modify('next monday');
        return $date->format('Y-m-d');
    }
}

$currentYear  = (int)date('Y');
$currentMonth = (int)date('n');
$today        = date('Y-m-d');
$currentMonday = getMonday($today);

$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : $currentMonth;
$selectedYear  = isset($_GET['year'])  ? (int)$_GET['year']  : $currentYear;
$selectedWeek  = isset($_GET['week'])  ? $_GET['week']  : $currentMonday;

$days = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday','extra'];
$dayLabels = [
    'monday'    => 'Monday',
    'tuesday'   => 'Tuesday',
    'wednesday' => 'Wednesday',
    'thursday'  => 'Thursday',
    'friday'    => 'Friday',
    'saturday'  => 'Saturday',
    'sunday'    => 'Sunday',
    'extra'     => 'EXTRA CHECKS',
];

$stmt = $pdo->prepare("SELECT * FROM safe_methods_log WHERE week_start = ?");
$stmt->execute([$selectedWeek]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$weekData = [];
foreach ($rows as $row) {
    $weekData[$row['day_name']] = $row;
}

$mondays = getMondaysInMonth($selectedMonth, $selectedYear);

$englishMonths = [
    1=>'January',2=>'February',3=>'March',4=>'April',
    5=>'May',6=>'June',7=>'July',8=>'August',
    9=>'September',10=>'October',11=>'November',12=>'December'
];

$weekStartDt = new DateTime($selectedWeek);
$weekEndDt   = clone $weekStartDt;
$weekEndDt->modify('+6 days');
$weekLabel = $weekStartDt->format('d M') . ' – ' . $weekEndDt->format('d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Safe Methods Weekly Log</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
body { background:#f4f6f5; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; font-size:12px; }
.main-container { display:flex; max-width:1200px; margin:10px auto; gap:10px; }
.side-panel { width:85px; flex-shrink:0; }
.content-area { flex:1; min-width:0; }

/* index.php'deki month-calendar stili ile uyumlu */
.month-calendar {
    background-color: white;
    border-radius: 8px;
    padding: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    height: fit-content;
    margin-bottom: 10px;
}
.month-calendar h5 {
    text-align: center;
    margin-bottom: 10px;
    color: #0d6efd;
    font-size: 14px;
}
.month-list { list-style: none; padding: 0; margin: 0; }
.month-list li {
    padding: 5px 8px; 
    margin-bottom: 3px; 
    border-radius: 4px;
    cursor: pointer; 
    transition: all 0.2s; 
    font-size: 12px;
}
.month-list li:hover { background-color: #f1f5fd; }
.month-list li.active { background-color: #0d6efd; color: white; font-weight: bold; }

.header {
    background:#198754; color:#fff; padding:10px;
    border-radius:8px; margin-bottom:10px;
    box-shadow:0 4px 6px rgba(0,0,0,.1);
}
.header h1 { font-size:18px; margin-bottom:3px; }
.header p  { font-size:12px; margin:0; }
.week-card { background:#fff; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,.1); overflow:hidden; }
.day-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; padding:12px; }
.day-box {
    border:1px solid #dee2e6; border-radius:6px; overflow:hidden;
    font-size:11px;
}
.day-box .day-header {
    background:#f1f5fd; padding:4px 8px;
    font-weight:700; font-size:11px; border-bottom:1px solid #dee2e6;
}
.day-box.extra .day-header { background:#fff3cd; font-size:13px; font-weight:800; }
.day-box .day-body { padding:6px 8px; }
.day-box textarea {
    width:100%; border:1px solid #ced4da; border-radius:4px;
    font-size:10px; padding:3px 5px; resize:vertical; min-height:60px;
    font-family:inherit;
}
.day-box textarea:focus { outline:none; border-color:#198754; box-shadow:0 0 0 2px rgba(25,135,84,.15); }
.checks-row { display:flex; align-items:center; gap:6px; margin:5px 0; }
.check-btn {
    display:inline-flex; align-items:center; gap:3px;
    border:1px solid #ced4da; border-radius:4px; padding:2px 7px;
    cursor:pointer; font-size:10px; user-select:none; transition:all .2s;
    background:#fff;
}
.check-btn.checked { background:#d1e7dd; border-color:#198754; color:#0a3622; font-weight:600; }
.check-btn .bi { font-size:0.85rem; }
.check-btn.checked .bi { color:#198754; }
.sig-row { display:flex; gap:6px; margin-top:5px; }
.sig-row input {
    flex:1; border:0; border-bottom:1px solid #aaa;
    font-size:10px; padding:2px 3px; background:transparent;
    font-family:inherit;
}
.sig-row input:focus { outline:none; border-bottom-color:#198754; }
.sig-row label { font-size:9px; color:#888; white-space:nowrap; align-self:flex-end; }
.day-footer {
    font-size:8px; color:#666; font-style:italic;
    padding:3px 8px 5px; border-top:1px dashed #dee2e6; margin-top:4px;
    cursor:pointer; user-select:none;
}
.day-footer.confirmed { color:#198754; font-weight:600; }
.day-footer input[type=checkbox] { margin-right:4px; }
.week-commencing {
    background:#f8f9fa; padding:6px 12px;
    border-bottom:1px solid #dee2e6; font-size:11px;
    display:flex; align-items:center; gap:8px;
}
.week-commencing strong { font-size:12px; }
.status-msg {
    position:fixed; bottom:70px; right:20px; z-index:1000;
    display:none; font-size:12px; padding:5px 12px;
}
.action-buttons {
    position:fixed; bottom:20px; right:130px; z-index:1000;
    display:flex; gap:8px;
}
.action-buttons .btn { box-shadow:0 4px 8px rgba(0,0,0,.2); }
.save-btn { position:fixed; bottom:20px; right:20px; z-index:1000; box-shadow:0 4px 8px rgba(0,0,0,.2); }
.top-tabs { display:flex; align-items:center; gap:8px; margin-bottom:10px; flex-wrap:wrap; }
.top-tabs .btn { font-size:11px; }

/* Mobil uyumluluk */
@media (max-width: 768px) {
    .main-container { flex-direction: column; margin: 0; gap: 0; }
    .side-panel { width: 100%; }
    .month-calendar { 
        width: 100%; 
        border-radius: 0; 
        box-shadow: none; 
        padding: 6px 8px;
        border-bottom: 1px solid #dee2e6;
        margin-bottom: 0;
    }
    .month-calendar h5 { 
        display: inline; 
        font-size: 13px; 
        margin-right: 6px; 
    }
    .month-list {
        display: flex; 
        flex-wrap: nowrap;
        overflow-x: auto; 
        -webkit-overflow-scrolling: touch;
        gap: 4px; 
        padding-bottom: 2px;
    }
    .month-list li {
        flex-shrink: 0; 
        margin-bottom: 0;
        padding: 4px 10px; 
        font-size: 12px; 
        white-space: nowrap;
    }
    .header { border-radius: 0; margin-bottom: 0; }
    .header h1 { font-size: 16px; }
    .day-grid { grid-template-columns: 1fr; }
}

@media print {
    body { font-size:8px; background:#fff; }
    .side-panel, .top-tabs, .action-buttons, .save-btn, .status-msg, .no-print { display:none !important; }
    .main-container { display:block; margin:0; max-width:100%; }
    .week-card { box-shadow:none; }
    .day-grid { gap:5px; padding:5px; }
    .day-box textarea { min-height:40px; font-size:8px; border:0.5px solid #aaa; }
    .checks-row { margin:2px 0; }
    .check-btn { font-size:8px; padding:1px 5px; }
    .sig-row input { font-size:8px; }
    .day-footer { font-size:7px; }
    .header { background:#198754 !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    .day-box .day-header { background:#f1f5fd !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
}
</style>
</head>
<body>
<?php renderNav(__FILE__); ?>

<div class="main-container">
    <div class="side-panel no-print">
        <div class="month-calendar">
            <h5><?= $selectedYear ?></h5>
            <ul class="month-list">
                <?php foreach ($englishMonths as $num => $name): 
                    $firstMonday = getFirstMondayOfMonth($num, $selectedYear);
                ?>
                    <li class="<?= $num == $selectedMonth ? 'active' : '' ?>"
                        onclick="window.location.href='?month=<?= $num ?>&year=<?= $selectedYear ?>&week=<?= $firstMonday ?>'">
                        <?= $name ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
<center><button class="btn btn-primary btn-sm" onclick="window.location.href='?month=<?= $currentMonth ?>&year=<?= $currentYear ?>&week=<?= $currentMonday ?>'">
    Today
</button></center>
        <div class="month-calendar">
		<!-- Mevcut Today butonunu şununla değiştir: -->
          <button class="btn btn-primary btn-sm" onclick="window.location.href='?month=<?= $currentMonth ?>&year=<?= $currentYear ?>&week=<?= $currentMonday ?>'">
    Weeks 
</button>
            <ul class="month-list">
                <?php foreach ($mondays as $mon): 
                    $dt  = new DateTime($mon);
                    $dt2 = clone $dt; 
                    $dt2->modify('+6 days');
                    // index.php'deki gibi tek satır, temiz format: "01-07 Apr"
                    $lbl = $dt->format('d') . '-' . $dt2->format('d M');
                ?>
                    <li class="<?= $mon == $selectedWeek ? 'active' : '' ?>"
                        onclick="window.location.href='?month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>&week=<?= $mon ?>'">
                        <?= $lbl ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div class="content-area">
        <div class="header text-center">
            <h1><i class="bi bi-shield-check"></i> Safe Methods Weekly Log</h1>
            <p>Food Standards Agency — Safe & Supervising Record</p>
        </div>

        <div class="top-tabs no-print">
            <a href="index.php?month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-thermometer-half"></i> Temperature Log
            </a>
            <span class="btn btn-success btn-sm disabled">
                <i class="bi bi-shield-check"></i> Safe Methods
            </span>

            <div class="ms-auto d-flex align-items-center gap-2">
                <select class="form-select form-select-sm" style="width:110px" onchange="gotoMonthWithWeek(this.value, <?= $selectedYear ?>)">
                    <?php foreach ($englishMonths as $n => $name): ?>
                        <option value="<?= $n ?>" <?= $n==$selectedMonth?'selected':'' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="form-select form-select-sm" style="width:80px" onchange="gotoMonth(<?= $selectedMonth ?>, this.value)">
                    <?php for ($y = date('Y')-3; $y <= date('Y')+1; $y++): ?>
                        <option value="<?= $y ?>" <?= $y==$selectedYear?'selected':'' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
                <button class="btn btn-outline-secondary btn-sm" onclick="gotoMonth(<?= $currentMonth ?>,<?= $currentYear ?>)">Today</button>
            </div>
        </div>

        <div class="week-card">
            <div class="week-commencing">
                <span>Week commencing:</span>
                <strong><?= $weekLabel ?></strong>
            </div>

            <div class="day-grid">
                <?php
                $allLeft  = ['monday','tuesday','wednesday','thursday'];
                $allRight = ['friday','saturday','sunday','extra'];

                function renderDayBox($dayKey, $dayLabels, $weekData, $selectedWeek) {
                    $d = $dayLabels[$dayKey];
                    $row = $weekData[$dayKey] ?? [];
                    $isExtra = ($dayKey === 'extra');
                    $problems      = htmlspecialchars($row['problems']      ?? '');
                    $staffName     = htmlspecialchars($row['staff_name']    ?? '');
                    $signed        = htmlspecialchars($row['signed']        ?? '');
                    $openCheck     = !empty($row['opening_check']);
                    $closeCheck    = !empty($row['closing_check']);
                    $safeConfirmed = !empty($row['safe_confirmed']);
                    $oc = $openCheck  ? 'checked' : '';
                    $cc = $closeCheck ? 'checked' : '';
                    $sc = $safeConfirmed ? 'confirmed' : '';
                ?>
                <div class="day-box <?= $isExtra ? 'extra' : '' ?>" id="box-<?= $dayKey ?>">
                    <div class="day-header"><?= $d ?></div>
                    <div class="day-body">
                        <div style="font-size:9px;color:#888;margin-bottom:2px;">Any problems or changes – what did you do?</div>
                        <textarea
                            data-week="<?= $selectedWeek ?>"
                            data-day="<?= $dayKey ?>"
                            data-field="problems"
                            onchange="saveField(this)"><?= $problems ?></textarea>

                        <?php if (!$isExtra): ?>
                        <div class="checks-row">
                            <div class="check-btn <?= $oc ?>"
                                 data-week="<?= $selectedWeek ?>" data-day="<?= $dayKey ?>" data-field="opening_check"
                                 onclick="toggleCheck(this)">
                                <i class="bi bi-check-circle<?= $openCheck ? '-fill' : '' ?>"></i> Opening checks
                            </div>
                            <div class="check-btn <?= $cc ?>"
                                 data-week="<?= $selectedWeek ?>" data-day="<?= $dayKey ?>" data-field="closing_check"
                                 onclick="toggleCheck(this)">
                                <i class="bi bi-check-circle<?= $closeCheck ? '-fill' : '' ?>"></i> Closing checks
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="sig-row">
                            <label>Name</label>
                            <input type="text" placeholder="Name"
                                   data-week="<?= $selectedWeek ?>" data-day="<?= $dayKey ?>" data-field="staff_name"
                                   value="<?= $staffName ?>"
                                   onchange="saveField(this)">
                            <label>Signed</label>
                            <input type="text" placeholder="Signature"
                                   data-week="<?= $selectedWeek ?>" data-day="<?= $dayKey ?>" data-field="signed"
                                   value="<?= $signed ?>"
                                   onchange="saveField(this)">
                        </div>
                    </div>
                    <?php if (!$isExtra): ?>
                    <div class="day-footer <?= $sc ?>"
                         data-week="<?= $selectedWeek ?>" data-day="<?= $dayKey ?>" data-field="safe_confirmed"
                         onclick="toggleSafe(this)">
                        <input type="checkbox" <?= $safeConfirmed ? 'checked' : '' ?> onclick="event.stopPropagation()">
                        Our safe methods were followed and effectively supervised today.
                    </div>
                    <?php endif; ?>
                </div>
                <?php } ?>

                <div>
                    <?php foreach ($allLeft as $dk): renderDayBox($dk, $dayLabels, $weekData, $selectedWeek); ?>
                    <?php endforeach; ?>
                </div>

                <div>
                    <?php foreach ($allRight as $dk): renderDayBox($dk, $dayLabels, $weekData, $selectedWeek); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div style="text-align:center;font-size:9px;color:#aaa;margin-top:8px;">
            Food Standards Agency | food.gov.uk/sfbb
        </div>
    </div>
</div>

<div class="status-msg alert alert-success" id="statusMsg">Saved ✓</div>

<div class="action-buttons no-print">
    <button class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()">
        <i class="bi bi-printer"></i> Print
    </button>
    <button type="button" class="btn btn-danger btn-sm rounded-pill" onclick="window.location.href='pdf_safe.php'">
        <i class="bi bi-file-earmark-pdf"></i> PDF
    </button>
</div>
<button class="btn btn-success btn-sm save-btn rounded-pill no-print" onclick="showStatus()">
    <i class="bi bi-save"></i> Save All
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// <script> taginin içine ekle
function gotoToday() {
    window.location.href = '?month=<?= $currentMonth ?>&year=<?= $currentYear ?>&week=<?= $currentMonday ?>';
}
function saveField(el) {
    const { week, day, field } = el.dataset;
    const value = el.value;
    sendAjax(week, day, field, value);
}

function toggleCheck(el) {
    const isChecked = el.classList.contains('checked');
    el.classList.toggle('checked', !isChecked);
    el.classList.toggle('unchecked', isChecked);
    const icon = el.querySelector('.bi');
    if (!isChecked) {
        icon.className = 'bi bi-check-circle-fill';
    } else {
        icon.className = 'bi bi-check-circle';
    }
    sendAjax(el.dataset.week, el.dataset.day, el.dataset.field, isChecked ? 0 : 1);
}

function toggleSafe(el) {
    const cb = el.querySelector('input[type=checkbox]');
    cb.checked = !cb.checked;
    el.classList.toggle('confirmed', cb.checked);
    sendAjax(el.dataset.week, el.dataset.day, el.dataset.field, cb.checked ? 1 : 0);
}

function sendAjax(week, day, field, value) {
    fetch(window.location.href, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ ajax:1, week_start:week, day_name:day, field, value })
    })
    .then(r => r.json())
    .then(() => showStatus())
    .catch(e => console.error(e));
}

function showStatus() {
    const m = document.getElementById('statusMsg');
    m.style.display = 'block';
    clearTimeout(window._stTimer);
    window._stTimer = setTimeout(() => m.style.display = 'none', 2000);
}

function gotoMonth(month, year) {
    window.location.href = '?month=' + month + '&year=' + year;
}

function gotoMonthWithWeek(month, year) {
    var date = new Date(year, month - 1, 1);
    var day = date.getDay();
    
    if (day === 0) {
        date.setDate(date.getDate() + 1);
    } else if (day !== 1) {
        var daysUntilMonday = 8 - day;
        date.setDate(date.getDate() + daysUntilMonday);
    }
    
    var y = date.getFullYear();
    var m = String(date.getMonth() + 1).padStart(2, '0');
    var d = String(date.getDate()).padStart(2, '0');
    var weekStr = y + '-' + m + '-' + d;
    
    window.location.href = '?month=' + month + '&year=' + year + '&week=' + weekStr;
}
</script>
<?php renderNavClose(); ?>
</body>
</html>