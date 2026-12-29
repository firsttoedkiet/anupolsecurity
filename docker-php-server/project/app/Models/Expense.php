<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory, AuditableChanges, Voidable, RecordsApprovalDecisions;
    protected $fillable=[
        'title',
        'account_type',
        'date',
        'amount',
        'attachment',
        'notes',
        'parent_id',
        'created_by',
        'approval_status',
        'approved_by',
        'approved_at',
        'reject_reason',
    ];
}
