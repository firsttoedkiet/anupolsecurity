<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class InvoiceNew extends Model
{
    use HasFactory, AuditableChanges, Voidable;

    protected $table = 'invoice_new';

    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';

    public static $statuses = [
        'pending' => 'รอดำเนินการ',
        'completed' => 'เสร็จสิ้น',
    ];

    protected $fillable = [
        'invoice_prefix_id',
        'parent_id',
        'client_id',
        'client_location_id',
        'security_employment_contract_id',
        'confirmed_headcount',
        'customer_name',
        'customer_address',
        'customer_tax_id',
        'invoice_date',
        'receipt_date',
        'book_no',
        'ref_no',
        'status',
        'attachment',
        'vat_included',
        'period_start_date',
        'period_end_date',
        'sign_payment_appointment_receiver',
        'sign_invoice_receiver',
        'sign_invoice_submitter',
        'sign_authorized_signatory',
        'created_by',
    ];

    protected $casts = [
        'signature_log' => 'array',
        'invoice_date' => 'date',
        'receipt_date' => 'date',
        'vat_included' => 'boolean',
        'period_start_date' => 'date',
        'period_end_date' => 'date',
        'confirmed_headcount' => 'integer',
    ];

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id', 'id');
    }

    public function clientLocation()
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }

    public function contract()
    {
        return $this->belongsTo(SecurityEmploymentContract::class, 'security_employment_contract_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceNewItem::class, 'invoice_new_id', 'id')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->with('children');
    }

    public function getTotals(): array
    {
        $items = InvoiceNewItem::where('invoice_new_id', $this->id)->get();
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

    /**
     * ชื่อไซต์หลักจาก client_locations (เมื่อเลือกไว้ในใบวางบิล)
     */
    public function getMainSiteLabelAttribute(): string
    {
        if (!$this->client_location_id) {
            return '';
        }
        $loc = $this->relationLoaded('clientLocation')
            ? $this->clientLocation
            : ClientLocation::find($this->client_location_id);
        if (!$loc) {
            return '';
        }

        return trim((string) $loc->site_name);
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
