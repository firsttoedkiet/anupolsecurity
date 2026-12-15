{{-- cspell:ignore endsection --}}
@extends('layouts.app')
@section('page-title')
    {{ __('รายงานการพบผู้ว่าจ้าง') }} - {{ $report->meeting_date?->format('d/m/Y') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employer-meeting-report.index') }}">{{ __('รายงานการพบผู้ว่าจ้าง') }}</a></li>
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
                    <h5>{{ __('รายงานการพบผู้ว่าจ้าง') }}</h5>
                    <div>
                        @if (Gate::check('edit employer meeting report'))
                        <a href="{{ route('employer-meeting-report.edit', encrypt($report->id)) }}" class="btn btn-secondary btn-sm">
                            <i class="ti ti-edit"></i> {{ __('Edit') }}
                        </a>
                        @endif
                        <a href="{{ route('employer-meeting-report.print', encrypt($report->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <p><strong>{{ __('หน่วยงาน') }}:</strong> {{ $report->department ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('วันที่') }}:</strong> {{ $report->meeting_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <p><strong>{{ __('เวลา') }}:</strong> {{ $report->meeting_time ?? '-' }} น.</p>
                        </div>
                    </div>

                    <p><strong>{{ __('ผู้เข้าร่วมประชุมฝ่ายผู้ว่าจ้าง') }}:</strong></p>
                    @foreach ($report->employer_attendees ?? [] as $idx => $name)
                    <p>{{ $idx + 1 }}. {{ $name ?: '-' }}</p>
                    @endforeach
                    @if (empty($report->employer_attendees))
                    <p class="text-muted">-</p>
                    @endif

                    <p class="mt-3"><strong>{{ __('ผู้เข้าร่วมประชุมฝ่ายผู้รับจ้าง/บริษัท รปภ.') }}:</strong></p>
                    @foreach ($report->contractor_attendees ?? [] as $idx => $name)
                    <p>{{ $idx + 1 }}. {{ $name ?: '-' }}</p>
                    @endforeach
                    @if (empty($report->contractor_attendees))
                    <p class="text-muted">-</p>
                    @endif

                    <p class="mt-3"><strong>{{ __('ปัญหา/ข้อบกพร่องและการติดตามการแก้ไข') }}:</strong></p>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('No.') }}</th>
                                    <th>{{ __('ปัญหา/ข้อบกพร่อง') }}</th>
                                    <th>{{ __('การติดตามแก้ไขข้อบกพร่อง') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report->items as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $item->problem ?: '-' }}</td>
                                    <td>{{ $item->follow_up ?: '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="mt-3"><strong>{{ __('รายการที่ทางผู้รับจ้างขอความร่วมมือจากผู้ว่าจ้าง') }}:</strong></p>
                    <p>{{ $report->contractor_requests ? nl2br(e($report->contractor_requests)) : '-' }}</p>

                    <p class="mt-3"><strong>{{ __('ติดตามการดำเนินการครั้งที่ผ่านมา') }}</strong>
                        @if ($report->prev_followup_day || $report->prev_followup_month || $report->prev_followup_year)
                            ({{ __('เมื่อวันที่') }} {{ $report->prev_followup_day ?? '...' }} {{ __('เดือน') }} {{ $report->prev_followup_month ?? '...' }} พ.ศ. {{ $report->prev_followup_year ?? '...' }})
                        @endif
                    </p>
                    <p>{{ $report->prev_followup ? nl2br(e($report->prev_followup)) : '-' }}</p>

                    @if ($sigSrc($report->employer_signature) || $sigSrc($report->contractor_signature))
                    <div class="mt-4">
                        <h6 class="mb-3">{{ __('ลายเซ็นในเอกสาร') }}</h6>
                        <div class="row g-3">
                            @if ($src = $sigSrc($report->employer_signature))
                            <div class="col-md-6">
                                <p class="small text-muted mb-1">{{ __('ตัวแทน/ผู้ว่าจ้าง') }}</p>
                                <img src="{{ $src }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                            </div>
                            @endif
                            @if ($src = $sigSrc($report->contractor_signature))
                            <div class="col-md-6">
                                <p class="small text-muted mb-1">{{ __('ตัวแทน/ผู้รับจ้าง') }}</p>
                                <img src="{{ $src }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                            </div>
                            @endif
                        </div>
                    </div>
                    @elseif (Gate::check('edit employer meeting report'))
                    <p class="text-muted small mt-3 mb-0">{{ __('ลงลายเซ็นในหน้าแก้ไข') }}</p>
                    @endif

                </div>
            </div>
        </div>
    </div>
@endsection
