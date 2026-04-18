<?php
// printer_yonetimi.php - Printer yönetimi
require_once 'db.php';

// Logo yükleme dizini
$uploadDir = 'uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Sipariş Sistemi - Printer Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header {
            background-color: #dc3545;
            color: white;
            padding: 15px 0;
            text-align: center;
            margin-bottom: 20px;
        }
        .preview-container {
            border: 1px dashed #ccc;
            padding: 20px;
            min-height: 400px;
            background-color: white;
        }
        .logo-preview {
            max-width: 200px;
            max-height: 100px;
            margin-bottom: 15px;
        }
        .settings-card {
            margin-bottom: 20px;
        }
        .receipt-item {
            padding: 5px 0;
            border-bottom: 1px dotted #eee;
        }
        .receipt-total {
            font-weight: bold;
            border-top: 2px dashed #000;
            padding-top: 10px;
            margin-top: 10px;
        }
        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1>Printer Yönetimi</h1>
                <div>
                    <a href="index.php" class="btn btn-light me-2">
                        <i class="fas fa-home me-2"></i>Masalara Dön
                    </a>
                    <a href="menu_yonetimi.php" class="btn btn-light">
                        <i class="fas fa-utensils me-2"></i>Menü Yönetimi
                    </a>
                </div>
            </div>
        </div>
    </div>
<div class="card settings-card">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Yazıcı Ayarları</h5>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <label for="printerName" class="form-label">Yazıcı Adı</label>
            <input type="text" class="form-control" id="printerName" value="Epson_TM-m30II">
            <div class="form-text">Windows için: Yazıcı paylaşım adı. Linux için: /dev/usb/lp0</div>
        </div>
        <div class="mb-3">
            <label for="printerIp" class="form-label">Yazıcı IP Adresi (WiFi için)</label>
            <input type="text" class="form-control" id="printerIp" placeholder="192.168.1.100">
            <div class="form-text">WiFi bağlantılı yazıcılar için IP adresini girin</div>
        </div>
        <div class="mb-3">
            <label for="printerPort" class="form-label">Port</label>
            <input type="number" class="form-control" id="printerPort" value="9100" min="1" max="65535">
            <div class="form-text">ESC/POS yazıcılar için genellikle 9100</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Yazdırma Modu</label>
            <select class="form-select" id="printMode">
                <option value="browser">Tarayıcı Yazdırma (Varsayılan)</option>
                <option value="direct">Doğrudan Yazıcıya Gönder</option>
            </select>
        </div>
        <div class="mb-3">
            <button class="btn btn-info me-2" id="testConnection">
                <i class="fas fa-wifi me-2"></i>Bağlantıyı Test Et
            </button>
            <button class="btn btn-success" id="savePrinterSettings">
                <i class="fas fa-save me-2"></i>Yazıcı Ayarlarını Kaydet
            </button>
        </div>
    </div>
