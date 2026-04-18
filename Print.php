<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
while (ob_get_level() > 0) { ob_end_clean(); } ob_start();

function json_fail($m,$c=500,$e=[]) { http_response_code($c); ob_clean(); echo json_encode(array_merge(['success'=>false,'error'=>$m],$e), JSON_UNESCAPED_UNICODE); exit; }
function json_ok($p=[],$c=200) { http_response_code($c); ob_clean(); echo json_encode(array_merge(['success'=>true],$p), JSON_UNESCAPED_UNICODE); exit; }
function read_input_array(){ $ct=$_SERVER['CONTENT_TYPE']??($_SERVER['HTTP_CONTENT_TYPE']??''); if (stripos((string)$ct,'application/json')!==false){ $raw=file_get_contents('php://input'); $d=json_decode($raw,true); if(!is_array($d)){ json_fail('Geçersiz JSON gövdesi: '.json_last_error_msg(),400);} return $d;} return $_POST; }

function send_raw_to_printer($ip,$port,$raw,$timeout=3.0){
  $errno=0;$errstr='';$st=microtime(true);
  $s=@fsockopen($ip,$port,$errno,$errstr,$timeout);
  if(!$s){ return ['ok'=>false,'ms'=>(int)round((microtime(true)-$st)*1000),'err'=>$errstr?:'Soket açılamadı']; }
  stream_set_timeout($s,(int)$timeout,(int)(($timeout-(int)$timeout)*1000000));
  $w=@fwrite($s,$raw); @fclose($s);
  $ms=(int)round((microtime(true)-$st)*1000);
  if($w===false){ return ['ok'=>false,'ms'=>$ms,'err'=>'Yazma hatası']; }
  return ['ok'=>true,'ms'=>$ms];
}

function escpos_init(){ return "\x1B@"; }
function escpos_align_left(){ return "\x1Ba\x00"; }
function escpos_align_center(){ return "\x1Ba\x01"; }
function escpos_bold_on(){ return "\x1BE\x01"; }
function escpos_bold_off(){ return "\x1BE\x00"; }
function escpos_cut(){ return "\x1DV\x41\x00"; }

function escpos_line(){ return str_repeat('-',32)."\n"; }
function escpos_text($t){ return $t."\n"; }
function escpos_item_line($qty,$name,$total){
  $qty = (string)$qty; $name = (string)$name; $total = (string)$total;
  $left = $qty.'x '.$name;
  $right = $total;
  $width = 32;
  $left = mb_strimwidth($left, 0, $width-1, '', 'UTF-8');
  $spaces = max(1, $width - mb_strlen($left, 'UTF-8') - mb_strlen($right, 'UTF-8'));
  return $left . str_repeat(' ', $spaces) . $right . "\n";
}

function build_order_ticket($data){
  $ESC = escpos_init();
  $out = $ESC;
  $out .= escpos_align_center() . escpos_bold_on() . "SIPARIS" . escpos_bold_off() . "\n";
  $table = isset($data['table_id']) ? ('Masa: '.$data['table_id']) : '';
  if ($table) { $out .= escpos_text($table); }
  $date = isset($data['date']) ? $data['date'] : date('Y-m-d H:i:s');
  $out .= escpos_text($date);
  $out .= escpos_line();
  $out .= escpos_align_left();
  
  $items = $data['items'] ?? [];
  foreach ($items as $it){
    $qty = $it['quantity'] ?? 1;
    $name = $it['name'] ?? ($it['product_name'] ?? 'Ürün');
    $price = (float)($it['price'] ?? 0);
    $line_total = $price * (float)$qty;
    $out .= escpos_item_line($qty, $name, '£'.number_format($line_total, 2));
    // options
    if (!empty($it['hasOptions']) || !empty($it['options'])){
      $opts = $it['options'] ?? [];
      if (is_array($opts)){
        foreach ($opts as $opt){
          if (is_array($opt)){
            $label = $opt['name'] ?? ($opt['label'] ?? json_encode($opt, JSON_UNESCAPED_UNICODE));
          } else {
            $label = (string)$opt;
          }
          $out .= "  • ".$label."\n";
        }
      } else {
        $out .= "  • ".(string)$opts."\n";
      }
    }
  }
  $out .= escpos_line();
  if (isset($data['total'])){
    $out .= escpos_item_line('', 'TOPLAM', '£'.number_format((float)$data['total'],2));
  }
  $out .= "\n\n".escpos_align_center()."Teşekkür ederiz!\n\n\n".escpos_cut();
  return $out;
}

