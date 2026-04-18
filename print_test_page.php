<?php
// print_test_page.php
require_once __DIR__ . '/print_autodiscover.php';

// Simple web form + runner
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip        = $_POST['ip'] ?? '';
    $port      = intval($_POST['port'] ?? 9100);
    $winShares = array_filter(array_map('trim', explode(',', $_POST['win_shares'] ?? '')));
    $comPorts  = array_filter(array_map('trim', explode(',', $_POST['com_ports'] ?? '')));
    $table     = $_POST['table'] ?? 'TEST';

    $order = [
        'table' => $table,
        'items' => [
            ['name'=>'Kola',  'qty'=>2, 'price'=>20],
            ['name'=>'Pizza', 'qty'=>1, 'price'=>85],
        ]
    ];

    $result = print_autodiscover($order, [
        'ip'         => $ip,
        'port'       => $port,
        'win_shares' => $winShares,
        'com_ports'  => $comPorts
    ]);

    $log_path = __DIR__ . '/print_debug.log';
    $log_tail = '';
    if (file_exists($log_path)) {
        $lines = @file($log_path);
        $tail  = array_slice($lines, -40);
        $log_tail = htmlspecialchars(implode('', $tail));
    }

    header('Content-Type: text/html; charset=utf-8');
    echo "<h2>Yazdırma Sonucu</h2>";
    if ($result['ok']) {
        echo "<p><strong>BAŞARILI:</strong> {$result['method']} → {$result['target']}</p>";
    } else {
        echo "<p><strong>BAŞARISIZ:</strong> Tüm yöntemler denendi ama olmadı.</p>";
    }
    echo "<h3>Teşhis Log (son 40 satır)</h3><pre style='background:#111;color:#0f0;padding:10px;'>".$log_tail."</pre>";
    echo "<p><a href='print_test_page.php'>Geri dön</a></p>";
    exit;
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8" />
<title>Termal Yazıcı Otomatik Test</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
body{font-family:system-ui,Segoe UI,Arial,sans-serif;max-width:820px;margin:24px auto;padding:0 12px}
label{display:block;margin:10px 0 4px}
input,button{font-size:16px;padding:8px 10px}
small{color:#555}
code{background:#f4f4f4;padding:2px 4px;border-radius:4px}
</style>
</head>
<body>
<h1>Termal Yazıcı Otomatik Test</h1>
<p>Bu sayfa, ağ (IP), Windows USB yazıcı paylaşımı ve Bluetooth (COM port) ile yazdırmayı <strong>otomatik</strong> dener. Sonuçları ve teşhis logunu gösterir.</p>

<form method="post">
  <label>IP (LAN/Wi‑Fi):</label>
  <input name="ip" placeholder="ör. 192.168.1.45" style="width:100%">

  <label>Port:</label>
  <input name="port" value="9100" style="width:140px">

  <label>Windows Yazıcı Adı(ları) (virgülle):</label>
  <input name="win_shares" placeholder="ör. TM-m30II, POS-80C" style="width:100%">
  <small>Denenecek: <code>\\localhost\YAZICI_ADI</code></small>

  <label>COM Port(lar) (Bluetooth, virgülle):</label>
  <input name="com_ports" placeholder="ör. COM5:, COM6:" style="width:100%">
  <small>Windows: <code>COM5:</code> • Linux: <code>/dev/rfcomm0</code> gibi yolları <em>buraya değil</em>, otomatik denenir.</small>

  <label>Masa/Not:</label>
  <input name="table" value="TEST">

  <div style="margin-top:16px">
    <button type="submit">Test Baskısı Gönder</button>
  </div>
</form>

<hr>
<p><strong>İpucu:</strong> Sonuç “BAŞARISIZ” olursa, aynı klasörde oluşan <code>print_debug.log</code> dosyasındaki satırları bana gönder; nerede takıldığını birlikte çözelim.</p>
</body>
</html>
