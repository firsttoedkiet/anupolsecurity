<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceNewItem extends Model
{
    use HasFactory;

    protected $table = 'invoice_new_items';

    protected $fillable = [
        'invoice_new_id',
        'parent_id',
        'sort_order',
        'description',
        'quantity',
        'unit_price',
        'amount',
        'is_deduction',
        'notes',
        'notes_extra',
    ];

    public function parent()
    {
        return $this->belongsTo(InvoiceNewItem::class, 'parent_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(InvoiceNewItem::class, 'parent_id', 'id')->orderBy('sort_order');
    }

    public function isGroup(): bool
    {
        return $this->parent_id === null;
    }

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'is_deduction' => 'boolean',
    ];

    public function invoiceNew()
    {
        return $this->belongsTo(InvoiceNew::class, 'invoice_new_id', 'id');
    }
}
