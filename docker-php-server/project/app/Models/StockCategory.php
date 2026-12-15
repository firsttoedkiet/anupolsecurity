<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_en',
        'description',
        'sort_order',
        'show_size',
        'parent_id',
    ];

    protected $casts = [
        'show_size' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function stockItems()
    {
        return $this->hasMany(StockItem::class, 'category_id');
    }

    public static function forDropdown(?int $parentId = null)
    {
        $pid = $parentId ?? (function_exists('parentId') ? parentId() : 0);
        $query = static::where('parent_id', 0)->orWhere('parent_id', $pid)->orderBy('sort_order')->orderBy('name');

        return $query->get()->pluck('name', 'id')->toArray();
    }
}
