<?php

return [
    'uniform_return_min_months' => (int) env('WAREHOUSE_UNIFORM_RETURN_MIN_MONTHS', 0),
    'uniform_refund_rate' => 0.5,
    'second_hand_price_rate' => 0.5,
    'requisition_allow_blank_signatures' => true,
    'requisition_notify_line' => false,
    'default_aging_idle_days' => 90,
];
