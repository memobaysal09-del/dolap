
// Drop-in replacement for orderPrint() — adds printer_ip/printer_port to payload
function orderPrint() {
  try {
    if (!Array.isArray(currentOrder) || currentOrder.length === 0) {
      alert('Yazdırılacak sipariş yok.');
      return;
    }

    // Printer settings from inputs or PHP echo fallback
    const printerIp = (document.getElementById('printerIp')?.value || '<?php echo $printer_settings["printer_ip"] ?? ""; ?>').trim();
    const printerPort = (document.getElementById('printerPort')?.value || '<?php echo $printer_settings["printer_port"] ?? 9100; ?>');

    if (!printerIp) {
      alert('Yazıcı IP ayarı bulunamadı. Lütfen Yazıcı Ayarları bölümünden kaydedin.');
      return;
    }

    const orderData = {
      table: <?php echo (int)$table_id; ?>,
      items: currentOrder,
      total: typeof calculateTotal === 'function' ? calculateTotal() : 0,
      date: new Date().toLocaleString()
    };

    // Use Print.php (or switch to Print.order.php if preferred)
    fetch('Print.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'print_order',
        printer_ip: printerIp,
        printer_port: printerPort || 9100,
        table_id: orderData.table,
        items: orderData.items,
        total: orderData.total,
        date: orderData.date
      })
    })
    .then(async (response) => {
      const text = await response.text();
      let json;
      try { json = JSON.parse(text); } 
      catch (e) { throw new Error('Geçersiz JSON yanıtı: ' + text.slice(0, 300)); }
      if (!response.ok || json.success === false) {
        throw new Error(json?.error || ('HTTP ' + response.status));
      }
      return json;
    })
    .then((data) => {
      console.log('Order printed successfully');
      if (window.notifySuccess) notifySuccess(data.message || 'Sipariş yazıcıya gönderildi.');
    })
    .catch((err) => {
      console.error('Print failed:', err);
      if (typeof fallbackBrowserPrint === 'function') {
        fallbackBrowserPrint(orderData);
      }
      if (window.notifyError) notifyError(err.message);
      else alert('Yazdırma hatası: ' + err.message);
    });
  } catch (err) {
    console.error(err);
    alert('Beklenmeyen hata: ' + (err?.message || err));
  }
}
