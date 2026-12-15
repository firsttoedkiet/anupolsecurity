<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralFormContact extends Model
{
    protected $fillable = [
        'referral_form_id',
        'line_no',
        'contact_name',
        'contact_phone',
    ];

    public function referralForm(): BelongsTo
    {
        return $this->belongsTo(ReferralForm::class, 'referral_form_id');
    }
}
