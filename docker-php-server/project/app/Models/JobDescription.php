<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobDescription extends Model
{
    protected $fillable = [
        'position',
        'superior',
        'subordinates',
        'responsibilities',
        'qualifications',
        'essential_abilities',
        'prepared_by_name',
        'reviewed_by_name',
        'approved_by_name',
        'acknowledged_by_name',
        'prepared_signature',
        'reviewed_signature',
        'approved_signature',
        'acknowledged_signature',
        'parent_id',
    ];

    protected $casts = [
        'responsibilities' => 'array',
        'qualifications' => 'array',
        'essential_abilities' => 'array',
    ];

    public function signatures()
    {
        return $this->hasMany(JobDescriptionSignature::class);
    }
}
