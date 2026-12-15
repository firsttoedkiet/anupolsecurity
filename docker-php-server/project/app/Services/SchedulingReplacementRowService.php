<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class SchedulingReplacementRowService
{
    /**
     * เพิ่มแถวสำหรับรปภ.ที่ขาดงานจริง (ถูกแทนแล้ว) ให้ยังปรากฏในรายงาน
     *
     * @param  Collection<int, object>  $list
     * @param  Collection<int, object>|null  $extraRows
     * @return Collection<int, object>
     */
    public function injectReplacedGuardRows(Collection $list, ?Collection $extraRows = null): Collection
    {
        $toAdd = collect();
        $seenReplacedIds = [];
        $rowsToProcess = $list->concat($extraRows ?? collect());

        foreach ($rowsToProcess as $row) {
            if (empty($row->replaced_guard_id)) {
                continue;
            }
            if (in_array($row->replaced_guard_id, $seenReplacedIds, true)) {
                continue;
            }
            $seenReplacedIds[] = $row->replaced_guard_id;
            $replaced = User::find($row->replaced_guard_id);
            if (! $replaced || $replaced->type !== 'security guard') {
                continue;
            }
            $replacedRow = (object) [
                'scheduling_id' => $row->scheduling_id,
                'scheduling_start_date' => $row->scheduling_start_date ?? null,
                'scheduling_end_date' => $row->scheduling_end_date ?? null,
                'is_replacement' => false,
                'replaced_guard_id' => null,
                'guard_id' => $replaced->id,
                'guard_name' => $replaced->name,
                'guard_phone' => $replaced->phone_number,
                'client_name' => $row->client_name,
                'client_zone_name' => $row->client_zone_name ?? null,
                'site_name' => $row->site_name,
                'location_name' => $row->location_name,
                'duty_name' => $row->duty_name,
                'from_time' => $row->from_time,
                'to_time' => $row->to_time,
                'shift_label' => $row->shift_label ?? $row->duty_name ?? __('Unknown'),
                'is_replaced_display' => true,
            ];
            $toAdd->push($replacedRow);
        }

        return $list->concat($toAdd)->values();
    }
}
