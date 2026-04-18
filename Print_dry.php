<?php
// Print_dry.php - Hiçbir yere bağlanmadan fiş üretir (hata yerine OK döner)
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/print_direct.php';

try{
  $order = [
    'title'=>'Test Fişi (Dry)',
    'lines'=>[['Test Ürün',1,1.00]],
    'total'=>1.00,
    'footer'=>'Sadece payload üretildi'
  ];
  // Sadece ESC/POS üretelim
  $ref = new ReflectionFunction('escpos_build');
  if ($ref->isUserDefined()){
    $bytes = escpos_build($order, 32);
    echo json_encode(['ok'=>true, 'dry'=>true, 'bytes_len'=>strlen($bytes)]);
  } else {
    echo json_encode(['ok'=>false, 'error'=>'escpos_build bulunamadı']);
  }
} catch (Throwable $e){
  echo json_encode(['ok'=>false, 'error'=>$e->getMessage()]);
}
