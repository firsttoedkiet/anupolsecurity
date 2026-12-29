<?php

return [
    'uniform_return_min_months' => (int) env('WAREHOUSE_UNIFORM_RETURN_MIN_MONTHS', 0),
    'uniform_refund_rate' => 0.5,
    'second_hand_price_rate' => 0.5,
    'requisition_allow_blank_signatures' => true,
    'requisition_notify_line' => false,
    'default_aging_idle_days' => 90,
    // เกณฑ์ตรวจรับ WH-01.2 และ WH-07.2 ต้องใช้สองงานนี้ ปิดแล้วสร้างรายการใหม่ไม่ได้ แต่รายการที่ค้างอยู่ทำต่อจนจบได้
    'emergency_po_enabled' => (bool) env('WAREHOUSE_EMERGENCY_PO_ENABLED', true),
    'asset_transfer_enabled' => (bool) env('WAREHOUSE_ASSET_TRANSFER_ENABLED', true),
];
