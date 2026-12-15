<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralFormAttachment extends Model
{
    protected $fillable = [
        'referral_form_id',
        'line_no',
        'item_name',
        'quantity',
        'unit',
    ];

    public function referralForm(): BelongsTo
    {
        return $this->belongsTo(ReferralForm::class, 'referral_form_id');
    }
}
