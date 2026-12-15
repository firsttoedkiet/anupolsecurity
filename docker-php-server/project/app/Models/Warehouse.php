<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type',
        'address',
        'is_active',
        'parent_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static $types = [
        'center' => 'ศูนย์กลาง',
        'client_site' => 'Site ลูกค้า',
    ];

    public static function forDropdown(?int $parentId = null)
    {
        $pid = $parentId ?? (function_exists('parentId') ? parentId() : 0);
        return static::where('parent_id', $pid)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id')
            ->toArray();
    }

    public static function generateCode(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        return 'WH-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function stockItems()
    {
        return $this->hasMany(StockItem::class);
    }
}