</div>
    <div class="container">
        <div class="loading" id="loading">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
            <p class="mt-2">İşlem yapılıyor, lütfen bekleyin...</p>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card settings-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-image me-2"></i>Logo Ayarları</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="logoUpload" class="form-label">Logo Yükle</label>
                            <input class="form-control" type="file" id="logoUpload" accept="image/*">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Logo Hizalaması</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="logoAlignment" id="logoLeft" value="left" autocomplete="off">
                                <label class="btn btn-outline-primary" for="logoLeft"><i class="fas fa-align-left"></i></label>

                                <input type="radio" class="btn-check" name="logoAlignment" id="logoCenter" value="center" autocomplete="off" checked>
                                <label class="btn btn-outline-primary" for="logoCenter"><i class="fas fa-align-center"></i></label>

                                <input type="radio" class="btn-check" name="logoAlignment" id="logoRight" value="right" autocomplete="off">
                                <label class="btn btn-outline-primary" for="logoRight"><i class="fas fa-align-right"></i></label>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="logoWidth" class="form-label">Logo Genişliği (px)</label>
                                <input type="number" class="form-control" id="logoWidth" min="50" max="500" value="200">
                            </div>
                            <div class="col-md-6">
                                <label for="logoHeight" class="form-label">Logo Yüksekliği (px)</label>
                                <input type="number" class="form-control" id="logoHeight" min="50" max="500" value="100">
                            </div>
                        </div>
                        <button class="btn btn-success" id="saveLogo">
                            <i class="fas fa-save me-2"></i>Logo Ayarlarını Kaydet
                        </button>
                    </div>
                </div>

                <div class="card settings-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Fiş Ayarları</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="companyName" class="form-label">İşletme Adı</label>
                            <input type="text" class="form-control" id="companyName">
                        </div>
                        <div class="mb-3">
                            <label for="companyAddress" class="form-label">Adres</label>
                            <textarea class="form-control" id="companyAddress" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="companyPhone" class="form-label">Telefon</label>
                            <input type="text" class="form-control" id="companyPhone">
                        </div>
                        <div class="mb-3">
                            <label for="footerText" class="form-label">Alt Bilgi Metni</label>
                            <textarea class="form-control" id="footerText" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fiş Genişliği</label>
                            <select class="form-select" id="receiptWidth">
                                <option value="58">58mm (Standart)</option>
                                <option value="80">80mm (Geniş)</option>
                            </select>
                        </div>
                        <button class="btn btn-success" id="saveReceiptSettings">
                            <i class="fas fa-save me-2"></i>Fiş Ayarlarını Kaydet
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-print me-2"></i>Fiş Önizleme</h5>
                    </div>
                    <div class="card-body">
                        <div class="preview-container" id="receiptPreview">
                            <div class="text-center">
                                <img src="/placeholder.svg" id="previewLogo" class="logo-preview d-none">
                                <h4 id="previewCompanyName">Restaurant Adı</h4>
                                <p id="previewAddress">Örnek Mah. Örnek Cad. No:123</p>
                                <p id="previewPhone">0 (212) 345 67 89</p>
                                <hr>
                                <p>Fiş No: #12345<br>Tarih: <?php echo date("d.m.Y H:i"); ?></p>
                                <hr>
                            </div>
                            
                            <div class="receipt-items">
                                <div class="receipt-item d-flex justify-content-between">
                                    <span>2x Mercimek Çorbası</span>
                                    <span>50.00₺</span>
                                </div>
                                <div class="receipt-item d-flex justify-content-between">
                                    <span>1x Kebap</span>
                                    <span>120.00₺</span>
                                </div>
                                <div class="receipt-item d-flex justify-content-between">
                                    <span>2x Ayran</span>
                                    <span>30.00₺</span>
                                </div>
                                <div class="receipt-item d-flex justify-content-between">
                                    <span>1x Baklava</span>
                                    <span>60.00₺</span>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="receipt-total d-flex justify-content-between">
                                <span>TOPLAM:</span>
                                <span>260.00₺</span>
                            </div>
                            
                            <div class="text-center mt-3">
                                <hr>
                                <p id="previewFooter">Teşekkür Ederiz, Yine Bekleriz!</p>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 mt-3">
                            <button class="btn btn-primary" id="testPrint">
                                <i class="fas fa-print me-2"></i>Test Yazdır
                            </button>
                            <a href="Print.php?test=true" target="_blank" class="btn btn-info">
                                <i class="fas fa-external-link-alt me-2"></i>Print.php'yi Görüntüle
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
	// Yazıcı ayarlarını kaydet
document.getElementById('savePrinterSettings').addEventListener('click', savePrinterSettings);

