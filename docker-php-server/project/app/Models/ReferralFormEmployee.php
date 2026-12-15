<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralFormEmployee extends Model
{
    protected $fillable = [
        'referral_form_id',
        'line_no',
        'employee_user_id',
        'full_name',
        'position',
        'remark',
        'phone',
    ];

    public function referralForm(): BelongsTo
    {
        return $this->belongsTo(ReferralForm::class, 'referral_form_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }
}
