@extends('layouts.app')
@php
    $profileBase = asset(Storage::url('upload/profile'));
@endphp
@section('page-title')
    {{ __('Patrol user history') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Patrol user history') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Patrol user history') }}</h5>
                            <p class="text-muted small mb-0">{{ __('Patrol staff list with patrol visit summary') }}</p>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('patrol-work.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="ti ti-map-pin align-text-bottom"></i> {{ __('Patrol visits') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'patrol-user-history.index', 'method' => 'get', 'class' => 'mb-3']) }}
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6 col-lg-4">
                            {{ Form::label('search', __('Search'), ['class' => 'form-label']) }}
                            {{ Form::text('search', $filters['search'] ?? '', ['class' => 'form-control', 'placeholder' => __('Name, email or phone')]) }}
                        </div>
                        <div class="col-auto d-flex gap-2 pb-1">
                            <button type="submit" class="btn btn-secondary">{{ __('Search') }}</button>
                            <a href="{{ route('patrol-user-history.index') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('User Profile') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Assign Role') }}</th>
                                    <th>{{ __('Total patrol visits') }}</th>
                                    <th>{{ __('Last patrol check-in') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    @php
                                        $stat = $statsByUserId->get($user->id);
                                        $tz = config('app.timezone');
                                        $lastIn = ! empty($stat?->last_check_in_at)
                                            ? \Carbon\Carbon::parse($stat->last_check_in_at)->timezone($tz)->format('d/m/Y H:i')
                                            : '—';
                                        $roleLabel = $user->roles->pluck('name')->implode(', ') ?: '—';
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0 wid-40">
                                                    <img class="img-radius img-fluid wid-40"
                                                        src="{{ !empty($user->profile) ? $profileBase . '/' . $user->profile : $profileBase . '/avatar.jpg' }}"
                                                        alt="">
                                                </div>
                                                <div class="flex-grow-1 ms-3">
                                                    <h5 class="mb-1">{{ $user->name }}</h5>
                                                    <p class="text-muted f-12 mb-0">{{ $user->phone_number ?? '' }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $roleLabel }}</td>
                                        <td>{{ (int) ($stat?->visit_count ?? 0) }}</td>
                                        <td>{{ $lastIn }}</td>
                                        <td>
                                            @if ($user->is_active)
                                                <span class="badge bg-success">{{ __('Active') }}</span>
                                            @else
                                                <span class="badge bg-danger">{{ __('Inactive') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a class="avtar avtar-xs btn-link-info text-info"
                                                data-bs-toggle="tooltip"
                                                data-bs-original-title="{{ __('Patrol history detail') }}"
                                                href="{{ route('patrol-user-history.show', $user->id) }}">
                                                <i data-feather="eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">{{ __('No records found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $users])
                </div>
            </div>
        </div>
    </div>
@endsection