function savePrinterSettings() {
    const printerName = document.getElementById('printerName').value;
    const printerIp = document.getElementById('printerIp').value;
    const printerPort = document.getElementById('printerPort').value;
    const printMode = document.getElementById('printMode').value;
    
    showLoading(true);
    
    fetch('save_printer_settings.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            printer_name: printerName,
            printer_ip: printerIp,
            printer_port: printerPort,
            print_mode: printMode
        })
    })
    .then(response => {
        // Önce response'u text olarak al, sonra JSON'a çevir
        return response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error('Geçersiz JSON yanıtı: ' + text);
            }
        });
    })
    .then(data => {
        if (data.success) {
            alert('Yazıcı ayarları başarıyla kaydedildi!');
        } else {
            alert('Yazıcı ayarları kaydedilirken hata oluştu: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Hata:', error);
        alert('Yazıcı ayarları kaydedilirken bir hata oluştu: ' + error.message);
    })
    .finally(() => {
        showLoading(false);
    });
}

        // Global değişkenler
        let currentLogoPath = '';
        let printerSettings = {};

        // Sayfa yüklendiğinde
        document.addEventListener('DOMContentLoaded', function() {
            // Ayarları yükle
            loadSettings();
            
            // Event listener'ları ekle
            document.getElementById('logoUpload').addEventListener('change', handleLogoUpload);
            document.getElementById('saveLogo').addEventListener('click', saveLogoSettings);
            document.getElementById('saveReceiptSettings').addEventListener('click', saveReceiptSettings);
            document.getElementById('testPrint').addEventListener('click', testPrint);
            document.getElementById('testConnection').addEventListener('click', testConnection);
            
            // Ayarlar değiştiğinde önizlemeyi güncelle
            document.getElementById('companyName').addEventListener('input', updatePreview);
            document.getElementById('companyAddress').addEventListener('input', updatePreview);
            document.getElementById('companyPhone').addEventListener('input', updatePreview);
            document.getElementById('footerText').addEventListener('input', updatePreview);
            document.getElementById('receiptWidth').addEventListener('change', updatePreview);
            document.getElementById('logoWidth').addEventListener('input', updatePreview);
            document.getElementById('logoHeight').addEventListener('input', updatePreview);
            
            // Logo hizalama değiştiğinde
            document.querySelectorAll('input[name="logoAlignment"]').forEach(radio => {
                radio.addEventListener('change', updatePreview);
            });
        });

        // Ayarları yükle
        function loadSettings() {
            showLoading(true);
            
            fetch('db.php?action=get_printer_settings')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        printerSettings = data.settings;
                        
                        // Form alanlarını doldur
                        document.getElementById('companyName').value = printerSettings.company_name || '';
                        document.getElementById('companyAddress').value = printerSettings.company_address || '';
                        document.getElementById('companyPhone').value = printerSettings.company_phone || '';
                        document.getElementById('footerText').value = printerSettings.footer_text || '';
                        document.getElementById('receiptWidth').value = printerSettings.receipt_width || 58;
                        document.getElementById('logoWidth').value = printerSettings.logo_width || 200;
                        document.getElementById('logoHeight').value = printerSettings.logo_height || 100;
                        
                        // Yazıcı IP ve port ayarlarını yükle
                        document.getElementById('printerName').value = printerSettings.printer_name || 'Epson_TM-m30II';
                        document.getElementById('printerIp').value = printerSettings.printer_ip || '';
                        document.getElementById('printerPort').value = printerSettings.printer_port || '9100';
                        document.getElementById('printMode').value = printerSettings.print_mode || 'browser';
                        
                        // Logoyu yükle
                        if (printerSettings.logo_path) {
                            currentLogoPath = printerSettings.logo_path;
                            const previewLogo = document.getElementById('previewLogo');
                            previewLogo.src = printerSettings.logo_path;
                            previewLogo.style.width = (printerSettings.logo_width || 200) + 'px';
                            previewLogo.style.height = (printerSettings.logo_height || 100) + 'px';
                            previewLogo.classList.remove('d-none');
                        }
                        
                        // Önizlemeyi güncelle
                        updatePreview();
                    } else {
                        alert('Ayarlar yüklenirken hata oluştu: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Hata:', error);
                    alert('Ayarlar yüklenirken bir hata oluştu.');
                })
                .finally(() => {
                    showLoading(false);
                });
        }

        // Logo yükleme işlemi
        function handleLogoUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            
            showLoading(true);
            
            const formData = new FormData();
            formData.append('logo', file);
            
            fetch('db.php?action=upload_logo', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentLogoPath = data.logo_path;
                    const previewLogo = document.getElementById('previewLogo');
                    previewLogo.src = data.logo_path;
                    
                    // Logo boyutlarını güncelle
                    const logoWidth = document.getElementById('logoWidth').value;
                    const logoHeight = document.getElementById('logoHeight').value;
                    previewLogo.style.width = logoWidth + 'px';
                    previewLogo.style.height = logoHeight + 'px';
                    
                    previewLogo.classList.remove('d-none');
                    updateLogoAlignment();
                    
                    alert('Logo başarıyla yüklendi! Şimdi "Logo Ayarlarını Kaydet" butonuna tıklayarak kaydedin.');
                } else {
                    alert('Logo yüklenirken hata oluştu: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Hata:', error);
                alert('Logo yüklenirken bir hata oluştu.');
            })
            .finally(() => {
                showLoading(false);
            });
        }

        // Logo hizalamasını güncelle
        function updateLogoAlignment() {
            const previewLogo = document.getElementById('previewLogo');
            const alignment = document.querySelector('input[name="logoAlignment"]:checked').value;
            
            // Logo konteynerını bul
            const logoContainer = previewLogo.parentElement;
            
            // Önce tüm hizalama class'larını kaldır
            logoContainer.classList.remove('text-start', 'text-center', 'text-end');
            
            // Yeni hizalamayı ekle
            if (alignment === 'left') {
                logoContainer.classList.add('text-start');
            } else if (alignment === 'center') {
                logoContainer.classList.add('text-center');
            } else if (alignment === 'right') {
                logoContainer.classList.add('text-end');
            }
        }

        // Önizlemeyi güncelle
        function updatePreview() {
            // Şirket bilgilerini güncelle
            document.getElementById('previewCompanyName').textContent = document.getElementById('companyName').value;
            document.getElementById('previewAddress').textContent = document.getElementById('companyAddress').value;
            document.getElementById('previewPhone').textContent = document.getElementById('companyPhone').value;
            document.getElementById('previewFooter').textContent = document.getElementById('footerText').value;
            
            // Logo boyutlarını güncelle
            const logoWidth = document.getElementById('logoWidth').value;
            const logoHeight = document.getElementById('logoHeight').value;
            const previewLogo = document.getElementById('previewLogo');
            
            if (previewLogo && !previewLogo.classList.contains('d-none')) {
                previewLogo.style.width = logoWidth + 'px';
                previewLogo.style.height = logoHeight + 'px';
            }
            
            // Logo hizalamasını güncelle
            updateLogoAlignment();
            
            // Fiş genişliğini güncelle
            const width = document.getElementById('receiptWidth').value;
            document.getElementById('receiptPreview').style.width = width + 'mm';
        }

        // Logo ayarlarını kaydet
        function saveLogoSettings() {
            const logoAlignment = document.querySelector('input[name="logoAlignment"]:checked').value;
            const logoWidth = document.getElementById('logoWidth').value;
            const logoHeight = document.getElementById('logoHeight').value;
            
            if (!currentLogoPath) {
                alert('Lütfen önce bir logo yükleyin.');
                return;
            }
            
            saveSettings({
                logo_alignment: logoAlignment,
                logo_path: currentLogoPath,
                logo_width: logoWidth,
                logo_height: logoHeight
            });
        }

        // Fiş ayarlarını kaydet
        function saveReceiptSettings() {
            const logoAlignment = document.querySelector('input[name="logoAlignment"]:checked').value;
            const logoWidth = document.getElementById('logoWidth').value;
            const logoHeight = document.getElementById('logoHeight').value;
            
            const settings = {
                company_name: document.getElementById('companyName').value,
                company_address: document.getElementById('companyAddress').value,
                company_phone: document.getElementById('companyPhone').value,
                footer_text: document.getElementById('footerText').value,
                receipt_width: document.getElementById('receiptWidth').value,
                logo_alignment: logoAlignment,
                logo_width: logoWidth,
                logo_height: logoHeight
            };
            
            if (currentLogoPath) {
                settings.logo_path = currentLogoPath;
            }
            
            saveSettings(settings);
        }
