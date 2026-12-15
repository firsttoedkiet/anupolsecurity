<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitAssetRegister extends Model
{
    protected $fillable = [
        'parent_id',
        'company_name',
        'unit_name',
        'check_date',
        'inspector_name',
        'images',
    ];

    protected $casts = [
        'check_date' => 'date',
        'images' => 'array',
    ];

    /**
     * @return HasMany<UnitAssetRegisterLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(UnitAssetRegisterLine::class, 'unit_asset_register_id')
            ->orderBy('line_no');
    }
}
