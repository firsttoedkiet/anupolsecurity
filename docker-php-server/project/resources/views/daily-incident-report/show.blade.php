{{-- cspell:ignore endsection --}}
@extends('layouts.app')
@section('page-title')
    {{ __('รายงานเหตุการณ์ประจำวัน') }} - {{ $report->report_date?->format('d/m/Y') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('daily-incident-report.index') }}">{{ __('รายงานเหตุการณ์ประจำวัน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Show') }}</li>
    </ul>
@endsection

@section('content')
    @php
        $sigSrc = function (?string $path) {
            if ($path === null || $path === '') {
                return null;
            }
            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return null;
            }

            return asset('storage/' . ltrim($path, '/'));
        };
    @endphp
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>{{ __('รายงานเหตุการณ์ประจำวัน') }}</h5>
                    <div>
                        @if (Gate::check('edit daily incident report') || (auth()->user()->type === 'security guard' && $report->guard_id === auth()->id()) || (auth()->user()->type === 'security_guard' && $report->guard_id === auth()->id()))
                        <a href="{{ route('daily-incident-report.edit', encrypt($report->id)) }}" class="btn btn-secondary btn-sm">
                            <i class="ti ti-edit"></i> {{ __('Edit') }}
                        </a>
                        @endif
                        <a href="{{ route('daily-incident-report.print', encrypt($report->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <p><strong>{{ __('หน่วยงาน') }}:</strong> {{ $report->unit_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('วันที่รายงาน') }}:</strong> {{ $report->report_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                        @if (Gate::check('manage daily incident report'))
                        <div class="col-md-4">
                            <p><strong>{{ __('รปภ.') }}:</strong> {{ $report->guardUser?->name ?? '-' }}</p>
                        </div>
                        @endif
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <p><strong>{{ __('เรียน') }}:</strong> {{ $report->recipient ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('กระผม') }}:</strong> {{ $report->reporter_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('ตำแหน่ง') }}:</strong> {{ $report->reporter_position ?? '-' }}</p>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <p><strong>{{ __('ปฏิบัติหน้าที่ตั้งแต่เวลา') }}:</strong> {{ $report->duty_start_time ?? '-' }} น. {{ __('ถึงเวลา') }} {{ $report->duty_end_time ?? '-' }} น.</p>
                        </div>
                    </div>

                    <p class="mt-3"><strong>{{ __('ขอรายงานเหตุการณ์ประจำวันดังมีรายละเอียดดังนี้') }}</strong></p>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th style="width: 140px;">{{ __('วัน เดือน ปี') }}</th>
                                    <th style="width: 100px;">{{ __('เวลา') }}</th>
                                    <th>{{ __('รายงานเหตุการณ์') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report->entries as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $item->incident_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $item->incident_time ?? '-' }}</td>
                                    <td>{{ $item->description ?: '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="mt-3"><strong>{{ __('รายชื่อพนักงานปฏิบัติหน้าที่') }}:</strong></p>
                    @foreach ($report->staff_names ?? [] as $idx => $name)
                    <p>{{ $idx + 1 }}. {{ $name ?: '-' }}</p>
                    @endforeach
                    @if (empty($report->staff_names))
                    <p class="text-muted">-</p>
                    @endif

                    @if ($sigSrc($report->team_leader_signature) || $sigSrc($report->employer_manager_signature) || $sigSrc($report->duty_sender_signature) || $sigSrc($report->duty_receiver_signature))
                    <div class="mt-4">
                        <h6 class="mb-3">{{ __('ลายเซ็นในเอกสาร') }}</h6>
                        <div class="row g-3">
                            @if ($src = $sigSrc($report->team_leader_signature))
                            <div class="col-md-6">
                                <p class="small text-muted mb-1">{{ __('หัวหน้าชุด/ฝ่ายปฏิบัติการ') }}</p>
                                <img src="{{ $src }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                            </div>
                            @endif
                            @if ($src = $sigSrc($report->employer_manager_signature))
                            <div class="col-md-6">
                                <p class="small text-muted mb-1">{{ __('ผู้จัดการ/ผู้มีอำนาจผู้ว่าจ้าง') }}</p>
                                <img src="{{ $src }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                            </div>
                            @endif
                            @if ($src = $sigSrc($report->duty_sender_signature))
                            <div class="col-md-6">
                                <p class="small text-muted mb-1">{{ __('ผู้ส่งหน้าที่') }}</p>
                                <img src="{{ $src }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                            </div>
                            @endif
                            @if ($src = $sigSrc($report->duty_receiver_signature))
                            <div class="col-md-6">
                                <p class="small text-muted mb-1">{{ __('ผู้รับหน้าที่') }}</p>
                                <img src="{{ $src }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                            </div>
                            @endif
                        </div>
                    </div>
                    @elseif (Gate::check('edit daily incident report') || (auth()->user()->type === 'security guard' && $report->guard_id === auth()->id()) || (auth()->user()->type === 'security_guard' && $report->guard_id === auth()->id()))
                    <p class="text-muted small mt-3 mb-0">{{ __('ลงลายเซ็นในหน้าแก้ไข') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