async function saveSettings(settings) {
    try {
        console.log('Saving settings:', settings);
        
        const response = await fetch('db.php?action=save_printer_settings', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(settings)
        });
        
        // HTTP hatası kontrolü
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('Save result:', result);
        
        if (result.success) {
            showNotification('Ayarlar başarıyla kaydedildi!', 'success');
            return true;
        } else {
            throw new Error(result.error || 'Bilinmeyen hata');
        }
    } catch (error) {
        console.error('Save settings error:', error);
        showNotification('Ayarlar kaydedilirken hata oluştu: ' + error.message, 'error');
        return false;
    }
}
        // Test yazdırma
        function testPrint() {
            // Print.php'yi yeni pencerede aç (büyük P ile)
            const printWindow = window.open('Print.php?test=true', '_blank');
            
            // Pencere açılamazsa hata mesajı göster
            if (!printWindow || printWindow.closed || typeof printWindow.closed == 'undefined') {
                alert('Yazdırma penceresi açılamadı. Lütfen pop-up engelleyicinizi kontrol edin.');
            }
        }

        // Bağlantıyı test et
        function testConnection() {
            const printerIp = document.getElementById('printerIp').value;
            const printerPort = document.getElementById('printerPort').value;
            
            if (!printerIp) {
                alert('Lütfen yazıcı IP adresini girin.');
                return;
            }
            
            showLoading(true);
            
            fetch('Print.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'test_connection',
                    printer_ip: printerIp,
                    printer_port: printerPort
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Yazıcı bağlantısı başarılı! ✅');
                } else {
                    alert('Yazıcı bağlantısı başarısız: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Hata:', error);
                alert('Bağlantı testi sırasında bir hata oluştu.');
            })
            .finally(() => {
                showLoading(false);
            });
        }

        // Yükleme göster/gizle
        function showLoading(show) {
            document.getElementById('loading').style.display = show ? 'block' : 'none';
        }
    </script>

