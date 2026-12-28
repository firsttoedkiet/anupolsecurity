<?php

/*
| รูป checkpoint ที่อัปจากมือถือ (TOR SYS-19): ย่อด้านยาวสุด + คุณภาพ
| กัน storage บวมและลดเวลาอ่านภาพในหน้ารายงาน — GD เท่านั้น ไม่พึ่ง library เพิ่ม
*/

return [
    'max_width' => max(640, (int) env('PHOTO_MAX_WIDTH', 1600)),
    'jpeg_quality' => min(100, max(40, (int) env('PHOTO_JPEG_QUALITY', 82))),
    'skip_under_bytes' => (int) env('PHOTO_SKIP_UNDER_BYTES', 300 * 1024),
];
