@extends('layouts.app')
@section('page-title')
    {{ __('Missing Check-in') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('attendance.index') }}">{{ __('Attendance') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('Missing Check-in') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Missing Check-in') }}</h5>
                            <p class="text-muted mb-0">{{ __('Guards who have assigned work today but have not checked in') }} ({{ dateFormat($today) }})</p>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            <a href="{{ route('attendance.missing-checkin.export-excel', array_filter(['date' => request('date', $today), 'client' => request('client'), 'duty_time' => request('duty_time'), 'status' => request('status')])) }}"
                                class="btn btn-outline-success" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </a>
                            @if (\Auth::user()->can('show attendance late absent report'))
                                <a class="btn btn-outline-primary" href="{{ route('attendance.late-absent-report', ['date' => $today]) }}">
                                    <i class="ti ti-report align-text-bottom"></i>
                                    {{ __('Late / Absent Report') }}
                                </a>
                            @endif
                            <a class="btn btn-secondary" href="{{ route('attendance.index') }}">
                                <i class="ti ti-arrow-left align-text-bottom"></i>
                                {{ __('Back to Attendance') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'attendance.missing-checkin', 'method' => 'get', 'class' => 'mb-4']) }}
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Date') }}</label>
                            {{ Form::date('date', $today, ['class' => 'form-control']) }}
                        </div>
                        @if ($clients->isNotEmpty())
                        <div class="col-md-2">
                            <label class="form-label">{{ __('Client') }}</label>
                            <select name="client" class="form-control form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($clients as $c)
                                    <option value="{{ $c->id }}" {{ request('client') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        @if ($dutyTimes->isNotEmpty())
                        <div class="col-md-2">
                            <label class="form-label">{{ __('กะ') }}</label>
                            <select name="duty_time" id="missing_checkin_filter_duty_time" class="form-control form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($dutyTimes as $dt)
                                    <option value="{{ $dt->id }}" {{ request('duty_time') == $dt->id ? 'selected' : '' }}>{{ $dt->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-md-2">
                            <label class="form-label">{{ __('Status') }}</label>
                            <select name="status" class="form-control form-select">
                                <option value="">{{ __('All') }}</option>
                                <option value="not_yet" {{ request('status') === 'not_yet' ? 'selected' : '' }}>{{ __('Not yet time') }}</option>
                                <option value="on_time" {{ request('status') === 'on_time' ? 'selected' : '' }}>{{ __('At time') }}</option>
                                <option value="overtime" {{ request('status') === 'overtime' ? 'selected' : '' }}>{{ __('Past time') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-filter align-text-bottom"></i>
                                {{ __('Filter') }}
                            </button>
                            <a href="{{ route('attendance.missing-checkin') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    @if ($missingList->isEmpty())
                        <div class="alert alert-success mb-0">
                            <i class="ti ti-check-circle me-2"></i>
                            {{ __('All guards with assigned work have checked in today.') }}
                        </div>
                    @else
                        <div class="dt-responsive table-responsive">
                            <table class="table table-hover advance-datatable-laravel-page">
                                <thead>
                                    <tr>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Guard Name') }}</th>
                                        <th>{{ __('Phone') }}</th>
                                        <th>{{ __('Client') }}</th>
                                        <th>{{ __('Define Zone') }}</th>
                                        <th>{{ __('Location') }}</th>
                                        <th>{{ __('Duty / Shift') }}</th>
                                        <th>{{ __('Scheduled Time') }}</th>
                                        <th>{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($missingList as $row)
                                        <tr>
                                            <td>
                                                @if ($row->time_status === 'not_yet')
                                                    <span class="badge bg-info">{{ __('Not yet time') }}</span>
                                                @elseif ($row->time_status === 'on_time')
                                                    <span class="badge bg-warning">{{ __('At time') }}</span>
                                                @else
                                                    <span class="badge bg-danger">{{ __('Past time') }}</span>
                                                @endif
                                                @if (!empty($row->is_replaced_display))
                                                    <span class="badge bg-secondary ms-1">{{ __('มีคนแทนแล้ว') }}</span>
                                                @elseif (empty($row->is_replacement))
                                                    <span class="badge bg-warning text-dark ms-1">{{ __('ยังไม่มีคนแทน') }}</span>
                                                @endif
                                                @if (!empty($row->is_replacement))
                                                    <span class="badge bg-info ms-1">{{ __('มอบหมายแทน') }}</span>
                                                @endif
                                            </td>
                                            <td>{{ $row->guard_name ?? '-' }}</td>
                                            <td>
                                                @if (!empty($row->guard_phone))
                                                    <a href="tel:{{ $row->guard_phone }}">{{ $row->guard_phone }}</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $row->client_name ?? '-' }}</td>
                                            <td>{{ $row->client_zone_name ?? '-' }}</td>
                                            <td>{{ $row->site_name ?? $row->location_name ?? '-' }}</td>
                                            <td>{{ $row->duty_name ?? '-' }}</td>
                                            <td>
                                                {{ $row->from_time ? \Carbon\Carbon::parse($row->from_time)->format('H:i') : '-' }}
                                                -
                                                {{ $row->to_time ? \Carbon\Carbon::parse($row->to_time)->format('H:i') : '-' }}
                                            </td>
                                            <td>
                                                @if (!empty($row->guard_phone))
                                                    <a class="btn btn-sm btn-outline-primary" href="tel:{{ $row->guard_phone }}" title="{{ __('Call') }}">
                                                        <i class="ti ti-phone"></i>
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @include('partials.pagination', ['paginator' => $missingList])

                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($dutyTimes->isNotEmpty())
    @push('script-page')
    <script>
        (function () {
            function initMissingCheckinDutyTimeSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $duty = $('#missing_checkin_filter_duty_time');
                if (!$duty.length) {
                    return;
                }
                if ($duty.hasClass('select2-hidden-accessible')) {
                    $duty.select2('destroy');
                }
                $duty.select2({
                    width: '100%',
                    placeholder: @json(__('All')),
                    allowClear: true,
                    dropdownParent: $duty.closest('form'),
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMissingCheckinDutyTimeSelect2);
            } else {
                initMissingCheckinDutyTimeSelect2();
            }
        })();
    </script>
    @endpush
    @endif
@endsection
