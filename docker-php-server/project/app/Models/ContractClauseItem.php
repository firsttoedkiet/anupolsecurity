<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractClauseItem extends Model
{
    protected $table = 'contract_clause_items';

    protected $fillable = [
        'contract_setting_id',
        'sort_order',
        'title',
        'content',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function contractSetting()
    {
        return $this->belongsTo(ContractSetting::class);
    }
}
