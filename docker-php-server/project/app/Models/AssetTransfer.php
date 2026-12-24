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

    public static array $statuses = [
        'requested' => 'รอประสาน/ส่งมอบ',
        'scheduled' => 'นัดหมายแล้ว',
        'handed_over' => 'OP ส่งมอบแล้ว (รอคลังตรวจ)',
        'exception' => 'พบรายการขาด/ชำรุด (รอพิจารณา)',
        'completed' => 'ปิดรายการแล้ว',
        'cancelled' => 'ยกเลิก',
    ];

    protected $fillable = [
        'parent_id',
        'request_no',
        'unit_asset_register_id',
        'transfer_type',
        'status',
        'from_client_location_id',
        'to_client_location_id',
        'transfer_date',
        'scheduled_date',
        'destination_type',
        'warehouse_condition',
        'reason',
        'serial_numbers',
        'condition_notes',
        'is_matched',
        'exception_notes',
        'exception_resolution',
        'transferred_by',
        'requested_by',
        'handed_over_by',
        'handed_over_at',
        'received_by',
        'received_at',
        'custodian_confirmed_by',
        'custodian_confirmed_at',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'scheduled_date' => 'date',
        'is_matched' => 'boolean',
        'handed_over_at' => 'datetime',
        'received_at' => 'datetime',
        'custodian_confirmed_at' => 'datetime',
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
