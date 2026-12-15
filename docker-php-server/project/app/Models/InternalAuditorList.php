<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternalAuditorList extends Model
{
    protected $fillable = [
        'parent_id',
        'prepared_by',
        'approved_by',
        'document_date',
        'auditors',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'document_date' => 'date',
        'auditors' => 'array',
    ];
}
