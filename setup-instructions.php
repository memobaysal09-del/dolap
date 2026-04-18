<?php
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Print Sistemi Kurulum Talimatları</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .step { background: #f8f9fa; padding: 15px; margin: 10px 0; border-left: 4px solid #007bff; }
        .warning { background: #fff3cd; border-left-color: #ffc107; }
        .success { background: #d4edda; border-left-color: #28a745; }
        code { background: #e9ecef; padding: 2px 4px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>🖨️ Print Sistemi Kurulum Talimatları</h1>
    
    <div class="step warning">
        <h3>⚠️ Önemli Not</h3>
        <p>Bu sistem hibrit bir çözümdür. Sanal sunucunuzda sipariş verileri saklanır, yazdırma işlemi yerel ağınızda gerçekleşir.</p>
    </div>
    
    <div class="step">
        <h3>1. Sanal Sunucuda (C-Panel)</h3>
        <ul>
            <li><code>api/get-print-queue.php</code> dosyasını yükleyin</li>
            <li><code>scripts/create-print-queue.sql</code> scriptini çalıştırın</li>
            <li><code>db.php</code> dosyanızın doğru olduğundan emin olun</li>
            <li>API URL'nizi test edin: <code>https://yourdomain.com/api/get-print-queue.php</code></li>
        </ul>
    </div>
    
    <div class="step">
        <h3>2. Yerel Bilgisayarda</h3>
        <ul>
            <li><code>local-print-client.html</code> dosyasını indirin</li>
            <li>Dosyayı web tarayıcısında açın</li>
            <li>"Sanal Sunucu URL" alanına gerçek domain adresinizi girin</li>
            <li>"API Test" butonuna tıklayarak bağlantıyı test edin</li>
        </ul>
    </div>
    
    <div class="step">
        <h3>3. Yazıcı Ayarları</h3>
        <ul>
            <li>Yazıcınızın IP adresini öğrenin (genellikle 192.168.1.x)</li>
            <li>Port numarasını kontrol edin (genellikle 9100)</li>
            <li>"Test Et" butonuyla yazıcı bağlantısını kontrol edin</li>
        </ul>
    </div>
    
    <div class="step success">
        <h3>✅ Test Adımları</h3>
        <ol>
            <li>API Test butonuna tıklayın - "API bağlantısı başarılı" mesajını görmelisiniz</li>
            <li>Yazıcı Test butonuna tıklayın - "Yazıcı bağlantısı başarılı" mesajını görmelisiniz</li>
            <li>"Kuyruğu Kontrol Et" butonuna tıklayın - "0 sipariş kuyruğa alınmış" mesajını görmelisiniz</li>
            <li>Otomatik kontrol açın ve bir test siparişi verin</li>
        </ol>
    </div>
    
    <div class="step warning">
        <h3>🔧 Sorun Giderme</h3>
        <ul>
            <li><strong>ERR_CONNECTION_REFUSED:</strong> Sunucu URL'sini kontrol edin</li>
            <li><strong>CORS Hatası:</strong> API dosyasında CORS başlıkları mevcut</li>
            <li><strong>Database Error:</strong> db.php dosyasını ve veritabanı bağlantısını kontrol edin</li>
            <li><strong>Print Error:</strong> Yazıcı IP ve port ayarlarını kontrol edin</li>
        </ul>
    </div>
</body>
</html>
