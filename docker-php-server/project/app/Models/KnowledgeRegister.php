<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeRegister extends Model
{
    protected $fillable = [
        'parent_id',
        'review_number',
        'year',
        'prepared_by_name',
        'prepared_by_position',
        'approved_by_name',
        'approved_by_position',
        'prepared_by_signature',
        'approved_by_signature',
        'rows',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'rows' => 'array',
    ];
}
