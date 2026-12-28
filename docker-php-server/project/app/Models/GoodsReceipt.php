<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class GoodsReceipt extends Model
{
    use AuditableChanges, Voidable;

    protected $fillable = [
        'reference_no',
        'purchase_order_id',
        'receipt_date',
        'received_by',
        'warehouse_id',
        'notes',
        'status',
        'signed_attachment',
        'receiver_signature',
        'payment_term_type',
        'invoice_no',
        'invoice_amount',
        'three_way_match_status',
        'hold_reason',
        'ap_due_date',
        'payment_status',
        'payment_proof',
        'paid_at',
        'verified_by',
        'verified_at',
        'finance_notes',
        'vendor_replacement_status',
        'vendor_replacement_notes',
        'vendor_reshipped_at',
        'parent_gr_id',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'invoice_amount' => 'decimal:2',
        'ap_due_date' => 'date',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
        'verified_by' => 'integer',
        'vendor_reshipped_at' => 'datetime',
        'parent_gr_id' => 'integer',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'received' => 'รับของแล้ว',
    ];

    public static $threeWayMatchStatuses = [
        'pending' => 'รอตรวจสอบ 3-Way Match',
        'on_hold' => 'ระงับจ่าย (รอดำเนินการแก้ไข)',
        'matched' => 'ตรวจสอบตรงกันแล้ว',
    ];

    public static $paymentStatuses = [
        'unpaid' => 'ยังไม่ชำระ',
        'ap_recorded' => 'ตั้งเจ้าหนี้ (AP) แล้ว',
        'paid' => 'ชำระเงินแล้ว',
    ];

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receivedByUser()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function parentReceipt()
    {
        return $this->belongsTo(self::class, 'parent_gr_id');
    }

    public function getTotalReceivedAttribute(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->received_quantity * $i->unit_price);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($parentId) {
            $prefix = 'GRPC-' . date('m') . '-';

            $values = static::where('parent_id', $parentId)
                ->where('reference_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->pluck('reference_no');

            $max = 0;
            foreach ($values as $value) {
                if (preg_match('#^' . preg_quote($prefix, '#') . '(\d+)$#', (string) $value, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }

            return $prefix . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
        }, 3);
    }
}
