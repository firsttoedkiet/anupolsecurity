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
        'equipment_scope',
        'parent_id',
    ];

    protected $casts = [
        'show_size' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static array $equipmentScopes = [
        'personal' => 'อุปกรณ์ประจำตัว',
        'site' => 'อุปกรณ์หน้างาน',
        'both' => 'ใช้ได้ทั้งสองแบบ',
    ];

    public function stockItems()
    {
        return $this->hasMany(StockItem::class, 'category_id');
    }

    /** หมวดหมู่กลางของระบบและของบริษัทนี้ */
    public function scopeForCompany($query, int $parentId)
    {
        return $query->whereIn('parent_id', [0, $parentId]);
    }

    /** เทียบในโค้ดแทน SQL เพราะ collation ของฐานข้อมูลอาจมองข้ามวรรณยุกต์ไทย */
    public static function nameTaken(string $name, int $parentId, ?int $exceptId = null): bool
    {
        return static::forCompany($parentId)
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->pluck('name')
            ->contains(fn ($existing) => mb_strtolower(trim((string) $existing)) === mb_strtolower(trim($name)));
    }

    public static function forDropdown(?int $parentId = null)
    {
        $pid = $parentId ?? (function_exists('parentId') ? parentId() : 0);
        $query = static::forCompany((int) $pid)->orderBy('sort_order')->orderBy('name');

        return $query->get()->pluck('name', 'id')->toArray();
    }
}
