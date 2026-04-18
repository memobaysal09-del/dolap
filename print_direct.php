<?php
// print_direct.php - ESC/POS termal yazıcıya doğrudan çıktı (Network/USB/Bluetooth)
// Türkçe karakter ve ₺ için CP1254 kod sayfası kullanır.

function printToEpson(array $order, array $options = []): bool {
    $connection = null;

    // ----- Ayarlar (varsayılanlar)
    $type       = $options['type']       ?? 'network';     // network | usb | bluetooth
    $ip         = $options['ip']         ?? '192.168.0.23';
    $port       = (int)($options['port'] ?? 9100);
    $timeout    = (int)($options['timeout'] ?? 15);        // Increased timeout
    $host       = $options['host']       ?? 'localhost';   // Windows paylaşım sunucusu
    $share      = $options['name']       ?? 'POS-80C';     // Windows yazıcı paylaşım adı
    $usbDev     = $options['device']     ?? '/dev/usb/lp0';// Linux USB veya BT aygıt yolu
    $btDev      = $options['device']     ?? 'COM5:';       // Windows BT için COM portu
    $columns    = (int)($options['columns'] ?? 42);        // 58mm=32, 80mm=42~48
    $debug      = $options['debug']      ?? true;          // Added debug option

    $log = function(string $message) use ($debug): void {
        if ($debug) {
            error_log("[PrintDirect] $message");
            echo "[DEBUG] $message\n";
        }
    };

    // İç yardımcılar
    $esc = function(string $data) use (&$connection, $log): void {
        if ($connection === null) throw new Exception("Bağlantı yok.");
        
        $log("Gönderiliyor: " . strlen($data) . " bytes");
        $written = fwrite($connection, $data);
        
        if ($written === false) {
            throw new Exception("Yazma hatası: fwrite false döndü");
        }
        if ($written !== strlen($data)) {
            throw new Exception("Kısmi yazma: $written/" . strlen($data) . " bytes yazıldı");
        }
        
        if (is_resource($connection)) {
            fflush($connection);
        }
        
        $log("Başarıyla gönderildi: $written bytes");
    };

    $encode = function(string $utf8) use ($log) : string {
        // Yazıcıya CP1254 (Türkçe) gönder
        $converted = @iconv('UTF-8', 'CP1254//TRANSLIT', $utf8);
        if ($converted === false) {
            $log("Karakter dönüşümü başarısız: $utf8");
            return $utf8;
        }
        return $converted;
    };

    $line = function(string $text = '') use ($encode) : string {
        return $encode($text) . "\n";
    };

    $repeatChar = function(string $ch, int $count) : string {
        return str_repeat($ch, max(0, $count));
    };

    try {
        $log("Yazdırma başlatılıyor - Tip: $type");
        
        // ----- Bağlantı
        if ($type === 'network') {
            $log("Ağ yazıcısına bağlanılıyor: $ip:$port (timeout: ${timeout}s)");
            
            $context = stream_context_create([
                'socket' => [
                    'timeout' => $timeout,
                    'tcp_nodelay' => true,  // Disable Nagle's algorithm for faster response
                ]
            ]);
            
            // Try multiple connection attempts
            $connection = false;
            $attempts = 3;
            
            for ($i = 1; $i <= $attempts; $i++) {
                $log("Bağlantı denemesi $i/$attempts");
                $connection = @stream_socket_client("tcp://$ip:$port", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
                
                if ($connection) {
                    $log("Bağlantı başarılı (deneme $i)");
                    break;
                } else {
                    $log("Bağlantı başarısız (deneme $i): $errstr ($errno)");
                    if ($i < $attempts) {
                        sleep(1); // Wait 1 second before retry
                    }
                }
            }
            
            if (!$connection) {
                throw new Exception("Ağ yazıcısına bağlanılamadı ($attempts deneme): $errstr ($errno)");
            }
            
            stream_set_timeout($connection, $timeout);
            stream_set_blocking($connection, true);
            $log("Ağ bağlantısı başarılı");
            
        } elseif ($type === 'usb') {
            $log("USB yazıcıya bağlanılıyor...");
            
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $paths = [
                    "\\\\{$host}\\{$share}",
                    "LPT1:",
                    "COM1:",
                    "PRN"
                ];
            } else {
                $paths = [
                    $usbDev,
                    "/dev/usb/lp0",
                    "/dev/lp0",
                    "/dev/ttyUSB0",
                    "/dev/ttyACM0"
                ];
            }
            
            $connection = false;
            foreach ($paths as $path) {
                $log("USB yolu deneniyor: $path");
                $connection = @fopen($path, "wb");
                if ($connection) {
                    $log("USB bağlantısı başarılı: $path");
                    break;
                }
            }
            
            if (!$connection) {
                throw new Exception("USB yazıcıya bağlanılamadı. Denenen yollar: " . implode(", ", $paths));
            }
            
        } elseif ($type === 'bluetooth') {
            $log("Bluetooth yazıcıya bağlanılıyor: $btDev");
            // Windows: COMx:, Linux: /dev/rfcomm0
            $connection = @fopen($btDev, "wb");
            if (!$connection) {
                throw new Exception("Bluetooth yazıcıya bağlanılamadı: $btDev");
            }
            $log("Bluetooth bağlantısı başarılı");
            
        } else {
            throw new Exception("Bilinmeyen bağlantı tipi: $type");
        }

        $log("ESC/POS komutları hazırlanıyor...");
        
        $WAKE_UP    = chr(27).chr(61).chr(1);   // ESC = 1 - Select printer
        $INIT       = chr(27).chr(64);          // ESC @ - Initialize printer  
        $STATUS     = chr(16).chr(4).chr(1);    // DLE EOT 1 - Real-time status
        $CUT_FULL   = chr(29).chr(86).chr(65);  // GS V A (full cut)
        $CUT_PART   = chr(29).chr(86).chr(66);  // GS V B (partial cut)
        $ALIGN_L    = chr(27).'a'.chr(0);
        $ALIGN_C    = chr(27).'a'.chr(1);
        $ALIGN_R    = chr(27).'a'.chr(2);
        $BOLD_ON    = chr(27).'E'.chr(1);
        $BOLD_OFF   = chr(27).'E'.chr(0);
        $DOUBLE_ON  = chr(29).'!'.chr(0x11);    // geniş+yüksek
        $DOUBLE_OFF = chr(29).'!'.chr(0x00);
        $TURKISH_CP = chr(27).'t'.chr(18);      // ESC t 18 → CP1254 (Türkçe)
        $FEED_LINES = chr(27).'d'.chr(3);       // ESC d 3 - Feed 3 lines

        $log("Yazıcı başlatılıyor...");
        
        $esc($WAKE_UP);
        usleep(300000); // 300ms bekle - increased wait time
        
        $esc($INIT);
        usleep(300000); // 300ms bekle - increased wait time
        
        // Check if printer is ready by sending status request
        $esc($STATUS);
        usleep(100000); // 100ms bekle
        
        // Try to read status (optional, some printers don't respond)
        if (is_resource($connection)) {
            stream_set_timeout($connection, 1); // 1 second timeout for status
            $status = @fread($connection, 1);
            if ($status !== false && strlen($status) > 0) {
                $status_byte = ord($status);
                $log("Yazıcı durumu: " . sprintf("0x%02X", $status_byte));
                
                // Check for errors
                if ($status_byte & 0x08) {
                    $log("UYARI: Yazıcı çevrimdışı");
                }
                if ($status_byte & 0x20) {
                    $log("UYARI: Kağıt yok");
                }
                if ($status_byte & 0x40) {
                    $log("UYARI: Kapak açık");
                }
            }
            stream_set_timeout($connection, $timeout); // Reset timeout
        }
        
        $esc($TURKISH_CP);
        usleep(100000);  // 100ms bekle

        // ----- Başlık
        $log("Başlık yazdırılıyor...");
        $esc($ALIGN_C);
        $esc($BOLD_ON . $DOUBLE_ON);
        $esc($encode("SİPARİŞ FİŞİ")."\n");
        $esc($DOUBLE_OFF . $BOLD_OFF);
        $esc($line(date('Y-m-d H:i')));
        if (!empty($order['table'])) {
            $esc($line("Masa: ".$order['table']));
        }
        $esc($line($repeatChar('-', $columns)));
        $esc($ALIGN_L);

        // ----- İçerik güvenliği
        $items = $order['items'] ?? [];
        if (!is_array($items) || empty($items)) {
            throw new Exception("Yazdırılacak ürün bulunamadı (order.items boş).");
        }

        // ----- Satırlar
        $log("Ürünler yazdırılıyor...");
        $total = 0.0;
        foreach ($items as $it) {
            $name  = (string)($it['name']  ?? '');
            $qty   = (int)   ($it['qty']   ?? 1);
            $price = (float) ($it['price'] ?? 0);
            $lineTotal = $qty * $price;
            $total += $lineTotal;

            // isim alanı + adet + tutar sağa yaslı biçim
            $nameMax = max(8, $columns - 12); // kaba denge
            // UTF-8'den CP1254'e dönmeden önce kırp
            if (mb_strlen($name, 'UTF-8') > $nameMax) {
                $name = mb_substr($name, 0, $nameMax, 'UTF-8');
            }

            $left  = sprintf("%s x%02d", $name, $qty);
            $right = number_format($lineTotal, 2).' ₺';

            // Sağ tarafa hizalama
            $spaces = max(1, $columns - mb_strlen($left,'UTF-8') - mb_strlen($right,'UTF-8'));
            $esc($line($left . str_repeat(' ', $spaces) . $right));
        }

        $esc($line($repeatChar('-', $columns)));

        // ----- Toplam
        $log("Toplam yazdırılıyor...");
        $esc($ALIGN_R);
        $esc($BOLD_ON);
        $esc($line('TOPLAM: ' . number_format($total, 2) . ' ₺'));
        $esc($BOLD_OFF);
        $esc($ALIGN_L);

        // ----- Kapanış
        $log("Kapanış yazdırılıyor...");
        $esc($line("Teşekkürler!"));
        $esc($FEED_LINES); // Extra feed before cut
        usleep(200000); // 200ms wait before cut
        $esc($CUT_FULL);

        if (is_resource($connection)) {
            fflush($connection);
            usleep(1000000); // Increased wait time to 1 second for cut operation
        }

        fclose($connection);
        $log("Yazdırma tamamlandı!");
        return true;

    } catch (Exception $e) {
        $log("HATA: " . $e->getMessage());
        if ($connection && is_resource($connection)) {
            fclose($connection);
        }
        error_log("Yazıcı hatası: " . $e->getMessage());
        return false;
    }
}

