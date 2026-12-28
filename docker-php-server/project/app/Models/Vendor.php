<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

use App\Models\Concerns\AuditableChanges;

class Vendor extends Model
{
    use AuditableChanges;
    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'tax_id',
        'address',
        'phone',
        'email',
        'credit_terms',
        'is_active',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeForParent(Builder $query, ?int $parentId = null): Builder
    {
        return $query->where('parent_id', $parentId ?? parentId());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function itemPrices()
    {
        return $this->hasMany(VendorItemPrice::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public static function forDropdown($parentId = null): Collection
    {
        return static::query()
            ->where('parent_id', $parentId ?? parentId())
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    public static function generateCode(int $parentId): string
    {
        $maxSeq = static::query()
            ->where('parent_id', $parentId)
            ->where('code', 'like', 'VND-%')
            ->pluck('code')
            ->map(static function ($code): int {
                return preg_match('/^VND-(\d+)$/', (string) $code, $m) ? (int) $m[1] : 0;
            })
            ->max() ?? 0;

        return 'VND-' . str_pad((string) ($maxSeq + 1), 4, '0', STR_PAD_LEFT);
    }
}
