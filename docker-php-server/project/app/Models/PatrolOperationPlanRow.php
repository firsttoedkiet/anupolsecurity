<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatrolOperationPlanRow extends Model
{
    protected $fillable = [
        'patrol_operation_plan_id',
        'client_id',
        'sort_order',
        'unit_name',
        'day_cells',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'client_id' => 'integer',
        'day_cells' => 'array',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PatrolOperationPlan::class, 'patrol_operation_plan_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function displayUnitName(): string
    {
        if ($this->relationLoaded('client') && $this->client !== null) {
            $name = trim((string) ($this->client->name ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        $unit = trim((string) ($this->unit_name ?? ''));
        if ($unit !== '') {
            return $unit;
        }

        if ($this->client_id !== null) {
            $name = User::query()->whereKey($this->client_id)->value('name');

            return $name !== null ? trim(strip_tags((string) $name)) : '';
        }

        return '';
    }

    public function dayValue(int $day): string
    {
        $cells = $this->day_cells;
        if ($cells === null) {
            $cells = [];
        } elseif (is_string($cells)) {
            $decoded = json_decode($cells, true);
            $cells = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($cells)) {
            $cells = [];
        }

        $v = $cells[$day] ?? $cells[(string) $day] ?? null;
        if ($v === null || $v === false || $v === '') {
            return '';
        }
        if ($v === true || $v === 1) {
            return '1';
        }
        if (! is_scalar($v)) {
            return '';
        }

        return trim((string) $v);
    }
}
