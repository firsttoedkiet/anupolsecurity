<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniformReturnPayoutCorrection extends Model
{
    protected $fillable = [
        'parent_id',
        'uniform_return_id',
        'error_type',
        'approved_amount',
        'actual_paid_amount',
        'actual_payee',
        'remedy',
        'evidence_path',
        'recorded_by',
        'recorded_at',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'uniform_return_id' => 'integer',
        'approved_amount' => 'decimal:2',
        'actual_paid_amount' => 'decimal:2',
        'recorded_by' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public static array $errorTypes = [
        'wrong_amount' => 'จ่ายผิดยอด',
        'wrong_person' => 'จ่ายผิดคน',
        'both' => 'จ่ายผิดทั้งยอดและผู้รับ',
    ];

    public function uniformReturn()
    {
        return $this->belongsTo(UniformReturn::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
