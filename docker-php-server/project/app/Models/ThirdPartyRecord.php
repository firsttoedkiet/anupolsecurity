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

    use \App\Models\Concerns\LenientEncryptedAttributes;

    protected array $lenientEncrypted = ['id_card'];

    protected $casts = [
        'record_date' => 'date',
        'id_card' => 'encrypted',
    ];

    public function entries()
    {
        return $this->hasMany(ThirdPartyRecordEntry::class)->orderBy('sort_order');
    }
}