try{
  
function fill_printer_defaults(&$d){
  try{
    $ip_in = isset($d['printer_ip']) ? trim((string)$d['printer_ip']) : '';
    $port_in = isset($d['printer_port']) ? (int)$d['printer_port'] : 0;
    if($ip_in !== '' && $port_in > 0){ return; }
    @include_once __DIR__ . '/db.php';
    if (isset($conn) && $conn instanceof mysqli) {
      $q = $conn->query("SELECT printer_ip, printer_port FROM printer_settings ORDER BY id DESC LIMIT 1");
      if($q && ($row = $q->fetch_assoc())){
        if($ip_in === '' && !empty($row['printer_ip']))   { $d['printer_ip'] = $row['printer_ip']; }
        if($port_in <= 0 && !empty($row['printer_port'])) { $d['printer_port'] = (int)$row['printer_port']; }
      }
    }
  }catch(Throwable $e){
    // ignore
  }
}

$d=read_input_array();
  fill_printer_defaults($d);
  $action=(string)($d['action']??'');

  if($action==='print_order'){
    $ip=trim((string)($d['printer_ip']??''));
    $port=(int)($d['printer_port']??9100);
    if($ip===''){ json_fail('Yazıcı IP zorunlu',400); }
    if($port<=0||$port>65535){ json_fail('Geçersiz port',400); }
    $raw = build_order_ticket($d);
    $res = send_raw_to_printer($ip,$port,$raw);
    if($res['ok']) json_ok(['message'=>"Sipariş gönderildi ({$res['ms']} ms)"]);
    json_fail($res['err']??'Yazdırma hatası',502);
  }

  // Mevcut desteklenen diğer aksiyonlar (gerekirse ekle):
  if($action==='test_connection'){
    $ip=trim((string)($d['printer_ip']??'')); $port=(int)($d['printer_port']??9100);
    if($ip==='') json_fail('Yazıcı IP zorunlu',400);
    if($port<=0||$port>65535) json_fail('Geçersiz port',400);
    $errno=0;$errstr='';$t0=microtime(true); $c=@fsockopen($ip,$port,$errno,$errstr,2.0);
    $ok=is_resource($c); if($ok) fclose($c);
    $ms=(int)round((microtime(true)-$t0)*1000);
    if($ok) json_ok(['message'=>"Bağlantı başarılı ($ms ms)",'rtt_ms'=>$ms]);
    json_fail($errstr?:'Bağlantı kurulamadı',502,['rtt_ms'=>$ms]);
  }

  if($action==='print_test'){
    $ip=trim((string)($d['printer_ip']??'')); $port=(int)($d['printer_port']??9100);
    if($ip==='') json_fail('Yazıcı IP zorunlu',400);
    if($port<=0||$port>65535) json_fail('Geçersiz port',400);
    $raw = escpos_init() . escpos_align_center() . escpos_bold_on() . "TEST YAZDIRMA" . escpos_bold_off() . "\n" . date('Y-m-d H:i:s') . "\n" . escpos_line() . "Bu bir test fişidir.\n" . escpos_line() . "\n\n" . escpos_cut();
    $res = send_raw_to_printer($ip,$port,$raw);
    if($res['ok']) json_ok(['message'=>"Fiş gönderildi ({$res['ms']} ms)"]);
    json_fail($res['err']??'Yazdırma hatası',502);
  }

  if($action==='print_text'){
    $ip=trim((string)($d['printer_ip']??'')); $port=(int)($d['printer_port']??9100);
    $text=(string)($d['text']??'');
    if($ip==='') json_fail('Yazıcı IP zorunlu',400);
    if($port<=0||$port>65535) json_fail('Geçersiz port',400);
    if($text==='') json_fail('Yazdırılacak metin boş',400);
    $raw = $text."\n\n\n";
    $res = send_raw_to_printer($ip,$port,$raw);
    if($res['ok']) json_ok(['message'=>"Metin gönderildi ({$res['ms']} ms)"]);
    json_fail($res['err']??'Yazdırma hatası',502);
  }

  json_fail('Bilinmeyen action: '.$action,400);
}catch(Throwable $e){
  error_log('[Print.order] '.$e->getMessage());
  json_fail($e->getMessage(),500);
}
