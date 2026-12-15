<?php

return [
    'index_per_page' => max(1, min(100, (int) env('CLIENT_INDEX_PER_PAGE', 15))),
    /** จำนวนแถวสูงสุดต่อชีตเวลาส่งออก Excel พอร์ทัลลูกค้า (รายละเอียดไซต์) */
    'portal_export_per_page' => max(1, min(50000, (int) env('CLIENT_PORTAL_EXPORT_PER_PAGE', 50000))),
];
