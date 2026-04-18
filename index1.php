<?php
require_once 'db.php';
require 'auto_fill.php';
require 'auto_fill_safe_food.php';
autoFillSafeMethods($pdo, 52);

// Otomatik doldurma fonksiyonunu SESSİZCE çalıştır
autoFillLogs($pdo, 31);

// Handle AJAX updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $day = $_POST['day'];
    $month = $_POST['month'];
    $year = $_POST['year'];
    $field = $_POST['field'];
    $value = $_POST['value'];
    
    // Check if record exists
    $stmt = $pdo->prepare("SELECT id FROM temperature_logs WHERE day = ? AND month = ? AND year = ?");
    $stmt->execute([$day, $month, $year]);
    $exists = $stmt->fetch();
    
    if ($exists) {
        // Update existing record
        $sql = "UPDATE temperature_logs SET $field = ? WHERE day = ? AND month = ? AND year = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$value, $day, $month, $year]);
    } else {
        // Insert new record
        $sql = "INSERT INTO temperature_logs (day, month, year, $field) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$day, $month, $year, $value]);
    }
    
    echo json_encode(['status' => 'success']);
    exit;
}

// Get current date
$currentDay = date('j');
$currentMonth = date('n');
$currentYear = date('Y');

// Get selected month/year from GET or use current
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : $currentMonth;
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : $currentYear;

// Get data for the selected month
$stmt = $pdo->prepare("SELECT * FROM temperature_logs WHERE month = ? AND year = ? ORDER BY day");
$stmt->execute([$selectedMonth, $selectedYear]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create an array with all days data
$monthData = [];
foreach ($logs as $log) {
    $monthData[$log['day']] = $log;
}

// Get number of days in the selected month
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $selectedYear);

// English month names
$englishMonths = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];

