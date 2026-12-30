<?php

namespace App\Exports;

use App\Models\StockCount;
use App\Models\StockCountHistory;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** หนึ่งแถวต่อการนับหนึ่งครั้ง ใบที่ยังไม่นับมีหนึ่งแถว */
class StockCountHistoryExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    /** @param Collection<int, StockCount> $counts */
    public function __construct(private readonly Collection $counts)
    {
    }

    public function headings(): array
    {
        return array_map('__', [
            'เลขที่', 'คลัง', 'รอบการตรวจนับ', 'ชื่อรอบ', 'วันที่นับ', 'นับครั้งที่', 'ผู้ตรวจนับ', 'ผู้ร่วมตรวจนับ',
            'วันเวลาที่นับ', 'จำนวนรายการ', 'รายการที่มีผลต่าง', 'ผู้ทวนสอบ', 'ผู้อนุมัติปรับยอด', 'สถานะ',
        ]);
    }

    public function collection(): Collection
    {
        return $this->counts->flatMap(function (StockCount $count) {
            $rounds = $count->histories->where('action', 'counted')->sortBy('id')->values();

            return ($rounds->isEmpty() ? collect([null]) : $rounds)->map(fn (?StockCountHistory $round) => array_map([$this, 'plainText'], [
                $count->count_no,
                $count->warehouse?->name,
                $count->cycleTypeLabel(),
                $count->cycle_label,
                btDate($count->count_date),
                $round?->round_no,
                $round ? $round->actor?->name : null,
                implode(', ', $round ? ($round->co_counter_names ?? []) : $count->coCounters->pluck('name')->all()),
                $round ? btDate($round->occurred_at, 'd/m/Y H:i') : null,
                $count->items_count,
                $round && $count->showsCountResult() ? $round->varianceCount() : null,
                $count->verifier?->name,
                $count->approver?->name,
                $count->statusLabel(),
            ]));
        });
    }

    /** กันข้อความที่ขึ้นต้นด้วยเครื่องหมายสูตรถูก Excel คำนวณ */
    private function plainText(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
