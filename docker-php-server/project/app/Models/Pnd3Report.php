<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pnd3Report extends Model
{
    protected $table = 'pnd3_reports';

    protected $fillable = [
        'parent_id',
        'year',
        'month',
        'signed_attachment',
        'signatory_signature',
        'original_filename',
        'uploaded_by',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getMonthNameAttribute(): string
    {
        $months = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];
        return $months[$this->month] ?? '';
    }
}
