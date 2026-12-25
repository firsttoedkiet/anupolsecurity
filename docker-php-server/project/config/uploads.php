<?php

/**
 * TOR SYS-12: เพดานอัปโหลดรวม + ตัวสแกนมัลแวร์ (ClamAV) ตั้งค่าได้กลางที่เดียว
 */
return [
    // KB — เพดาน policy ระดับแอป (ยังถูกจำกัดด้วย upload_max_filesize/post_max_size ของ php ด้วย)
    'max_upload_kb' => (int) env('UPLOAD_MAX_KB', 5120),
    'max_document_kb' => (int) env('UPLOAD_MAX_DOCUMENT_KB', 10240),
    'max_image_kb' => (int) env('UPLOAD_MAX_IMAGE_KB', 2048),
    // เทมเพลตเอกสาร (docx/pdf ขนาดใหญ่) — เพดานสูงพิเศษที่ยังมีขอบเขต
    'max_large_kb' => (int) env('UPLOAD_MAX_LARGE_KB', 20480),

    // ลิงก์ดาวน์โหลดไฟล์อ่อนไหว (signed URL) — นาที ตาม TOR SYS-12
    'signed_url_minutes' => (int) env('SIGNED_URL_MINUTES', 15),

    'scan' => [
        // ปิดไว้ก่อน — เปิดเมื่อ deploy มี container clamav (docker-compose clamav + clamav-daemon)
        'enabled' => filter_var(env('CLAMAV_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'host' => env('CLAMAV_HOST', 'clamav'),
        'port' => (int) env('CLAMAV_PORT', 3310),
        'timeout_seconds' => (int) env('CLAMAV_TIMEOUT', 10),
        // true = ปฏิเสธไฟล์เมื่อ scan service ใช้ไม่ได้ (fail-closed); ค่าเริ่มต้น fail-open พร้อม log
        'fail_closed' => filter_var(env('CLAMAV_FAIL_CLOSED', false), FILTER_VALIDATE_BOOLEAN),
    ],
];