function testPrinter(array $options = []): bool {
    $test_order = [
        'table' => 'TEST',
        'items' => [
            ['name' => 'Test Ürün 1', 'qty' => 1, 'price' => 10.50],
            ['name' => 'Test Ürün 2', 'qty' => 2, 'price' => 25.00],
        ],
    ];
    
    echo "Test yazdırma başlatılıyor...\n";
    $result = printToEpson($test_order, $options);
    echo $result ? "Test başarılı!\n" : "Test başarısız!\n";
    return $result;
}

if (php_sapi_name() === 'cli' && isset($argv[1])) {
    $ip = $argv[1] ?? '192.168.1.100';
    $port = intval($argv[2] ?? 9100);
    
    echo "Yazıcı test ediliyor: $ip:$port\n";
    testPrinter([
        'type' => 'network',
        'ip' => $ip,
        'port' => $port,
        'debug' => true
    ]);
}

// ----- Örnek kullanım:
/*
// AĞ - Geliştirilmiş
printToEpson($order, [
    'type'=>'network',
    'ip'=>'192.168.1.45',
    'port'=>9100,
    'columns'=>42,
    'timeout'=>15,
    'debug'=>true
]);

// WINDOWS USB (paylaşılan yazıcı)
printToEpson($order, ['type'=>'usb','host'=>'PC-ADI','name'=>'POS80','columns'=>42]);

// LINUX USB
printToEpson($order, ['type'=>'usb','device'=>'/dev/usb/lp0','columns'=>42]);

// BLUETOOTH (Windows)
printToEpson($order, ['type'=>'bluetooth','device'=>'COM6:','columns'=>32]); // 58mm için 32 kolon

// Test için:
php print_direct.php 192.168.1.100 9100
*/
?>
