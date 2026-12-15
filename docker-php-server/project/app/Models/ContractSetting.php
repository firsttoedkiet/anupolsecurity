<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractSetting extends Model
{
    protected $table = 'contract_settings';

    protected $fillable = [
        'parent_id',
        'name',
        'contract_clause_2_1',
        'contract_clause_2_2',
        'contract_clause_2_3',
        'contract_clause_2_4',
        'contract_clause_2_5',
        'contract_clause3_transfer',
        'contract_clause_closing',
        'contract',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function clauseItems()
    {
        return $this->hasMany(ContractClauseItem::class)->orderBy('sort_order');
    }
}