// Turkish month names (görünen adlar için)
$turkishMonths = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Daily Fridge/Freezer Temperature Log</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* =============================================
           GENEL
        ============================================= */
        * { box-sizing: border-box; }

        body {
            background-color: #f4f6f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
        }

        /* sfbb-wrap zaten flex:1 ve min-width:0 —
           sadece taşmayı engelle */
        .sfbb-wrap { overflow-x: hidden !important; }

        /* =============================================
           DESKTOP LAYOUT
        ============================================= */
        .main-container {
            display: flex;
            max-width: 100%;
            margin: 10px 10px;
            gap: 10px;
            padding: 0;
        }
        .month-calendar {
            width: 150px;
            flex-shrink: 0;
            background-color: white;
            border-radius: 8px;
            padding: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
        }
        .month-calendar h5 {
            text-align: center;
            margin-bottom: 10px;
            color: #0d6efd;
            font-size: 14px;
        }
        .month-list { list-style: none; padding: 0; margin: 0; }
        .month-list li {
            padding: 5px 8px; margin-bottom: 3px; border-radius: 4px;
            cursor: pointer; transition: all 0.2s; font-size: 12px;
        }
        .month-list li:hover  { background-color: #f1f5fd; }
        .month-list li.active { background-color: #0d6efd; color: white; font-weight: bold; }

        .content-area { flex: 1; min-width: 0; }

        .header {
            background-color: #0d6efd; color: white;
            padding: 10px; border-radius: 8px; margin-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header h1 { font-size: 18px; margin-bottom: 5px; }
        .header p  { font-size: 12px; margin-bottom: 0; }

        .month-selector {
            background-color: white; padding: 10px; border-radius: 8px;
            margin-bottom: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .log-table {
            background-color: white; border-radius: 8px;
            overflow-x: auto; -webkit-overflow-scrolling: touch;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 10px;
        }
        .table {
            width: 100%; border-collapse: collapse;
            min-width: 560px;
        }
        .table th {
            background-color: #f1f5fd; font-weight: 600;
            text-align: center; vertical-align: middle;
            padding: 5px 3px; font-size: 11px;
        }
        .table td {
            vertical-align: middle; text-align: center;
            padding: 3px; font-size: 11px; white-space: nowrap;
        }
        .today { background-color: #fff8e1 !important; font-weight: bold; }
        .form-control-sm {
            padding: 1px 3px; font-size: 11px;
            text-align: center; height: 26px; width: 100%;
        }
        .check-cell  { width: 36px; text-align: center; }
        .check-icon  { font-size: 1rem; cursor: pointer; transition: all 0.2s; }
        .check-icon.checked   { color: #198754; }
        .check-icon.unchecked { color: #adb5bd; }
        .check-icon:hover     { transform: scale(1.1); }

        .save-btn {
            position: fixed; bottom: 20px; right: 20px;
            z-index: 1000; box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .status-message {
            position: fixed; bottom: 70px; right: 20px;
            z-index: 1000; display: none; font-size: 12px; padding: 5px 10px;
        }
        .action-buttons {
            position: fixed; bottom: 20px; right: 120px;
            z-index: 1000; display: flex; gap: 10px;
        }
        .action-buttons .btn { box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .supervisor-section  { padding: 5px; margin-top: 5px; }
        .supervisor-section label { font-size: 11px; }
        .supervisor-section input { height: 26px; font-size: 11px; }

        /* =============================================
           MOBİL (≤768px)
        ============================================= */
        @media (max-width: 768px) {
            /* sfbb-wrap mobilde full genişlik — nav sidebar fixed */
            .sfbb-wrap { width: 100% !important; }

            .main-container {
                flex-direction: column;
                margin: 0; gap: 0;
            }

            /* Ay listesi — yatay scroll bant */
            .month-calendar {
                width: 100%; border-radius: 0;
                box-shadow: none; padding: 6px 8px;
                border-bottom: 1px solid #dee2e6;
            }
            .month-calendar h5 {
                display: inline; font-size: 13px; margin-right: 6px;
            }
            .month-list {
                display: flex; flex-wrap: nowrap;
                overflow-x: auto; -webkit-overflow-scrolling: touch;
                gap: 4px; padding-bottom: 2px;
            }
            .month-list li {
                flex-shrink: 0; margin-bottom: 0;
                padding: 4px 10px; font-size: 12px; white-space: nowrap;
            }

            .header { border-radius: 0; margin-bottom: 0; }
            .header h1 { font-size: 16px; }
            .month-selector { border-radius: 0; margin-bottom: 0; }

            .log-table { border-radius: 0; box-shadow: none; margin-bottom: 0; }
            .table { min-width: 520px; }

            .table th { padding: 6px 3px; font-size: 11px; }
            .table td { padding: 5px 2px; font-size: 12px; }

            .form-control-sm {
                font-size: 16px !important; /* iOS zoom engelle */
                height: 40px !important;
                padding: 6px 3px !important;
            }
            .check-icon { font-size: 1.5rem !important; }

            .supervisor-section input {
                height: 40px !important; font-size: 16px !important;
            }
            .action-buttons { right: 115px; bottom: 15px; }
            .save-btn { right: 15px; bottom: 15px; }
        }

        input[type="text"] { -webkit-appearance: none; appearance: none; border-radius: 5px; }

        /* =============================================
           PRINT — A4 PORTRAIT TEK SAYFA
        ============================================= */
        @media print {
            @page {
                size: A4 portrait;
                margin: 6mm 6mm 6mm 6mm;
            }
            html, body {
                margin: 0 !important; padding: 0 !important;
                background: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            /* Body flex'i kapat — nav sidebar'ı gizle */
            body { display: block !important; }
            .sfbb-sidebar, .sfbb-mob, .no-print,
            .month-calendar, .month-selector,
            .save-btn, .action-buttons, .status-message { display: none !important; }

            .sfbb-wrap {
                width: 100% !important; display: block !important;
                margin: 0 !important; padding: 0 !important;
            }
            .main-container {
                display: block !important; margin: 0 !important;
                padding: 0 !important; width: 100% !important;
            }
            .content-area { width: 100% !important; margin: 0 !important; padding: 0 !important; }

            /* Header */
            .header {
                background: #0d6efd !important; color: #fff !important;
                padding: 3px 6px !important; margin-bottom: 2px !important;
                border-radius: 3px !important;
                -webkit-print-color-adjust: exact; print-color-adjust: exact;
            }
            .header h1 { font-size: 9px !important; margin: 0 !important; }
            .header p  { font-size: 6px !important; margin: 0 !important; }

            .log-table { overflow: visible !important; box-shadow: none !important; margin: 0 !important; border-radius: 0 !important; }

            .table {
                width: 100% !important; min-width: 0 !important;
                border-collapse: collapse !important; table-layout: fixed !important;
            }
            /* Sütun genişlikleri — A4 portrait kullanılabilir ~195mm */
            .table th:nth-child(1), .table td:nth-child(1) { width: 11mm; }
            .table th:nth-child(2), .table td:nth-child(2) { width: 8mm;  }
            .table th:nth-child(3), .table td:nth-child(3) { width: 32mm; }
            .table th:nth-child(4), .table td:nth-child(4) { width: 32mm; }
            .table th:nth-child(5), .table td:nth-child(5) { width: 32mm; }
            .table th:nth-child(6), .table td:nth-child(6) { width: 32mm; }
            .table th:nth-child(7), .table td:nth-child(7) { width: 32mm; }
            .table th:nth-child(8), .table td:nth-child(8) { width: 13mm; }
            .table th:nth-child(9), .table td:nth-child(9) { width: 11mm; }

            .table th {
                background: #f1f5fd !important;
                -webkit-print-color-adjust: exact; print-color-adjust: exact;
                padding: 1px 1px !important; font-size: 5.5px !important;
                border: 0.5px solid #999 !important; text-align: center !important;
                line-height: 1.2 !important; white-space: normal !important;
            }
            .table td {
                padding: 0 1px !important; font-size: 6.5px !important;
                border: 0.5px solid #ccc !important; vertical-align: middle !important;
                text-align: center !important;
                height: 5.2mm !important; /* 31 satır × 5.2mm ≈ 161mm — sığar */
                line-height: 1 !important;
            }
            .form-control-sm {
                height: auto !important; padding: 0 !important;
                font-size: 6.5px !important; border: none !important;
                background: transparent !important; box-shadow: none !important;
                width: 100% !important; min-width: 0 !important; text-align: center !important;
            }
            .check-icon { font-size: 8px !important; }
            .check-icon.checked { color: #198754 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr.today { background: #fff9e6 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr { page-break-inside: avoid !important; }

            .supervisor-section { margin-top: 2px !important; padding: 2px 3px !important; }
            .supervisor-section label { font-size: 6.5px !important; }
            .supervisor-section input {
                height: auto !important; font-size: 6.5px !important;
                border: none !important; border-bottom: 0.5px solid #aaa !important;
                background: transparent !important;
            }
        }
    </style>
</head>
<body>
<?php renderNav(__FILE__); ?>
    <div class="main-container">
        <!-- Left Side Month Calendar -->
        <div class="month-calendar no-print">
            <h5><?= $selectedYear ?></h5>
            <ul class="month-list">
                <?php foreach ($englishMonths as $num => $name): ?>
                    <li class="<?= $num == $selectedMonth ? 'active' : '' ?>"
                        onclick="window.location.href='?month=<?= $num ?>&year=<?= $selectedYear ?>'">
                        <?= $name ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Main Content Area -->
        <div class="content-area">
		
            <div class="header text-center">
                <h1>Daily Fridge/Freezer Temperature Log</h1>
                <p class="mb-0">Daily temperature monitoring for all refrigerators and freezers in the facility</p>
            </div>

            <div class="month-selector no-print">
                <form method="get" class="row g-2 justify-content-center align-items-center">
                    <div class="col-auto">
                        <label for="month" class="col-form-label">Month:</label>
                    </div>
                    <div class="col-auto">
                        <select name="month" id="month" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php foreach ($turkishMonths as $num => $name): ?>
                                <option value="<?= $num ?>" <?= $num == $selectedMonth ? 'selected' : '' ?>>
                                    <?= $name ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-auto">
                        <label for="year" class="col-form-label">Year:</label>
                    </div>
                    <div class="col-auto">
                        <select name="year" id="year" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php for ($y = date('Y') - 5; $y <= date('Y') + 1; $y++): ?>
                                <option value="<?= $y ?>" <?= $y == $selectedYear ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="col-auto">
                        <button type="button" class="btn btn-primary btn-sm" onclick="window.location.href='?month=<?= $currentMonth ?>&year=<?= $currentYear ?>'">
                            Today
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="log-table">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th class="check-cell">Opening Check</th>
                            <th style="width: 30px;">Date</th>
                            <th>Unit 1</th>
                            <th>Unit 2</th>
                            <th>Unit 3</th>
                            <th>Unit 4</th>
                            <th>Unit 5</th>
                            <th>Initials</th>
                            <th class="check-cell">Closing Check</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($day = 1; $day <= $daysInMonth; $day++): 
                            $isToday = ($day == $currentDay && $selectedMonth == $currentMonth && $selectedYear == $currentYear);
                            $log = $monthData[$day] ?? null;
                        ?>
                            <tr class="<?= $isToday ? 'today' : '' ?>" data-day="<?= $day ?>">
                                <td class="check-cell">
                                    <i class="bi bi-check-circle-fill check-icon <?= $log && $log['opening_check'] ? 'checked' : 'unchecked' ?>"
                                       data-field="opening_check"
                                       data-day="<?= $day ?>" 
                                       data-month="<?= $selectedMonth ?>"
                                       data-year="<?= $selectedYear ?>"
                                       onclick="toggleCheck(this)"></i>
                                </td>
                                <td><?= $day ?></td>
                                <td>
                                    <input type="text" class="form-control form-control-sm unit-input"
                                           data-field="unit1"
                                           data-day="<?= $day ?>"
                                           data-month="<?= $selectedMonth ?>"
                                           data-year="<?= $selectedYear ?>"
                                           value="<?= $log ? htmlspecialchars($log['unit1']) : '' ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm unit-input"
                                           data-field="unit2"
                                           data-day="<?= $day ?>"
                                           data-month="<?= $selectedMonth ?>"
                                           data-year="<?= $selectedYear ?>"
                                           value="<?= $log ? htmlspecialchars($log['unit2']) : '' ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm unit-input"
                                           data-field="unit3"
                                           data-day="<?= $day ?>"
                                           data-month="<?= $selectedMonth ?>"
                                           data-year="<?= $selectedYear ?>"
                                           value="<?= $log ? htmlspecialchars($log['unit3']) : '' ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm unit-input"
                                           data-field="unit4"
                                           data-day="<?= $day ?>"
                                           data-month="<?= $selectedMonth ?>"
                                           data-year="<?= $selectedYear ?>"
                                           value="<?= $log ? htmlspecialchars($log['unit4']) : '' ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm unit-input"
                                           data-field="unit5"
                                           data-day="<?= $day ?>"
                                           data-month="<?= $selectedMonth ?>"
                                           data-year="<?= $selectedYear ?>"
                                           value="<?= $log ? htmlspecialchars($log['unit5']) : '' ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm initials-input"
                                           data-field="initials"
                                           data-day="<?= $day ?>"
                                           data-month="<?= $selectedMonth ?>"
                                           data-year="<?= $selectedYear ?>"
                                           value="<?= $log ? htmlspecialchars($log['initials']) : '' ?>">
                                </td>
                                <td class="check-cell">
                                    <i class="bi bi-check-circle-fill check-icon <?= $log && $log['closing_check'] ? 'checked' : 'unchecked' ?>"
                                       data-field="closing_check"
                                       data-day="<?= $day ?>"
                                       data-month="<?= $selectedMonth ?>"
                                       data-year="<?= $selectedYear ?>"
                                       onclick="toggleCheck(this)"></i>
                                </td>
                            </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="supervisor-section">
                <div class="row g-1 align-items-center">
                    <div class="col-auto">
                        <label class="col-form-label">Supervisor:</label>
                    </div>
                    <div class="col">
                        <input type="text" id="supervisor" class="form-control form-control-sm"
                               data-field="supervisor"
                               data-day="1"
                               data-month="<?= $selectedMonth ?>"
                               data-year="<?= $selectedYear ?>"
                               value="<?= $logs ? htmlspecialchars($logs[0]['supervisor'] ?? '') : '' ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="status-message alert alert-success" role="alert">
        Data saved successfully!
    </div>
    
    <div class="action-buttons no-print">
        <button type="button" class="btn btn-secondary btn-sm rounded-pill" onclick="window.print()">
            <i class="bi bi-printer"></i> Print
        </button>
        <button type="button" class="btn btn-danger btn-sm rounded-pill" onclick="window.location.href='pdf.php'">
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </button>
    </div>
    <button type="button" class="btn btn-success btn-sm save-btn rounded-pill no-print" onclick="saveAll()">
        <i class="bi bi-save"></i> Save All
    </button>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Real-time updates for unit inputs
        document.querySelectorAll('.unit-input, .initials-input').forEach(input => {
            input.addEventListener('change', function() {
                updateField(this);
            });
        });
        
        // Update supervisor field
        document.getElementById('supervisor').addEventListener('change', function() {
            // Update supervisor for all days of the month
            const days = <?= $daysInMonth ?>;
            const month = <?= $selectedMonth ?>;
            const year = <?= $selectedYear ?>;
            const value = this.value;
            
            for (let day = 1; day <= days; day++) {
                updateField({
                    dataset: { field: 'supervisor', day, month, year },
                    value
                }, false);
            }
            
            showStatusMessage();
        });
        
        function toggleCheck(element) {
            const isChecked = element.classList.contains('checked');
            const newValue = isChecked ? 0 : 1;
            
            element.classList.toggle('checked');
            element.classList.toggle('unchecked');
            
            updateField({
                dataset: element.dataset,
                value: newValue
            });
        }
        
        function updateField(element, showMessage = true) {
            const { field, day, month, year } = element.dataset;
            const value = element.value;
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    ajax: 1,
                    field,
                    day,
                    month,
                    year,
                    value
                })
            })
            .then(response => response.json())
            .then(data => {
                if (showMessage) {
                    showStatusMessage();
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
        
        function showStatusMessage() {
            const message = document.querySelector('.status-message');
            message.style.display = 'block';
            setTimeout(() => {
                message.style.display = 'none';
            }, 2000);
        }
        
        function saveAll() {
            showStatusMessage();
        }
        
        // Yazdırma öncesi hazırlık
        window.onbeforeprint = function() {
            document.querySelectorAll('.form-control-sm').forEach(input => {
                input.style.backgroundColor = "transparent";
                input.style.border = "none";
            });
        }
    </script>
<?php renderNavClose(); ?>
</body>
</html>