<?php

return [
    // Default batas "hampir expired" (hari); nilai aktif = Pengaturan Umum setting('expiry_alert_days').
    'expiry_alert_days' => (int) env('INVENTORY_EXPIRY_ALERT_DAYS', 30),

    // Default tarif PPN (%); nilai aktif = Pengaturan Umum setting('tax_rate').
    'tax_rate' => (string) env('INVENTORY_TAX_RATE', '11'),
];
