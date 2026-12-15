<?php

return [
    'expiry_reminder_days_before' => (int) env('TRAINING_EXPIRY_REMINDER_DAYS', 7),

    /** เนื้อหาหลักสูตร: อัปโหลด PDF/รูป (วิดีโอใช้ external_url) */
    'content_storage_disk' => env('TRAINING_CONTENT_DISK', 'local'),
    'content_path' => env('TRAINING_CONTENT_PATH', 'training/contents'),
    'content_max_kb' => (int) env('TRAINING_CONTENT_MAX_KB', 10240),

    /**
     * คีย์หมวดหมู่การอบรม (เก็บใน training_courses.category)
     * แปลภาษาใช้คีย์ training_categories.{key} ใน lang/json
     */
    'category_keys' => [
        'safety',
        'hr',
        'it',
        'compliance',
        'operations',
        'other',
    ],
];
