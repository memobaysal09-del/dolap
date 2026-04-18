<?php
// print_autodiscover.php
// Universal ESC/POS print helper with auto-discovery attempts + diagnostics
// Tries: Network (if IP provided) -> Windows USB share -> Windows COMx (Bluetooth) -> Linux USB -> Linux rfcomm (Bluetooth)

function escpos_init()  { return chr(27).chr(64); }                 // Initialize
function escpos_cut()   { return chr(29).chr(86).chr(65); }         // Full cut
function escpos_align_center() { return chr(27).'a'.chr(1); }
function escpos_align_left()   { return chr(27).'a'.chr(0); }

function build_receipt($order) {
    $buf  = escpos_init();
    $buf .= escpos_align_center();
    $buf .= "=== S I P A R I S  F I S I ===\n";
    $buf .= escpos_align_left();
    if (!empty($order['table'])) {
        $buf .= "Masa: ".$order['table']."\n";
    }
    $buf .= "------------------------------\n";
    $total = 0.0;
    if (!empty($order['items']) && is_array($order['items'])) {
        foreach ($order['items'] as $it) {
            $name = isset($it['name']) ? $it['name'] : 'URUN';
            $qty  = isset($it['qty'])  ? intval($it['qty']) : 1;
            $price= isset($it['price'])? floatval($it['price']) : 0.0;
            $lt   = $qty * $price;
            $total += $lt;
            $name  = mb_substr($name, 0, 14, "UTF-8");
            $line  = str_pad($name, 14);
            $line .= " x".str_pad($qty, 2, " ", STR_PAD_LEFT);
            $line .= " ".str_pad(number_format($lt,2), 9, " ", STR_PAD_LEFT)."₺";
            $buf  .= $line."\n";
        }
    }
    $buf .= "------------------------------\n";
    $buf .= "TOPLAM: ".str_pad(number_format($total,2), 18, " ", STR_PAD_LEFT)."₺\n\n";
    $buf .= "Tesekkurler!\n\n\n";
    $buf .= escpos_cut();
    return $buf;
}

function log_diag($msg) {
    $stamp = date('Y-m-d H:i:s');
    @file_put_contents(__DIR__ . '/print_debug.log', "[$stamp] $msg\n", FILE_APPEND);
}

function try_network($ip, $port, $payload) {
    log_diag("TRY network {$ip}:{$port}");
    $errno = 0; $errstr = '';
    $fp = @fsockopen($ip, $port, $errno, $errstr, 5);
    if (!$fp) { log_diag("FAIL network: $errstr ($errno)"); return false; }
    stream_set_timeout($fp, 3);
    $ok = @fwrite($fp, $payload);
    @fclose($fp);
    log_diag($ok ? "OK network" : "FAIL write network");
    return $ok !== false;
}

function try_win_share($share, $payload) {
    log_diag("TRY win share \\\\localhost\\{$share}");
    $fp = @fopen('\\\\localhost\\'.$share, 'wb');
    if (!$fp) { log_diag("FAIL open win share"); return false; }
    $ok = @fwrite($fp, $payload);
    @fclose($fp);
    log_diag($ok ? "OK win share" : "FAIL write win share");
    return $ok !== false;
}

function try_device_path($path, $payload) {
    log_diag("TRY device {$path}");
    $fp = @fopen($path, 'wb');
    if (!$fp) { log_diag("FAIL open device"); return false; }
    $ok = @fwrite($fp, $payload);
    @fclose($fp);
    log_diag($ok ? "OK device {$path}" : "FAIL write device {$path}");
    return $ok !== false;
}

// Main entry
function print_autodiscover($order, $options = []) {
    $payload = build_receipt($order);

    // 1) If network IP provided, try first
    if (!empty($options['ip'])) {
        $port = isset($options['port']) ? intval($options['port']) : 9100;
        if (try_network($options['ip'], $port, $payload)) return ['ok'=>true, 'method'=>'network', 'target'=>$options['ip'].':'.$port];
    }

    // 2) Windows printer share names (USB) if provided
    if (!empty($options['win_shares']) && is_array($options['win_shares'])) {
        foreach ($options['win_shares'] as $share) {
            if (try_win_share($share, $payload)) return ['ok'=>true, 'method'=>'win_share', 'target'=>$share];
        }
    }

    // 3) Windows COM ports for Bluetooth
    $coms = !empty($options['com_ports']) ? $options['com_ports'] : array_map(function($n){ return "COM{$n}:"; }, range(3, 15));
    foreach ($coms as $com) {
        if (stripos(PHP_OS, 'WIN') === 0) {
            if (try_device_path($com, $payload)) return ['ok'=>true, 'method'=>'bluetooth_win', 'target'=>$com];
        }
    }

    // 4) Linux USB and rfcomm
    $linux_paths = [
        '/dev/usb/lp0','/dev/usb/lp1','/dev/usb/lp2',
        '/dev/ttyUSB0','/dev/ttyUSB1',
        '/dev/rfcomm0','/dev/rfcomm1','/dev/rfcomm2','/dev/rfcomm3'
    ];
    foreach ($linux_paths as $p) {
        if (try_device_path($p, $payload)) return ['ok'=>true, 'method'=>'device', 'target'=>$p];
    }

    log_diag("ALL METHODS FAILED");
    return ['ok'=>false];
}
?>
