<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteTaxInvoiceItem extends Model
{
    protected $fillable = [
        'credit_note_tax_invoice_id',
        'parent_id',
        'invoice_new_id',
        'sort_order',
        'description',
        'quantity',
        'unit_price',
        'amount',
        'is_deduction',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'is_deduction' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(CreditNoteTaxInvoiceItem::class, 'parent_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(CreditNoteTaxInvoiceItem::class, 'parent_id', 'id')->orderBy('sort_order');
    }

    public function invoiceNew(): BelongsTo
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id', 'id');
    }

    public function getInvoiceReferenceText(): ?string
    {
        if (!$this->invoice_new_id || !$this->invoiceNew) {
            return null;
        }
        $inv = $this->invoiceNew;
        $base = 'ใบแจ้งหนี้ เล่มที่ ' . ($inv->book_no ?? '001') . ' เลขที่ ' . ($inv->ref_no ?? invoiceNewPrefix() . $inv->invoice_prefix_id);
        $site = trim((string) $inv->main_site_label);
        if ($site !== '') {
            $base .= ' (' . __('ไซต์หลัก') . ': ' . $site . ')';
        }

        return $base;
    }
}
