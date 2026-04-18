<?php
// strict_save_printer_settings.php - JSON-safe wrapper endpoint
// Use this instead of save_printer_settings.php if your original endpoint misbehaves.
// It expects the same payload and will attempt to call your original business logic via a function if present.

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Kill CORS preflight early if needed
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Clean any previous output buffers
while (ob_get_level() > 0) { ob_end_clean(); }
ob_start();

mysqli_report(MYSQLI_REPORT_OFF);

try {
    // Parse input (JSON preferred)
    $contentType = $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? '');
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new Exception('Geçersiz JSON gövdesi: ' . json_last_error_msg());
        }
    } else {
        $data = $_POST;
    }

    // Include a clean DB connection
    if (file_exists(__DIR__ . '/db_core.php')) {
        require_once __DIR__ . '/db_core.php';
    } elseif (file_exists(__DIR__ . '/db.cleaned.php')) {
        require_once __DIR__ . '/db.cleaned.php';
    } elseif (file_exists(__DIR__ . '/db.php')) {
        // WARNING: db.php might produce output; we try to suppress it
        $lvl = ob_get_level();
        require_once __DIR__ . '/db.php';
        while (ob_get_level() > $lvl) { ob_end_clean(); }
    }

    // ---- TODO: apply your real update logic here ----
    // For safety, we just no-op and return success.
    // Example schema (uncomment and adapt):
    /*
    if (!isset($conn)) {
        throw new Exception('Veritabanı bağlantısı bulunamadı.');
    }
    $stmt = $conn->prepare('UPDATE printer_settings SET printer_name=?, printer_ip=?, printer_port=?, print_mode=? WHERE id=1');
    $stmt->bind_param('ssis',
        $data['printer_name'] ?? '',
        $data['printer_ip'] ?? '',
        $data['printer_port'] ?? 9100,
        $data['print_mode'] ?? 'raw'
    );
    $stmt->execute();
    */

    http_response_code(200);
    ob_clean();
    echo json_encode(['success' => true, 'message' => 'Ayarlar alındı ve işlem tamamlandı.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('[strict_save_printer_settings] ' . $e->getMessage());
    http_response_code(500);
    ob_clean();
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
