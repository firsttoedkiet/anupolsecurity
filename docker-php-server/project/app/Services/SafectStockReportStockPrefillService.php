<?php

namespace App\Services;

use App\Models\Scheduling;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * รวมยอดจ่ายจากใบเบิก (รปภ.) ตามงวดปฏิทิน / หน่วยงาน เพื่อ prefill ตารางรายงาน
 */
class SafectStockReportStockPrefillService
{
    public function __construct(
        protected SafectStockReportService $safectStockReportService,
    ) {
    }

    /**
     * @return array{daily_totals: array<string, array<int, int>>, requisitions: list<array{requisition_no: string, event_date: string}>}
     */
    public function buildPrefillPayload(
        int $parentId,
        int $clientUserId,
        int $periodMonth,
        int $periodYearBe,
    ): array {
        $yearAd = $this->safectStockReportService->gregorianYearFromBe($periodYearBe);
        if (! checkdate($periodMonth, 1, $yearAd)) {
            return ['daily_totals' => [], 'requisitions' => []];
        }

        $periodStart = Carbon::createFromDate($yearAd, $periodMonth, 1)->startOfDay();
        $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();

        $requisitions = $this->loadRequisitions($parentId, $clientUserId, $periodStart, $periodEnd);

        $out = [];
        $requisitionSummaries = [];
        $maxDay = min(31, (int) $periodEnd->day);

        foreach ($requisitions as $req) {
            $eventTs = $req->disbursed_at ?? $req->recorded_at;
            if ($eventTs === null) {
                continue;
            }
            $event = $eventTs instanceof Carbon ? $eventTs : Carbon::parse($eventTs);
            if ($event->lt($periodStart) || $event->gt($periodEnd)) {
                continue;
            }
            $day = $event->day;
            if ($day < 1 || $day > $maxDay) {
                continue;
            }

            $requisitionSummaries[] = [
                'requisition_no' => (string) $req->requisition_no,
                'event_date' => $event->format('Y-m-d'),
            ];

            foreach ($req->items as $line) {
                $stockItem = $line->stockItem;
                if ($stockItem === null) {
                    continue;
                }
                $key = $this->mapStockItemToSafectKey($stockItem);
                if ($key === null) {
                    continue;
                }
                $q = (int) $line->quantity;
                if ($q <= 0) {
                    continue;
                }
                if (! isset($out[$key])) {
                    $out[$key] = [];
                }
                $out[$key][$day] = ($out[$key][$day] ?? 0) + $q;
            }
        }

        return [
            'daily_totals' => $out,
            'requisitions' => $requisitionSummaries,
        ];
    }

    /**
     * @return array<string, array<int, int>> [item_key => [day => qty]]
     */
    public function buildDailyTotalsForPeriod(
        int $parentId,
        int $clientUserId,
        int $periodMonth,
        int $periodYearBe,
    ): array {
        return $this->buildPrefillPayload($parentId, $clientUserId, $periodMonth, $periodYearBe)['daily_totals'];
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    protected function guardUserIdsForClientInRange(
        int $parentId,
        int $clientUserId,
        Carbon $periodStart,
        Carbon $periodEnd,
    ): Collection {
        return Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('client', $clientUserId)
            ->whereDate('start_date', '<=', $periodEnd->toDateString())
            ->whereDate('end_date', '>=', $periodStart->toDateString())
            ->pluck('guard_id')
            ->unique()
            ->filter(static fn ($id) => $id !== null && $id !== '')
            ->values();
    }

    /**
     * @return EloquentCollection<int, StockRequisition>
     */
    protected function loadRequisitions(
        int $parentId,
        int $clientUserId,
        Carbon $periodStart,
        Carbon $periodEnd,
    ): EloquentCollection {
        $client = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->find($clientUserId);

        if ($client === null) {
            return new EloquentCollection();
        }

        $affNorm = mb_strtolower(trim((string) $client->name));
        $guardIds = $this->guardUserIdsForClientInRange($parentId, $clientUserId, $periodStart, $periodEnd);

        if ($guardIds->isEmpty() && $affNorm === '') {
            return new EloquentCollection();
        }

        $q = StockRequisition::query()
            ->where('parent_id', $parentId)
            ->whereIn('status', ['disbursed', 'completed'])
            ->whereRaw('COALESCE(disbursed_at, recorded_at) BETWEEN ? AND ?', [
                $periodStart->copy()->startOfDay()->toDateTimeString(),
                $periodEnd->copy()->endOfDay()->toDateTimeString(),
            ])
            ->with(['items.stockItem']);

        $q->where(function ($w) use ($guardIds, $affNorm) {
            $hasGuards = $guardIds->isNotEmpty();
            if ($hasGuards) {
                $w->whereIn('requester_id', $guardIds);
            }
            if ($affNorm !== '') {
                if ($hasGuards) {
                    $w->orWhereRaw('LOWER(TRIM(requester_affiliation)) = ?', [$affNorm]);
                } else {
                    $w->whereRaw('LOWER(TRIM(requester_affiliation)) = ?', [$affNorm]);
                }
            }
        });

        /** @var EloquentCollection<int, StockRequisition> */
        return $q->get();
    }

    protected function mapStockItemToSafectKey(StockItem $item): ?string
    {
        return (string) $item->id;
    }
}
