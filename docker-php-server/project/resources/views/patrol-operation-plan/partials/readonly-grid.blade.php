@php
    use App\Services\SafectStockReportService;
    $cal = app(SafectStockReportService::class);
    $effectiveDays = $cal->effectiveDayCount((int) $plan->period_month, (int) $plan->period_year_be);
    $yearAd = $cal->gregorianYearFromBe((int) $plan->period_year_be);
@endphp
<style>
    .patrol-readonly-grid table { font-size: 1.0625rem; }
    .patrol-readonly-grid table th,
    .patrol-readonly-grid table td { padding: 0.5rem 0.45rem; vertical-align: middle; line-height: 1.35; }
    .patrol-readonly-grid table th:first-child,
    .patrol-readonly-grid table td:first-child { min-width: 12rem; }
        .patrol-readonly-day-cell { min-height: 2rem; padding: 0 !important; vertical-align: middle; }
        /* ต้อง !important เพื่อชนะ Bootstrap .table > tbody > tr > td ที่ผูก background กับ --bs-table-bg */
        .patrol-readonly-day-filled {
            background-color: #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .patrol-readonly-day-empty { background-color: #fff !important; }
        @media print {
            .patrol-readonly-day-filled { background-color: #000 !important; }
        }
</style>
<div class="table-responsive patrol-readonly-grid">
    <table class="table table-bordered align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>{{ __('หน่วยงาน') }}</th>
                @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                    <th class="text-center @if($d <= $effectiveDays && $cal->isCalendarRedDay($yearAd, (int) $plan->period_month, $d)) text-danger @endif">
                        {{ $d }}
                    </th>
                @endfor
            </tr>
        </thead>
        <tbody>
            @forelse ($plan->rows as $row)
                <tr>
                    <td>{{ $row->displayUnitName() }}</td>
                    @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                        @php $cell = trim($row->dayValue($d)); @endphp
                        <td
                            class="patrol-readonly-day-cell @if ($cell !== '') patrol-readonly-day-filled @else patrol-readonly-day-empty @endif"
                            @if ($cell !== '') aria-label="{{ __('Selected') }}" @endif
                        ></td>
                    @endfor
                </tr>
            @empty
                <tr>
                    <td colspan="{{ SafectStockReportService::MAX_DAY_COLUMNS + 1 }}" class="text-center text-muted py-4">{{ __('No data') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
