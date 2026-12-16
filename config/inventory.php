<?php

return [
    // Batas "hampir expired" (hari) untuk Monitoring Expired & alert. Fase 6 memindahkannya ke tabel settings.
    'expiry_alert_days' => (int) env('INVENTORY_EXPIRY_ALERT_DAYS', 30),

    // Tarif PPN (%) untuk PO & SO. Fase 6 memindahkannya ke tabel settings.
    'tax_rate' => (string) env('INVENTORY_TAX_RATE', '11'),
];
