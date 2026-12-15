@extends('layouts.app')
@section('page-title')
    {{ __('User time attendance') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('user-time-attendance.index') }}">{{ __('User time attendance') }}</a></li>
        <li class="breadcrumb-item active"><a href="#">{{ __('Detail') }}</a></li>
    </ul>
@endsection
@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('User time attendance') }}</h5>
                </div>
                <div class="card-body">
                    <h6 class="text-muted mb-3">{{ __('General') }}</h6>
                    <dl class="row mb-4">
                        <dt class="col-sm-3">{{ __('User') }}</dt>
                        <dd class="col-sm-9">{{ $record->user?->name }}</dd>
                        <dt class="col-sm-3">{{ __('Date') }}</dt>
                        <dd class="col-sm-9">{{ $record->attendance_date ? dateFormat($record->attendance_date) : '' }}</dd>
                        <dt class="col-sm-3">{{ __('Shift start (scheduled)') }}</dt>
                        <dd class="col-sm-9">{{ $record->time_start ? \Illuminate\Support\Str::substr($record->time_start, 0, 5) : '' }}</dd>
                        <dt class="col-sm-3">{{ __('Shift end (scheduled)') }}</dt>
                        <dd class="col-sm-9">{{ $record->time_end ? \Illuminate\Support\Str::substr($record->time_end, 0, 5) : '' }}</dd>
                        <dt class="col-sm-3">{{ __('Actual check-in time') }}</dt>
                        <dd class="col-sm-9">
                            @if ($record->check_in_at)
                                {{ $record->check_in_at->timezone(config('app.timezone', 'Asia/Bangkok'))->format('d/m/Y H:i') }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </dd>
                        <dt class="col-sm-3">{{ __('Actual check-out time') }}</dt>
                        <dd class="col-sm-9">
                            @if ($record->check_out_at)
                                {{ $record->check_out_at->timezone(config('app.timezone', 'Asia/Bangkok'))->format('d/m/Y H:i') }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </dd>
                        <dt class="col-sm-3">{{ __('Client') }}</dt>
                        <dd class="col-sm-9">{{ $record->clientUser?->name }}</dd>
                        <dt class="col-sm-3">{{ __('location') }}</dt>
                        <dd class="col-sm-9">
                            @if ($record->clientLocation)
                                {{ $record->clientLocation->site_name ?: $record->clientLocation->location }}
                            @endif
                        </dd>
                        <dt class="col-sm-3">{{ __('notes') }}</dt>
                        <dd class="col-sm-9">{{ $record->notes }}</dd>
                    </dl>
                    <hr class="my-3">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="mb-3">{{ __('Check-in') }}</h6>
                            @if ($record->check_in_photo)
                                <div class="mb-2">
                                    <img src="{{ asset('storage/user-time-attendance/' . $record->check_in_photo) }}" alt=""
                                        class="img-fluid img-thumbnail" style="max-height: 220px;">
                                </div>
                            @endif
                            <dl class="row mb-0">
                                @if ($record->check_in_at)
                                    <dt class="col-sm-4">{{ __('Time') }}</dt>
                                    <dd class="col-sm-8">{{ $record->check_in_at->timezone(config('app.timezone', 'Asia/Bangkok'))->format('d/m/Y H:i:s') }}</dd>
                                @endif
                                <dt class="col-sm-4">{{ __('Check-In Latitude') }}</dt>
                                <dd class="col-sm-8">{{ $record->check_in_latitude ?? '—' }}</dd>
                                <dt class="col-sm-4">{{ __('Check-In Longitude') }}</dt>
                                <dd class="col-sm-8">{{ $record->check_in_longitude ?? '—' }}</dd>
                            </dl>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-3">{{ __('Check-out') }}</h6>
                            @if ($record->check_out_photo)
                                <div class="mb-2">
                                    <img src="{{ asset('storage/user-time-attendance/' . $record->check_out_photo) }}" alt=""
                                        class="img-fluid img-thumbnail" style="max-height: 220px;">
                                </div>
                            @endif
                            <dl class="row mb-0">
                                @if ($record->check_out_at)
                                    <dt class="col-sm-4">{{ __('Time') }}</dt>
                                    <dd class="col-sm-8">{{ $record->check_out_at->timezone(config('app.timezone', 'Asia/Bangkok'))->format('d/m/Y H:i:s') }}</dd>
                                @endif
                                <dt class="col-sm-4">{{ __('Check-Out Latitude') }}</dt>
                                <dd class="col-sm-8">{{ $record->check_out_latitude ?? '—' }}</dd>
                                <dt class="col-sm-4">{{ __('Check-Out Longitude') }}</dt>
                                <dd class="col-sm-8">{{ $record->check_out_longitude ?? '—' }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('user-time-attendance.index') }}" class="btn btn-light">{{ __('Back') }}</a>
                    @can('edit user time attendance')
                        <a href="#" class="btn btn-primary customModal" data-size="xl"
                            data-url="{{ route('user-time-attendance.edit', encrypt($record->id)) }}"
                            data-title="{{ __('Edit user time attendance') }}">{{ __('Edit') }}</a>
                    @endcan
                </div>
            </div>
        </div>
    </div>
@endsection
