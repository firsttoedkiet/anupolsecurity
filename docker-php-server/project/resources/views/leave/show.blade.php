@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบลา') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        @can('manage leave')
            <li class="breadcrumb-item"><a href="{{ route('leave.index') }}">{{ __('Leaves') }}</a></li>
        @endcan
        <li class="breadcrumb-item active">{{ __('รายละเอียด') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('รายละเอียดใบลา') }} #{{ $leave->id }}</h5>
                    @if (in_array(strtolower((string) $leave->status), ['approve', 'approved'], true) && $leave->end_date && \Carbon\Carbon::parse($leave->end_date)->endOfDay()->isFuture()
                        && ((int) $leave->guard_id === (int) auth()->id() || app(\App\Services\RoleDelegationService::class)->canManage(auth()->user())))
                        <a href="{{ route('role-delegation.index', ['leave_id' => $leave->id]) }}" class="btn btn-outline-secondary btn-sm ms-auto">{{ __('มอบหมายบทบาทแทนช่วงลา') }}</a>
                    @endif
                    @can('manage leave')
                        <a href="{{ route('leave.print', encrypt($leave->id)) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="ti ti-printer me-1"></i>{{ __('พิมพ์ใบลา') }}
                        </a>
                    @endcan
                </div>
                <div class="card-body">
                    @php
                        [$statusLabel, $statusClass] = match (strtolower((string) $leave->status)) {
                            'approve', 'approved' => [__('Approved'), 'bg-success'],
                            'reject', 'rejected' => [__('Reject'), 'bg-danger'],
                            'pending', 'manager_conform' => [__('Pending'), 'bg-warning text-dark'],
                            default => ['-', 'bg-secondary'],
                        };
                    @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">{{ __('พนักงาน') }}</th>
                                <td>{{ $leave->guards->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('ตำแหน่ง') }}</th>
                                <td>{{ $leave->position ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('หน่วยงาน') }}</th>
                                <td>{{ $leave->department ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Leave Type') }}</th>
                                <td>{{ $leave->leave_type ? \App\Support\LeaveTypeCatalog::label($leave->leave_type) : '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('ช่วงเวลาที่ลา') }}</th>
                                <td>
                                    @if (($leave->leave_unit ?? 'day') === 'hour')
                                        {{ btDate($leave->hourly_leave_date) ?: '-' }}
                                        {{ substr((string) $leave->hourly_from_time, 0, 5) }} - {{ substr((string) $leave->hourly_to_time, 0, 5) }}
                                        ({{ number_format((float) $leave->hourly_hours, 1) }} {{ __('ชม.') }})
                                    @else
                                        {{ btDate($leave->start_date) ?: '-' }} - {{ btDate($leave->end_date) ?: '-' }}
                                        @if ($leave->total_days)
                                            ({{ $leave->total_days }} {{ __('วัน') }})
                                        @endif
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('วันที่กลับมาทำงาน') }}</th>
                                <td>{{ btDate($leave->return_to_work_date) ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Reason') }}</th>
                                <td>{{ $leave->reason ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Attachment') }}</th>
                                <td>
                                    @if ($leave->attachment)
                                        <a href="{{ asset('storage/upload/leave/' . $leave->attachment) }}" target="_blank">{{ __('View') }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('Status') }}</th>
                                <td><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('เหตุผลการปฏิเสธ') }}</th>
                                <td>{{ $leave->reject_reason ?: ($leave->rejection_reason ?: '-') }}</td>
                            </tr>
                            <tr>
                                <th width="30%">{{ __('วันที่ส่ง') }}</th>
                                <td>{{ btDate($leave->created_at, 'd/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                    @if ($reviewHistory)
                        <h6 class="mt-3">{{ __('ประวัติการพิจารณา') }}</h6>
                        <ul class="mb-0">
                            @foreach ($reviewHistory as $step)
                                <li>
                                    {{ $step['stage'] }}: {{ $step['name'] }}
                                    ({{ $step['approved'] === null ? __('Pending') : ($step['approved'] ? __('Approved') : __('Reject')) }}{{ $step['at'] ? ' ' . btDate($step['at'], 'd/m/Y H:i') : '' }})
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
