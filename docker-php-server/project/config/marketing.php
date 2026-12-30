<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CRM Pipeline & Follow-up Alert Thresholds (MK-07)
    |--------------------------------------------------------------------------
    */
    'stale_deal_days' => (int) env('MARKETING_STALE_DEAL_DAYS', 14),
    // ยอดรวมสุทธิที่เกินจำนวนนี้ต้องส่งผู้บริหารอนุมัติ 0 = ส่งผู้บริหารทุกใบ (ข้อ #15)
    'quotation_executive_threshold' => (float) env('MARKETING_QUOTATION_EXEC_THRESHOLD', 0),
    // แจ้งเตือนก่อนครบรอบช่วงจัดงานของลูกค้าเดิมกี่วัน (ข้อ #20)
    'event_reminder_days' => (int) env('MARKETING_EVENT_REMINDER_DAYS', 30),
    'expiring_contract_days' => (int) env('MARKETING_EXPIRING_CONTRACT_DAYS', 90),
    'win_rate_formula' => env('MARKETING_WIN_RATE_FORMULA', 'won_over_closed'),

    /*
    |--------------------------------------------------------------------------
    | Billing Dashboard Highlights (MK-04)
    |--------------------------------------------------------------------------
    */
    'billing_highlight_days' => [1, 2, 3, 4, 5, 15, 18, 25, 26, 27, 28, 29, 30, 31],

    /*
    |--------------------------------------------------------------------------
    | Website Lead Anti-Spam & Throttling (MK-11)
    |--------------------------------------------------------------------------
    */
    'lead_throttle_per_10min' => (int) env('MARKETING_LEAD_THROTTLE_PER_10MIN', 5),
    'honeypot_field' => 'website_url_hp',

    /*
    |--------------------------------------------------------------------------
    | Contract Addendum & Rate Adjustments (MK-08 / Batch 3)
    |--------------------------------------------------------------------------
    */
    'addendum_billing_mode' => env('MARKETING_ADDENDUM_BILLING_MODE', 'full_next_month'),

    /*
    |--------------------------------------------------------------------------
    | Report Exports & Print Typography (MK-09, MK-10 / Batch 3)
    |--------------------------------------------------------------------------
    */
    'export_formats' => ['pdf', 'excel'],
    'print_font_family' => env('MARKETING_PRINT_FONT_FAMILY', 'TH Sarabun New'),
    'print_font_size_pt' => (int) env('MARKETING_PRINT_FONT_SIZE_PT', 16),
];
