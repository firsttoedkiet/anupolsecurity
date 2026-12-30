@extends('layouts.app')
@section('page-title')
    {{ __('Attendance Report') }} - {{ $reportDateLabel }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('attendance.index') }}">{{ __('Attendance') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Attendance Report') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print-attendance-report', function() {
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    <div class="row" id="document-print">
        <div class="col-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-end gap-2 flex-wrap align-items-center">
                        <a href="{{ route('attendance.index', request()->only(['date_from', 'date_to', 'client', 'guard_id'])) }}" class="btn btn-outline-secondary">
                            <i class="ti ti-arrow-left align-text-bottom me-1"></i>
                            {{ __('Back to Attendance') }}
                        </a>
                        <a href="javascript:void(0);" class="btn btn-primary print-attendance-report">
                            <i class="ti ti-printer align-text-bottom me-1"></i>
                            {{ __('Print Report') }}
                        </a>
                    </div>
                </div>
            </div>

            @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])

            <div class="card bg-white">
                <div class="card-body p-4">
                    <div class="report-content attendance-report-form">
                        <div class="report-header mb-3 text-center">
                            <span class="report-label">{{ __('Assigned Unit') }}</span>
                            <span class="report-value">{{ $departmentName ?? __('All') }}</span>
                            <span class="report-label ms-4">{{ __('Date') }}</span>
                            <span class="report-value">{{ $reportDateLabel }}</span>
                        </div>

                        <style>.attendance-report-table thead th { color: #000; }</style>
                        <div class="table-responsive">
                        <table class="table table-bordered table-sm attendance-report-table">
                            <thead>
                                <tr class="section-header">
                                    <th colspan="6" class="text-center bg-light">{{ __('Day Shift') }}</th>
                                    <th colspan="6" class="text-center bg-light">{{ __('Night Shift') }}</th>
                                </tr>
                                <tr>
                                    <th rowspan="2" class="align-middle text-center">{{ __('วัน เดือน ปี') }}</th>
                                    <th rowspan="2" class="align-middle text-center">{{ __('ชื่อ - สกุล') }}</th>
                                    <th colspan="2" class="text-center">{{ __('เวลาทำงาน') }}</th>
                                    <th rowspan="2" class="align-middle text-center">{{ __('ลายมือชื่อ') }}</th>
                                    <th rowspan="2" class="align-middle text-center">{{ __('Patrol') }}</th>
                                    <th rowspan="2" class="align-middle text-center">{{ __('วัน เดือน ปี') }}</th>
                                    <th rowspan="2" class="align-middle text-center">{{ __('ชื่อ - สกุล') }}</th>
                                    <th colspan="2" class="text-center">{{ __('เวลาทำงาน') }}</th>
                                    <th rowspan="2" class="align-middle text-center">{{ __('ลายมือชื่อ') }}</th>
                                    <th rowspan="2" class="align-middle text-center">{{ __('Patrol') }}</th>
                                </tr>
                                <tr>
                                    <th class="text-center">{{ __('เข้า') }}</th>
                                    <th class="text-center">{{ __('ออก') }}</th>
                                    <th class="text-center">{{ __('เข้า') }}</th>
                                    <th class="text-center">{{ __('ออก') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $maxRows = max($dayShift->count(), $nightShift->count(), 10);
                                @endphp
                                @for ($i = 0; $i < $maxRows; $i++)
                                    @php $day = $dayShift->get($i); $night = $nightShift->get($i); @endphp
                                    <tr>
                                        <td>{{ $day ? dateFormat($day->date) : '' }}</td>
                                        <td>{{ $day ? ($day->guard_name ?? '') : '' }}</td>
                                        <td>{{ $day && $day->start_time ? \Carbon\Carbon::parse($day->start_time)->format('H:i:s') : '' }}</td>
                                        <td>{{ $day && $day->end_time ? \Carbon\Carbon::parse($day->end_time)->format('H:i:s') : '' }}</td>
                                        <td></td>
                                        <td></td>
                                        <td>{{ $night ? dateFormat($night->date) : '' }}</td>
                                        <td>{{ $night ? ($night->guard_name ?? '') : '' }}</td>
                                        <td>{{ $night && $night->start_time ? \Carbon\Carbon::parse($night->start_time)->format('H:i:s') : '' }}</td>
                                        <td>{{ $night && $night->end_time ? \Carbon\Carbon::parse($night->end_time)->format('H:i:s') : '' }}</td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                        </div>

                        <p class="mt-4 text-center" style="font-size: 11px; color: #666;">{{ __('พิมพ์ออกมา เซ็น แล้วแนบกลับเข้าระบบ') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('style')
<style>
    .attendance-report-form .report-header {
        border-bottom: 1px dotted #999;
        padding-bottom: 0.5rem;
    }
    .attendance-report-form .report-label {
        font-weight: 600;
        margin-right: 0.5rem;
    }
    .attendance-report-table { font-size: 0.875rem; }
    .attendance-report-table .section-header th { font-weight: 600; }
    .attendance-report-table td, .attendance-report-table th { vertical-align: middle !important; }
    @media print {
        @page { size: landscape; }
        .no-print, .d-print-none, .action { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .card-body { padding: 0 !important; }
        body { padding: 0 !important; margin: 0 !important; }
        .attendance-report-table { width: 100% !important; }
    }
</style>
@endpush
