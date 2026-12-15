<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobDescriptionSignature extends Model
{
    protected $fillable = [
        'job_description_id',
        'signed_date',
        'signed_attachment',
        'original_filename',
        'parent_id',
        'uploaded_by',
    ];

    protected $casts = [
        'signed_date' => 'date',
    ];

    public function jobDescription()
    {
        return $this->belongsTo(JobDescription::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
