<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetTransfer extends Model
{
    public const TYPE_MOVE = 'move';
    public const TYPE_WITHDRAW = 'withdraw';
    public const TYPE_SWAP = 'swap';

    /** @var array<string, string> */
    public static array $types = [
        self::TYPE_MOVE => 'ย้ายไซต์',
        self::TYPE_WITHDRAW => 'ถอนอุปกรณ์',
        self::TYPE_SWAP => 'สับเปลี่ยน',
    ];

    protected $fillable = [
        'parent_id',
        'unit_asset_register_id',
        'transfer_type',
        'from_client_location_id',
        'to_client_location_id',
        'transfer_date',
        'reason',
        'transferred_by',
    ];

    protected $casts = [
        'transfer_date' => 'date',
    ];

    public function register(): BelongsTo
    {
        return $this->belongsTo(UnitAssetRegister::class, 'unit_asset_register_id');
    }

    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class, 'from_client_location_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class, 'to_client_location_id');
    }

    public function transferredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }
}
