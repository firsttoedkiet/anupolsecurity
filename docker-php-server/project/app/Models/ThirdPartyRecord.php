<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdPartyRecord extends Model
{
    protected $fillable = [
        'parent_id',
        'record_date',
        'title',
        'signed_attachment',
        'signatory_signature',
    ];

    protected $casts = [
        'record_date' => 'date',
    ];

    public function entries()
    {
        return $this->hasMany(ThirdPartyRecordEntry::class)->orderBy('sort_order');
    }
}
