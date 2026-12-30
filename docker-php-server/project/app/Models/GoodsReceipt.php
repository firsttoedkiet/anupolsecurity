<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\HasRunningNumber;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class GoodsReceipt extends Model
{
    use AuditableChanges, HasRunningNumber, Voidable;

    protected static array $runningNumbers = ['reference_no' => 'generateReferenceNo'];

    protected $fillable = [
        'reference_no',
        'purchase_order_id',
        'receipt_date',
        'received_by',
        'warehouse_id',
        'notes',
        'discrepancy_reason',
        'status',
        'signed_attachment',
        'receiver_signature',
        'payment_term_type',
        'invoice_no',
        'invoice_amount',
        'vendor_invoice_attachment',
        'three_way_match_status',
        'hold_reason',
        'ap_due_date',
        'payment_status',
        'payment_proof',
        'paid_at',
        'verified_by',
        'verified_at',
        'items_checked_by',
        'items_checked_at',
        'finance_notes',
        'invoice_discrepancy_type',
        'missing_documents',
        'vendor_return_status',
        'sent_to_vendor_at',
        'sent_to_vendor_by',
        'vendor_response_due_at',
        'invoice_revision_count',
        'vendor_replacement_status',
        'vendor_replacement_notes',
        'vendor_reshipped_at',
        'parent_gr_id',
        'parent_id',
        'created_by',
    ];

    /** ใบแจ้งหนี้จากผู้ขาย แนบได้ตอนรับของ ตอนการเงินตรวจเอกสาร และตอนจัดซื้อส่งฉบับแก้ไข */
    public const VENDOR_INVOICE_RULE = 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240';

    protected $casts = [
        'receipt_date' => 'date',
        'invoice_amount' => 'decimal:2',
        'ap_due_date' => 'date',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
        'verified_by' => 'integer',
        'items_checked_by' => 'integer',
        'items_checked_at' => 'datetime',
        'vendor_reshipped_at' => 'datetime',
        'parent_gr_id' => 'integer',
        'missing_documents' => 'array',
        'sent_to_vendor_at' => 'datetime',
        'vendor_response_due_at' => 'date',
        'invoice_revision_count' => 'integer',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'received' => 'รับของแล้ว',
    ];

    public static $threeWayMatchStatuses = [
        'pending' => 'รอตรวจเอกสาร',
        'on_hold' => 'ระงับจ่าย (รอดำเนินการแก้ไข)',
        'matched' => 'ตรวจสอบตรงกันแล้ว',
    ];

    /** ขั้นตอนตีกลับใบวางบิล ใช้คู่กับ three_way_match_status */
    public static $vendorReturnStatuses = [
        'none' => 'ปกติ',
        'pending_purchasing' => 'รอจัดซื้อส่งกลับผู้ขาย',
        'sent_to_vendor' => 'ส่งกลับผู้ขายแล้ว รอเอกสารแก้',
        'vendor_revised' => 'ได้ฉบับแก้ไขแล้ว รอการเงินตรวจซ้ำ',
        'resolved' => 'ผ่านการตรวจแล้ว',
    ];

    public static $paymentStatuses = [
        'unpaid' => 'ยังไม่ชำระ',
        'ap_recorded' => 'ตั้งเจ้าหนี้แล้ว',
        'paid' => 'ชำระเงินแล้ว',
    ];

    /**
     * ใช้ไฟล์ใบแจ้งหนี้ใหม่แทนไฟล์เดิม ไม่ทำอะไรถ้าไม่ได้แนบไฟล์มา
     *
     * @param bool $preserveOld เก็บไฟล์เดิมไว้เป็นหลักฐาน ปิดเฉพาะตอนแก้ใบรับของที่ยังไม่ส่งให้การเงิน
     */
    public function replaceVendorInvoice(?UploadedFile $file, bool $preserveOld = true): void
    {
        if (!$file) {
            return;
        }
        $old = $this->vendor_invoice_attachment;
        $this->vendor_invoice_attachment = $file->store('warehouse/vendor_invoices', 'public');
        $this->save();
        if ($old && !$preserveOld) {
            Storage::disk('public')->delete($old);
        }
    }

    public function vendorInvoiceUrl(): ?string
    {
        return $this->vendor_invoice_attachment && Storage::disk('public')->exists($this->vendor_invoice_attachment)
            ? asset('storage/' . ltrim($this->vendor_invoice_attachment, '/'))
            : null;
    }

    public function invoiceRevisions()
    {
        return $this->hasMany(GoodsReceiptInvoiceRevision::class)->orderByDesc('acted_at')->orderByDesc('id');
    }

    public function sentToVendorBy()
    {
        return $this->belongsTo(User::class, 'sent_to_vendor_by');
    }

    /** จำนวนวันที่รอเอกสารแก้ไขจากผู้ขาย */
    public function vendorWaitingDays(): ?int
    {
        return $this->vendor_return_status === 'sent_to_vendor' && $this->sent_to_vendor_at
            ? $this->sent_to_vendor_at->copy()->startOfDay()->diffInDays(today())
            : null;
    }

    public function vendorResponseOverdue(): bool
    {
        return $this->vendor_return_status === 'sent_to_vendor' && $this->vendor_response_due_at !== null && $this->vendor_response_due_at->lt(today());
    }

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

    public function itemsCheckedBy()
    {
        return $this->belongsTo(User::class, 'items_checked_by');
    }

    public function parentReceipt()
    {
        return $this->belongsTo(self::class, 'parent_gr_id');
    }

    /** จำนวนที่ต้องติดตามผู้ขาย ทั้งของไม่ผ่านตรวจและของค้างส่ง */
    public function outstandingQty(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->undeliveredQty() + (float) $i->claim_qty + (float) $i->quarantine_qty);
    }

    public function getTotalReceivedAttribute(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->received_quantity * $i->unit_price);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        $prefix = 'GRPC-' . date('m') . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('reference_no', $prefix, $parentId), 4, '0', STR_PAD_LEFT);
    }
}
