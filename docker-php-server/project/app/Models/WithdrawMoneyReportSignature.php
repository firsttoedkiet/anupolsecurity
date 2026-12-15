<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawMoneyReportSignature extends Model
{
    protected $table = 'withdraw_money_report_signatures';

    public const TYPE_DEFAULT = 'default';
    public const TYPE_CASH = 'cash';

    protected $fillable = [
        'parent_id',
        'report_type',
        'guard_id',
        'tier',
        'status',
        'start_date',
        'end_date',
        'signed_attachment',
        'signatory_signature',
        'original_filename',
        'uploaded_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_id');
    }
}
