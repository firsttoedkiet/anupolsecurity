@extends('layouts.app')

@section('page-title')
    {{ __('รายงานสรุปการตลาดประจำปี') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('รายงานสรุปการตลาดประจำปี') }}</li>
@endsection

@section('content')
@php
    $total = $monthly->last();
    $pill = ['won' => 'mkt-badge-green', 'lost' => 'mkt-badge-danger', 'in_progress' => 'mkt-badge-amber'];
@endphp
<div class="mkt-page">
    <div class="row g-3 mb-3">
        @foreach ([
            [__('ใบเสนอราคาทั้งหมด'), number_format($total['total']), __('ใบ'), null, 'navy', 'ti-file-text'],
            [__('ทำสัญญาสำเร็จ'), number_format($total['won']), __('ราย'), $total['won_value'], 'teal', 'ti-circle-check'],
            [__('ไม่สำเร็จ'), number_format($total['lost']), __('ราย'), $total['lost_value'], 'danger', 'ti-circle-x'],
            [__('อัตราปิดการขาย'), number_format($total['win_rate'], 1) . '%', '', null, 'amber', 'ti-percentage'],
        ] as [$label, $value, $unit, $money, $accent, $icon])
            <div class="col-md-3 col-sm-6">
                <div class="card mkt-stat-card mkt-accent-{{ $accent }} h-100">
                    <div class="card-body">
                        <div>
                            <div class="mkt-stat-label">{{ $label }}</div>
                            <div class="mkt-stat-value">{{ $value }}@if ($unit)<span class="mkt-stat-unit">{{ $unit }}</span>@endif</div>
                            @if ($showValues && $money !== null)
                                <div class="small text-muted">{{ number_format($money, 2) }} {{ __('บาท') }}</div>
                            @endif
                        </div>
                        <div class="mkt-stat-icon"><i class="ti {{ $icon }}"></i></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.reports.annual-summary') }}" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1" for="as_year">{{ __('ปี พ.ศ.') }}</label>
                    <select name="year" id="as_year" class="form-control">
                        @foreach ($years as $option)
                            <option value="{{ $option }}" @selected($option === $filters['year'])>{{ $option + 543 }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1" for="as_month">{{ __('เดือนที่เสนอราคา') }}</label>
                    <select name="quote_month" id="as_month" class="form-control">
                        <option value="">{{ __('ทั้งหมด') }}</option>
                        @foreach ($monthNames as $number => $name)
                            <option value="{{ $number }}" @selected($number === $filters['quote_month'])>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1" for="as_outcome">{{ __('ผลลัพธ์') }}</label>
                    <select name="outcome" id="as_outcome" class="form-control">
                        <option value="">{{ __('ทั้งหมด') }}</option>
                        @foreach (\App\Models\Quotation::outcomeLabels() as $key => $label)
                            <option value="{{ $key }}" @selected($key === $filters['outcome'])>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" id="as_annual" name="annual_only" value="1" @checked($filters['annual_only'])>
                        <label class="form-check-label" for="as_annual">{{ __('เฉพาะงานประจำปี') }}</label>
                    </div>
                </div>
                <div class="col-md-4 d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn mkt-btn-navy"><i class="ti ti-filter"></i>{{ __('Filter') }}</button>
                    <a href="{{ route('marketing.reports.annual-summary') }}" class="btn mkt-btn-ghost">{{ __('Reset') }}</a>
                    <a href="{{ route('marketing.reports.annual-summary.export-excel', array_filter($filters)) }}" class="btn btn-outline-success"><i class="ti ti-file-spreadsheet me-1"></i>{{ __('Export Excel') }}</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card mkt-card mb-3">
        <div class="card-header"><h6 class="mb-0 fw-bold">{{ __('สรุปรายเดือน') }}</h6></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 mkt-table-compact">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('เดือนที่เสนอราคา') }}</th>
                        <th class="text-end">{{ __('ทั้งหมด') }}</th>
                        <th class="text-end">{{ __('ทำสัญญาสำเร็จ') }}</th>
                        <th class="text-end">{{ __('ไม่สำเร็จ') }}</th>
                        <th class="text-end">{{ __('อยู่ระหว่างดำเนินการ') }}</th>
                        <th class="text-end">{{ __('อัตราสำเร็จ (%)') }}</th>
                        @if ($showValues)
                            <th class="text-end">{{ __('มูลค่าสำเร็จ (บาท)') }}</th>
                            <th class="text-end">{{ __('มูลค่าไม่สำเร็จ (บาท)') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($monthly as $row)
                        <tr class="{{ $loop->last ? 'fw-bold table-light' : '' }}">
                            <td>{{ $row['label'] }}</td>
                            <td class="text-end">{{ number_format($row['total']) }}</td>
                            <td class="text-end">{{ number_format($row['won']) }}</td>
                            <td class="text-end">{{ number_format($row['lost']) }}</td>
                            <td class="text-end">{{ number_format($row['in_progress']) }}</td>
                            <td class="text-end">{{ number_format($row['win_rate'], 1) }}</td>
                            @if ($showValues)
                                <td class="text-end">{{ number_format($row['won_value'], 2) }}</td>
                                <td class="text-end">{{ number_format($row['lost_value'], 2) }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mkt-card">
        <div class="card-header"><h6 class="mb-0 fw-bold">{{ __('รายละเอียดลูกค้า') }}</h6></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 mkt-table-compact">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('เลขที่ใบเสนอราคา') }}</th>
                        <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                        <th>{{ __('วันที่เสนอราคา') }}</th>
                        <th>{{ __('ช่วงจัดงาน') }}</th>
                        <th>{{ __('ผลลัพธ์') }}</th>
                        <th>{{ __('เลขที่สัญญา') }}</th>
                        @if ($showValues)<th class="text-end">{{ __('มูลค่าสุทธิ (บาท)') }}</th>@endif
                        <th>{{ __('เหตุผลที่ไม่สำเร็จ') }}</th>
                        <th>{{ __('เตือนปีถัดไป') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td><a href="{{ route('marketing.v24.quotation.show', $row['id']) }}">{{ $row['number'] }}</a></td>
                            <td class="mkt-wrap-col">{{ $row['customer'] }}<div class="small text-muted">{{ $row['contact'] }}</div></td>
                            <td>{{ $row['date_label'] }}</td>
                            <td>{{ $row['event_label'] ?: '-' }}</td>
                            <td><span class="mkt-badge {{ $pill[$row['outcome']] }}">{{ $row['outcome_label'] }}</span></td>
                            <td>{{ $row['contract_no'] ?: '-' }}</td>
                            @if ($showValues)<td class="text-end">{{ number_format($row['value'], 2) }}</td>@endif
                            <td class="mkt-wrap-col">{{ $row['reason'] ?: '-' }}</td>
                            <td>{{ $row['reminder_label'] ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">{{ __('ไม่มีใบเสนอราคาตามเงื่อนไขที่เลือก') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
