<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory, AuditableChanges, Voidable;
    protected $fillable=[
        'title',
        'date',
        'amount',
        'attachment',
        'notes',
        'parent_id',
    ];
}
