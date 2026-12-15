<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Withholding tax rate on purchases for display default (ภงด.53 — typical 3%)
    |--------------------------------------------------------------------------
    */
    'wht_rate' => (float) env('PURCHASE_WHT_RATE', 0.03),
];
