@extends('layouts.app')
@php
    $profileBase = asset(Storage::url('upload/profile'));
    $tz = config('app.timezone');
    $totalVisits = (int) ($stats?->visit_count ?? 0);
    $lastCheckIn = ! empty($stats?->last_check_in_at)
        ? \Carbon\Carbon::parse($stats->last_check_in_at)->timezone($tz)->format('d/m/Y H:i')
        : '—';
    $roleLabel = $user->roles->pluck('name')->implode(', ') ?: '—';
@endphp
@section('page-title')
    {{ __('Patrol user history detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('patrol-user-history.index') }}">{{ __('Patrol user history') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ $user->name }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center p-4">
                    <img src="{{ !empty($user->profile) ? $profileBase . '/' . $user->profile : $profileBase . '/avatar.jpg' }}"
                        alt="{{ $user->name }}" class="rounded-circle mb-3"
                        style="width: 100px; height: 100px; object-fit: cover;">
                    <h5 class="mb-1">{{ $user->name }}</h5>
                    <p class="text-muted mb-2">{{ $roleLabel }}</p>
                    @if ($user->is_active)
                        <span class="badge bg-success">{{ __('Active') }}</span>
                    @else
                        <span class="badge bg-danger">{{ __('Inactive') }}</span>
                    @endif
                    <hr>
                    <div class="text-start">
                        <div class="d-flex align-items-center mb-2">
                            <i class="ti ti-mail me-2 text-muted"></i>
                            <span>{{ $user->email ?? '—' }}</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="ti ti-phone me-2 text-muted"></i>
                            <span>{{ $user->phone_number ?? '—' }}</span>
                        </div>
                        @if ($user->bank_account_number || $user->bank_account_holder)
                            <div class="d-flex align-items-center mb-2">
                                <i class="ti ti-building-bank me-2 text-muted"></i>
                                <span>{{ formatBankAccountNumber($user->bank_account_number ?? '') ?: '—' }}</span>
                            </div>
                            @if ($user->bank_account_holder)
                                <div class="d-flex align-items-center mb-2">
                                    <i class="ti ti-user me-2 text-muted"></i>
                                    <span>{{ $user->bank_account_holder }}</span>
                                </div>
                            @endif
                        @endif
                        <div class="d-flex align-items-center mb-2">
                            <i class="ti ti-map-pin me-2 text-muted"></i>
                            <span>{{ __('Total patrol visits') }}: <strong>{{ $totalVisits }}</strong></span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="ti ti-clock me-2 text-muted"></i>
                            <span>{{ __('Last patrol check-in') }}: <strong>{{ $lastCheckIn }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('Patrol visit history by day') }}</h5>
                    <a href="{{ route('patrol-user-history.index') }}" class="btn btn-sm btn-outline-secondary">
                        {{ __('Back to list') }}
                    </a>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => ['patrol-user-history.show', $user->id], 'method' => 'get', 'class' => 'mb-3']) }}
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            {{ Form::label('date_from', __('Start Date'), ['class' => 'form-label']) }}
                            {{ Form::date('date_from', request('date_from'), ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            {{ Form::label('date_to', __('End Date'), ['class' => 'form-label']) }}
                            {{ Form::date('date_to', request('date_to'), ['class' => 'form-control']) }}
                        </div>
                        <div class="col-auto d-flex gap-2 pb-1">
                            <button type="submit" class="btn btn-secondary">{{ __('Search') }}</button>
                            <a href="{{ route('patrol-user-history.show', $user->id) }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Visit count') }}</th>
                                    <th>{{ __('Distinct sites') }}</th>
                                    <th>{{ __('First check-in') }}</th>
                                    <th>{{ __('Last check-in') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($daySummaries as $row)
                                    @php
                                        $dayLabel = \Carbon\Carbon::parse($row->visit_day)->timezone($tz)->format('d/m/Y');
                                        $firstIn = $row->first_check_in_at
                                            ? \Carbon\Carbon::parse($row->first_check_in_at)->timezone($tz)->format('d/m/Y H:i')
                                            : '—';
                                        $lastIn = $row->last_check_in_at
                                            ? \Carbon\Carbon::parse($row->last_check_in_at)->timezone($tz)->format('d/m/Y H:i')
                                            : '—';
                                    @endphp
                                    <tr>
                                        <td>{{ $dayLabel }}</td>
                                        <td>{{ (int) $row->visits_count }}</td>
                                        <td>{{ (int) $row->sites_count }}</td>
                                        <td>{{ $firstIn }}</td>
                                        <td>{{ $lastIn }}</td>
                                        <td>
                                            <a class="btn btn-sm btn-outline-info"
                                                href="{{ route('patrol-work.day.show', ['userId' => $user->id, 'date' => $row->visit_day]) }}">
                                                <i class="ti ti-eye"></i> {{ __('Detail') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $daySummaries])
                </div>
            </div>
        </div>
    </div>
@endsection
