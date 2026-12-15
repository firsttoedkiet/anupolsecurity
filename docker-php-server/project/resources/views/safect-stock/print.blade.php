@extends('layouts.app')

@section('page-title')
    {{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('safect-stock.index') }}">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@php
    use App\Services\SafectStockReportService;
    $service = app(SafectStockReportService::class);
    $sortedRows = $report->rows->sortBy('sort_order');
    $effectiveDays = $service->effectiveDayCount((int) $report->period_month, (int) $report->period_year_be);
    $yearAd = $service->gregorianYearFromBe((int) $report->period_year_be);
@endphp

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = 'safect-stock-{{ $report->period_year_be }}-{{ $report->period_month }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
<div id="document-print">
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('safect-stock.show', encrypt($report->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
            ])

            <style>
                .safect-paper { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; font-size: 9px; }
                .safect-title { text-align: center; font-weight: bold; margin-bottom: 8px; font-size: 14px; }
                .safect-meta { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 8px; font-size: 10px; }
                .safect-table { border-collapse: collapse; width: 100%; table-layout: fixed; }
                .safect-table th, .safect-table td { border: 1px solid #000; padding: 2px 3px; vertical-align: middle; word-wrap: break-word; }
                .safect-table th { font-weight: bold; text-align: center; background: #f5f5f5; }
                .safect-item { text-align: left; font-size: 8px; }
                .safect-num { text-align: center; }
                .safect-weekend { color: #c00; }
                @page { size: A4 landscape; margin: 8mm; }
                @media print { .no-print { display: none !important; } }
            </style>

            <div class="safect-paper">
                <h2 class="safect-title">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</h2>
                <div class="safect-meta">
                    <span><strong>{{ __('safect stock issue date label') }}</strong> {{ $report->headerDateLine() }}</span>
                    <span><strong>{{ __('safect stock period short label') }}</strong> {{ $report->periodLine() }}</span>
                    <span><strong>{{ __('หน่วยงาน') }}</strong> {{ $report->clientDisplay() }}</span>
                </div>

                <table class="safect-table">
                    <thead>
                        <tr>
                            <th style="width: 9%;">{{ __('รายการ') }}</th>
                            <th style="width: 3%;">{{ __('ราคา') }}</th>
                            <th style="width: 3%;">{{ __('สต็อก') }}</th>
                            @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                                @php
                                    $red = false;
                                    if ($effectiveDays >= $d && checkdate((int) $report->period_month, $d, $yearAd)) {
                                        $red = $service->isCalendarRedDay($yearAd, (int) $report->period_month, $d);
                                    }
                                @endphp
                                <th class="@if($red) safect-weekend @endif" style="width: 1.9%;">{{ $d }}</th>
                            @endfor
                            <th style="width: 3%;">{{ __('รวม') }}</th>
                            <th style="width: 3.5%;">{{ __('เบิก/จ่าย') }}</th>
                            <th style="width: 3.5%;">{{ __('คงเหลือ') }}</th>
                            <th style="width: 5%;">{{ __('หมายเหตุ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sortedRows as $row)
                            <tr>
                                <td class="safect-item">{{ $row->item_label }}</td>
                                <td class="safect-num">{{ number_format((float) $row->unit_price, 2) }}</td>
                                <td class="safect-num">{{ $row->opening_stock }}</td>
                                @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                                    @php
                                        $dq = $row->daily_quantities ?? [];
                                        $v = $dq[$d] ?? $dq[(string) $d] ?? 0;
                                    @endphp
                                    <td class="safect-num">@if($d <= $effectiveDays){{ $v }}@endif</td>
                                @endfor
                                <td class="safect-num">{{ $row->total_daily }}</td>
                                <td class="safect-num">{{ $row->withdraw_amount }}</td>
                                <td class="safect-num">{{ $row->closing_balance }}</td>
                                <td class="safect-item">{{ $row->remarks ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
