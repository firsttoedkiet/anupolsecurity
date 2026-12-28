<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Spatie role name for patrol staff
    |--------------------------------------------------------------------------
    |
    | ชื่อ role ใน roles.name (และ roles.parent_id = tenant) ที่ใช้กับการมอบหมายงานสายตรวจ
    | กำหนดผ่าน PATROL_ROLE_NAME ใน .env ได้
    |
    */
    'role_name' => env('PATROL_ROLE_NAME', 'Patrol'),
    'additional_roles' => array_filter(array_map('trim', explode(',', (string) env('PATROL_ADDITIONAL_ROLES', '')))),

    /*
    |--------------------------------------------------------------------------
    | จำนวนแถวต่อหน้า (รายการงานสายตรวจ / มอบหมายไซต์)
    |--------------------------------------------------------------------------
    */
    'list_per_page' => max(1, (int) env('PATROL_LIST_PER_PAGE', 10)),

    /*
    |--------------------------------------------------------------------------
    | มือถือสายตรวจ: บังคับไซต์ตามมอบหมาย + geofence (ค่าเริ่มต้นเมื่อยังไม่มีใน settings)
    | false = ยืดหยุ่น: ยังต้องมี assignment วันนี้ แต่เลือกไซต์หลักใดก็ได้ใน tenant และไม่ enforce รัศมี
    |--------------------------------------------------------------------------
    */
    'strict_main_site' => filter_var(env('PATROL_STRICT_MAIN_SITE', true), FILTER_VALIDATE_BOOLEAN),

];
