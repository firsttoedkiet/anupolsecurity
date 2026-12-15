<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseTaxReportLine extends Model
{
    protected $fillable = [
        'purchase_tax_report_id',
        'sort_order',
        'goods_receipt_id',
        'receipt_no',
        'supplier_tax_id',
        'supplier_name',
        'document_date',
        'amount_ex_vat',
        'vat_amount',
        'penalty',
        'total_gross',
        'wht_pnd53',
        'net_amount',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'document_date' => 'date',
        'amount_ex_vat' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'penalty' => 'decimal:2',
        'total_gross' => 'decimal:2',
        'wht_pnd53' => 'decimal:2',
        'net_amount' => 'decimal:2',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(PurchaseTaxReport::class, 'purchase_tax_report_id');
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    /**
     * @param array<string, mixed> $numericRow amount_ex_vat, vat_amount, penalty, wht_pnd53
     * @return array<string, float>
     */
    public static function computeTotals(array $numericRow): array
    {
        $base = round((float) ($numericRow['amount_ex_vat'] ?? 0), 2);
        $vat = round((float) ($numericRow['vat_amount'] ?? 0), 2);
        $penalty = round((float) ($numericRow['penalty'] ?? 0), 2);
        $wht = round((float) ($numericRow['wht_pnd53'] ?? 0), 2);
        $gross = round($base + $vat + $penalty, 2);
        $net = round($gross - $wht, 2);

        return [
            'total_gross' => $gross,
            'net_amount' => $net,
        ];
    }
}
