<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReceiptItem extends Model
{
    use HasFactory;

    protected $table = 'receipt_items';

    protected $fillable = [
        'receipt_id',
        'parent_id',
        'invoice_new_id',
        'sort_order',
        'description',
        'quantity',
        'unit_price',
        'amount',
        'is_deduction',
        'notes',
        'notes_extra',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'is_deduction' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(ReceiptItem::class, 'parent_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(ReceiptItem::class, 'parent_id', 'id')->orderBy('sort_order');
    }

    public function invoiceNew()
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id', 'id');
    }

    public function isGroup(): bool
    {
        return $this->parent_id === null;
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
