<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Concerns\AuditableChanges;

class ApprovalMatrixRule extends Model
{
    use AuditableChanges;
    protected $fillable = [
        'parent_id',
        'module',
        'min_amount',
        'max_amount',
        'permission',
        'label',
        'created_by',
    ];

    protected $casts = [
        'min_amount' => 'float',
        'max_amount' => 'float',
    ];

    /**
     * Does this rule cover the given amount? NULL min/max are open ends.
     */
    public function coversAmount(?float $amount): bool
    {
        if ($amount === null) {
            // Amount-less documents only match unbounded rules.
            return $this->min_amount === null && $this->max_amount === null;
        }

        if ($this->min_amount !== null && $amount < (float) $this->min_amount) {
            return false;
        }

        if ($this->max_amount !== null && $amount > (float) $this->max_amount) {
            return false;
        }

        return true;
    }
}
