@extends('layouts.app')
@section('page-title')
    {{ __('Patrol work') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Patrol work') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Patrol visits by day') }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            <a href="{{ route('patrol-work.export-excel', request()->only(['date_from', 'date_to', 'user_id', 'client_location_id'])) }}"
                                class="btn btn-outline-success" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </a>
                            <a href="{{ route('patrol-work.assignments.index') }}" class="btn btn-outline-secondary">
                                <i class="ti ti-map-2 align-text-bottom"></i>
                                {{ __('Patrol site assignments') }}
                            </a>
                            @canany(['create patrol work', 'manage patrol work'])
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('patrol-work.create') }}"
                                    data-title="{{ __('Add patrol visit') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Add patrol visit') }}
                                </a>
                            @endcanany
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    @if (Gate::check('generate user payroll') || Gate::check('manage user payroll') || Gate::check('manage user time attendance'))
                        <div class="alert alert-light border mb-3" role="alert">
                            <small class="text-muted">
                                {{ __('Completed patrol check-out records can be included in user payroll for the same period.') }}
                                <a href="{{ route('user-payroll.index') }}" class="ms-1">{{ __('User payroll accounting') }}</a>
                            </small>
                        </div>
                    @endif
                    {{ Form::open(['route' => 'patrol-work.index', 'method' => 'get', 'class' => 'mb-3']) }}
                    <div class="row">
                        <div class="form-group col-md-6 col-lg-2">
                            {{ Form::label('date_from', __('Start Date'), ['class' => 'form-label']) }}
                            {{ Form::date('date_from', request('date_from'), ['class' => 'form-control']) }}
                        </div>
                        <div class="form-group col-md-6 col-lg-2">
                            {{ Form::label('date_to', __('End Date'), ['class' => 'form-label']) }}
                            {{ Form::date('date_to', request('date_to'), ['class' => 'form-control']) }}
                        </div>
                        <div class="form-group col-md-6 col-lg-2">
                            {{ Form::label('user_id', __('Staff'), ['class' => 'form-label']) }}
                            {!! Form::select(
                                'user_id',
                                ['' => __('All')] + $staffUsers->pluck('name', 'id')->all(),
                                request('user_id'),
                                ['class' => 'form-control basic-select hidesearch'],
                            ) !!}
                        </div>
                        <div class="form-group col-md-6 col-lg-3">
                            {{ Form::label('client_location_id', __('Site'), ['class' => 'form-label']) }}
                            {!! Form::select(
                                'client_location_id',
                                ['' => __('All')] + $locations->mapWithKeys(fn ($l) => [
                                    $l->id => $l->mainSiteOptionLabel(),
                                ])->all(),
                                request('client_location_id'),
                                ['class' => 'form-control basic-select hidesearch'],
                            ) !!}
                        </div>
                        <div class="form-group col-md-6 col-lg-3 d-flex align-items-end gap-2 flex-wrap pb-1">
                            <button type="submit" class="btn btn-secondary">{{ __('Search') }}</button>
                            <a href="{{ route('patrol-work.index') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}

                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Staff') }}</th>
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
                                        $tz = config('app.timezone');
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
                                        <td>{{ $row->user_name ?? '—' }}</td>
                                        <td>{{ (int) $row->visits_count }}</td>
                                        <td>{{ (int) $row->sites_count }}</td>
                                        <td>{{ $firstIn }}</td>
                                        <td>{{ $lastIn }}</td>
                                        <td>
                                            <div class="cart-action">
                                                <a class="avtar avtar-xs btn-link-info text-info"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-original-title="{{ __('Detail') }}"
                                                    href="{{ route('patrol-work.day.show', ['userId' => $row->user_id, 'date' => $row->visit_day]) }}">
                                                    <i data-feather="eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            {{ __('No records found.') }}
                                        </td>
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
