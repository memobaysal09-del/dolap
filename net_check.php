<?php
// net_check.php - outbound socket izinlerini test eder
header('Content-Type: application/json; charset=utf-8');
$tests = [];

function t($name, $fn){
  global $tests;
  try { $res = $fn(); $tests[$name] = ['ok'=>$res===true, 'detail'=>$res===true ? 'OK' : $res]; }
  catch (Throwable $e){ $tests[$name] = ['ok'=>false, 'detail'=>$e->getMessage()]; }
}

t('function_exists_fsockopen', function(){ return function_exists('fsockopen') ? true : 'fsockopen yok/engelli'; });
t('allow_url_fopen', function(){ return ini_get('allow_url_fopen') ? true : 'allow_url_fopen kapalı olabilir'; });

t('socket_to_printer_example', function(){ 
  $errno=0; $err='';
  $fp = @fsockopen('192.0.2.1', 9100, $errno, $err, 2.0); // RFC5737 TEST-NET-1 (her zaman başarısız olur ama 500 atmamalı)
  if ($fp){ fclose($fp); return true; }
  return "Bağlanılamadı (bu normal olabilir) errno=$errno err=$err";
});

t('socket_to_public_dns', function(){
  $errno=0; $err='';
  $fp = @fsockopen('8.8.8.8', 53, $errno, $err, 2.0); // public DNS
  if ($fp){ fclose($fp); return true; }
  return "8.8.8.8:53'e bağlanamadı; outbound TCP engelli olabilir. errno=$errno err=$err";
});

echo json_encode($tests, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
