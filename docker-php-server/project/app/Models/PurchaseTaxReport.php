<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseTaxReport extends Model
{
    protected $fillable = [
        'parent_id',
        'report_year',
        'report_month',
        'notes',
    ];

    protected $casts = [
        'report_year' => 'integer',
        'report_month' => 'integer',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseTaxReportLine::class)->orderBy('sort_order')->orderBy('id');
    }

    public function periodLabelBuddhist(): string
    {
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = __('purchase_tax_month_'.$m);
        }
        $gy = (int) $this->report_year;
        $by = $gy + 543;

        return ($months[(int) $this->report_month] ?? '').' '.$by;
    }
}
