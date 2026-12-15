@extends('layouts.app')
@section('page-title')
    {{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('safect-stock.index') }}">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@php
    use App\Services\SafectStockReportService;
    $service = app(SafectStockReportService::class);
    $effectiveDays = $service->effectiveDayCount((int) $report->period_month, (int) $report->period_year_be);
    $yearAd = $service->gregorianYearFromBe((int) $report->period_year_be);
    $sortedRows = $report->rows->sortBy('sort_order');
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-1">
                            @if (Gate::check('edit safect stock report'))
                            <a href="{{ route('safect-stock.edit', encrypt($report->id)) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            @endif
                            <a href="{{ route('safect-stock.print', encrypt($report->id)) }}" target="_blank" class="btn btn-sm btn-secondary">{{ __('Print') }}</a>
                            <a href="{{ route('safect-stock.index') }}" class="btn btn-sm btn-light border">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3 small">
                        <div class="col-md-6"><strong>{{ __('safect stock issue date label') }}</strong> {{ $report->headerDateLine() }}</div>
                        <div class="col-md-6"><strong>{{ __('safect stock period short label') }}</strong> {{ $report->periodLine() }}</div>
                        <div class="col-12 mt-1"><strong>{{ __('หน่วยงาน') }}</strong> {{ $report->clientDisplay() }}</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('รายการ') }}</th>
                                    <th>{{ __('ราคา') }}</th>
                                    <th>{{ __('สต็อก') }}</th>
                                    @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                                        @php
                                            $red = false;
                                            if ($effectiveDays >= $d && checkdate((int) $report->period_month, $d, $yearAd)) {
                                                $red = $service->isCalendarRedDay($yearAd, (int) $report->period_month, $d);
                                            }
                                        @endphp
                                        <th class="text-center @if($red) text-danger @endif">{{ $d }}</th>
                                    @endfor
                                    <th>{{ __('รวม') }}</th>
                                    <th>{{ __('เบิก/จ่าย') }}</th>
                                    <th>{{ __('คงเหลือ') }}</th>
                                    <th>{{ __('หมายเหตุ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sortedRows as $row)
                                    <tr>
                                        <td>{{ $row->item_label }}</td>
                                        <td>{{ number_format((float) $row->unit_price, 2) }}</td>
                                        <td>{{ $row->opening_stock }}</td>
                                        @for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++)
                                            @php
                                                $dq = $row->daily_quantities ?? [];
                                                $v = $dq[$d] ?? $dq[(string) $d] ?? 0;
                                            @endphp
                                            <td class="text-center">{{ $d > $effectiveDays ? '—' : $v }}</td>
                                        @endfor
                                        <td>{{ $row->total_daily }}</td>
                                        <td>{{ $row->withdraw_amount }}</td>
                                        <td>{{ $row->closing_balance }}</td>
                                        <td class="small">{{ $row->remarks ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