<script>
// Basit bildirim yardımcıları (toast benzeri)
(function(){
  if (!window.showNotification) {
    const containerId = 'toast-container';
    function ensureContainer(){
      let c = document.getElementById(containerId);
      if (!c) {
        c = document.createElement('div');
        c.id = containerId;
        c.style.position = 'fixed';
        c.style.top = '16px';
        c.style.right = '16px';
        c.style.zIndex = '9999';
        c.style.display = 'flex';
        c.style.flexDirection = 'column';
        c.style.gap = '8px';
        document.body.appendChild(c);
      }
      return c;
    }
    window.showNotification = function(type, message, timeoutMs){
      const c = ensureContainer();
      const card = document.createElement('div');
      card.setAttribute('role','status');
      card.style.minWidth = '260px';
      card.style.maxWidth = '380px';
      card.style.padding = '12px 14px';
      card.style.borderRadius = '10px';
      card.style.boxShadow = '0 6px 20px rgba(0,0,0,.12)';
      card.style.background = type === 'error' ? '#fee2e2' : (type === 'warning' ? '#fef9c3' : '#ecfeff');
      card.style.border = '1px solid rgba(0,0,0,.08)';
      card.style.fontFamily = 'system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif';
      card.style.fontSize = '14px';
      card.style.color = '#111827';
      card.textContent = message || (type === 'error' ? 'Bir hata oluştu.' : 'İşlem tamamlandı.');
      c.appendChild(card);
      const t = typeof timeoutMs === 'number' ? timeoutMs : (type === 'error' ? 6000 : 3000);
      setTimeout(()=>{
        card.style.transition = 'opacity .25s ease, transform .25s ease';
        card.style.opacity = '0';
        card.style.transform = 'translateY(-6px)';
        setTimeout(()=> card.remove(), 260);
      }, Math.max(900, t));
    };
    window.notifySuccess = (msg, ms)=>window.showNotification('success', msg, ms);
    window.notifyError = (msg, ms)=>window.showNotification('error', msg, ms);
    window.notifyWarn = (msg, ms)=>window.showNotification('warning', msg, ms);
  }
})();
</script>

</body>
</html>
