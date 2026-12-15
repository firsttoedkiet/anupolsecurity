<?php

/**
 * สัญญา (Contract) — ไฟล์แนบ
 *
 * Laravel rule `max` สำหรับไฟล์ = กิโลไบต์ (KB)
 */
$fromEnv = (int) env('CONTRACT_ATTACHMENTS_MAX_KB', 30720);

return [
    // ต่อไฟล์ — ค่าเริ่มต้น 30 MB (30720 KB); ปรับใน .env ได้
    'attachments_max_kb' => max(1024, min(102400, $fromEnv)),
];
