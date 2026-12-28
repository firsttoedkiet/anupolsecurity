<?php

return [
    'uniform_return_min_months' => (int) env('WAREHOUSE_UNIFORM_RETURN_MIN_MONTHS', 0),
    'uniform_refund_rate' => 0.5,
    'second_hand_price_rate' => 0.5,
    'requisition_allow_blank_signatures' => true,
    'requisition_notify_line' => false,
    'default_aging_idle_days' => 90,
    // งานที่ไม่มีใน Draw.io ของลูกค้า ปิดไว้เป็นค่าเริ่มต้น รายการที่ค้างอยู่ยังทำต่อจนจบได้
    'emergency_po_enabled' => (bool) env('WAREHOUSE_EMERGENCY_PO_ENABLED', false),
    'asset_transfer_enabled' => (bool) env('WAREHOUSE_ASSET_TRANSFER_ENABLED', false),
];
