<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatrolOperationRecordRow extends Model
{
    protected $fillable = [
        'patrol_operation_record_id',
        'client_location_id',
        'sort_order',
        'unit_name',
        'day_cells',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'client_location_id' => 'integer',
        'day_cells' => 'array',
    ];

    public function record(): BelongsTo
    {
        return $this->belongsTo(PatrolOperationRecord::class, 'patrol_operation_record_id');
    }

    public function clientLocation(): BelongsTo
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }

    public function displayUnitName(): string
    {
        if ($this->relationLoaded('clientLocation') && $this->clientLocation !== null) {
            return $this->clientLocation->mainSiteShortLabel();
        }

        $unit = trim((string) ($this->unit_name ?? ''));
        if ($unit !== '') {
            return $unit;
        }

        if ($this->client_location_id !== null) {
            $loc = ClientLocation::query()
                ->with('client.users:id,name')
                ->find($this->client_location_id);

            return $loc !== null ? $loc->mainSiteShortLabel() : '';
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
