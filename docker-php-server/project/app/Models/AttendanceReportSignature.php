<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceReportSignature extends Model
{
    protected $fillable = [
        'inspection_date',
        'date_from',
        'date_to',
        'client_id',
        'guard_id',
        'signed_attachment',
        'signatory_signature',
        'original_filename',
        'parent_id',
        'uploaded_by',
    ];

    protected $casts = [
        'inspection_date' => 'date',
        'date_from' => 'date',
        'date_to' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
