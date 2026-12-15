<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcceptTheDebt extends Model
{
    protected $table = 'accept_the_debts';

    protected $fillable = [
        'parent_id',
        'guard_id',
        'document_date',
        'document_no',
        'debtor_name',
        'employee_code',
        'start_date',
        'department',
        'company_name',
        'amount',
        'description',
        'incident_date',
        'attachment',
        'debtor_signature',
        'witness_writer_signature',
        'witness_signature',
        'status',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';

    protected $casts = [
        'document_date' => 'date',
        'start_date' => 'date',
        'incident_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function installments()
    {
        return $this->hasMany(AcceptTheDebtInstallment::class)->orderBy('sort_order');
    }
}
