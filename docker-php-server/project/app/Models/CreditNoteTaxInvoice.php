<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteTaxInvoice extends Model
{
    use AuditableChanges, Voidable;

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';

    public static array $statuses = [
        'pending' => 'รอดำเนินการ',
        'completed' => 'เสร็จสิ้น',
    ];

    protected $fillable = [
        'credit_note_prefix_id',
        'parent_id',
        'client_id',
        'client_location_id',
        'invoice_new_id',
        'receipt_id',
        'customer_name',
        'customer_address',
        'customer_tax_id',
        'receipt_date',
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
        'vat_included' => 'boolean',
        'period_start_date' => 'date',
        'period_end_date' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id', 'id');
    }

    public function clientLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }

    public function invoiceNew(): BelongsTo
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id', 'id');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'receipt_id', 'id');
    }

    public function items()
    {
        return $this->hasMany(CreditNoteTaxInvoiceItem::class, 'credit_note_tax_invoice_id', 'id')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->with(['children', 'invoiceNew.clientLocation']);
    }

    public function getTotals(): array
    {
        $items = CreditNoteTaxInvoiceItem::where('credit_note_tax_invoice_id', $this->id)->get();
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

    public function getSourceReceiptReferenceText(): ?string
    {
        if (!$this->receipt_id) {
            return null;
        }
        $rc = $this->relationLoaded('receipt')
            ? $this->receipt
            : $this->receipt()->first();
        if (!$rc) {
            return null;
        }

        return 'ใบเสร็จรับเงิน / ใบกำกับภาษี เล่มที่ ' . ($rc->book_no ?? '001') . ' เลขที่ ' . ($rc->ref_no ?? 'R' . $rc->receipt_prefix_id);
    }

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
        if ($this->invoice_new_id) {
            $inv = $this->relationLoaded('invoiceNew')
                ? $this->invoiceNew
                : $this->invoiceNew()->with('clientLocation')->first();
            if ($inv && $inv->client_location_id) {
                return trim((string) $inv->main_site_label);
            }
        }
        if ($this->receipt_id) {
            $rc = $this->relationLoaded('receipt')
                ? $this->receipt
                : Receipt::with('clientLocation')->find($this->receipt_id);
            if ($rc) {
                return trim((string) $rc->display_main_site_label);
            }
        }

        return '';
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
