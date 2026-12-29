<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasFactory, AuditableChanges, Voidable;

    protected $table = 'receipts';

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';

    public static $statuses = [
        'pending' => 'รอดำเนินการ',
        'completed' => 'เสร็จสิ้น',
    ];

    protected $fillable = [
        'receipt_prefix_id',
        'parent_id',
        'client_id',
        'client_location_id',
        'invoice_new_id',
        'customer_name',
        'customer_address',
        'customer_tax_id',
        'receipt_date',
        'payment_received_date',
        'transfer_date',
        'actual_received_amount',
        'fee',
        'follow_up_status',
        'book_no',
        'ref_no',
        'status',
        'attachment',
        'vat_included',
        'period_start_date',
        'period_end_date',
        'sign_recipient',
        'sign_authorized_signatory',
        'sign_customer',
        'created_by',
    ];

    protected $casts = [
        'signature_log' => 'array',
        'receipt_date' => 'date',
        'payment_received_date' => 'date',
        'transfer_date' => 'date',
        'actual_received_amount' => 'decimal:2',
        'fee' => 'decimal:2',
        'vat_included' => 'boolean',
        'period_start_date' => 'date',
        'period_end_date' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id', 'id');
    }

    public function clientLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }

    public function invoiceNew()
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(ReceiptItem::class, 'receipt_id', 'id')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->with(['children', 'invoiceNew.clientLocation']);
    }

    public function getTotals(): array
    {
        $items = ReceiptItem::where('receipt_id', $this->id)->get();
        $subTotal = $items->where('is_deduction', false)->sum('amount') - $items->where('is_deduction', true)->sum('amount');
        $vatRate = (float) config('vat.rate', 0.07);
        $vatIncluded = (bool) ($this->vat_included ?? true);
        $vatAmount = $vatIncluded ? round($subTotal * $vatRate, 2) : 0.0;
        $totalAmount = $subTotal + $vatAmount;

        return [
            'sub_total' => $subTotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'total_amount' => $totalAmount,
            'vat_included' => $vatIncluded,
        ];
    }

    public function getSourceInvoiceReferenceText(): ?string
    {
        if (!$this->invoice_new_id) {
            return null;
        }
        $inv = $this->relationLoaded('invoiceNew')
            ? $this->invoiceNew
            : $this->invoiceNew()->with('clientLocation')->first();
        if (!$inv) {
            return null;
        }

        $base = 'ใบแจ้งหนี้ เล่มที่ ' . ($inv->book_no ?? '001') . ' เลขที่ ' . ($inv->ref_no ?? invoiceNewPrefix() . $inv->invoice_prefix_id);
        $site = trim((string) $inv->main_site_label);
        if ($site !== '') {
            $base .= ' (' . __('ไซต์หลัก') . ': ' . $site . ')';
        }

        return $base;
    }

    /**
     * ชื่อไซต์หลักสำหรับแสดงบนใบรับ — ใช้จากใบรับก่อน ถ้าไม่มีให้ดึงจากใบวางบิลที่อ้างอิง (หัวเอกสารหรือรายการ)
     */
    public function getDisplayMainSiteLabelAttribute(): string
    {
        if ($this->client_location_id) {
            $loc = $this->relationLoaded('clientLocation')
                ? $this->clientLocation
                : ClientLocation::find($this->client_location_id);
            if ($loc) {
                $t = trim((string) $loc->site_name);
                if ($t !== '') {
                    return $t;
                }
            }
        }

        $fromHeader = $this->resolveMainSiteLabelFromInvoice(
            $this->relationLoaded('invoiceNew')
                ? $this->invoiceNew
                : ($this->invoice_new_id ? $this->invoiceNew()->with('clientLocation')->first() : null)
        );
        if ($fromHeader !== '') {
            return $fromHeader;
        }

        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->whereNull('parent_id')->with('invoiceNew.clientLocation')->get();

        foreach ($items as $item) {
            if (! $item->invoice_new_id) {
                continue;
            }
            $inv = $item->relationLoaded('invoiceNew')
                ? $item->invoiceNew
                : $item->invoiceNew()->with('clientLocation')->first();
            $label = $this->resolveMainSiteLabelFromInvoice($inv);
            if ($label !== '') {
                return $label;
            }
        }

        return '';
    }

    private function resolveMainSiteLabelFromInvoice(?InvoiceNew $inv): string
    {
        if (! $inv) {
            return '';
        }

        return trim((string) $inv->main_site_label);
    }

    public function getDisplayCustomerName(): string
    {
        if (!empty($this->customer_name)) {
            return $this->customer_name;
        }
        return optional($this->client)->name ?? '-';
    }

    public function getDisplayCustomerAddress(): string
    {
        if (!empty($this->customer_address)) {
            return $this->customer_address;
        }
        $client = $this->client?->clients;
        return optional($client)->address ?? '-';
    }

    public function getDisplayCustomerTaxId(): string
    {
        if (!empty($this->customer_tax_id)) {
            return $this->customer_tax_id;
        }
        $client = $this->client?->clients;
        return optional($client)->tax_id ?? '-';
    }

    public function isPending(): bool
    {
        return ($this->status ?? self::STATUS_PENDING) === self::STATUS_PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }
}
