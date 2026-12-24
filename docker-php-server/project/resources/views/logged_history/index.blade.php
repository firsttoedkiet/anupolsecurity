@extends('layouts.app')
@section('page-title')
    {{ __('Logged History') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Logged History') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Logged History List') }}</h5>
                        </div>

                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'logged.history', 'method' => 'get']) }}
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-6 col-lg-4">
                            <label class="form-label small mb-1" for="logged_history_search">{{ __('Search') }}</label>
                            <input type="text" name="search" id="logged_history_search" class="form-control form-control-sm"
                                value="{{ request('search') }}"
                                placeholder="{{ __('User') }} / {{ __('Email') }} / {{ __('System IP') }}"
                                maxlength="255" autocomplete="off">
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="form-label small mb-1" for="logged_history_date_from">{{ __('Start Date') }}</label>
                            <input type="date" name="date_from" id="logged_history_date_from" class="form-control form-control-sm"
                                value="{{ request('date_from') }}">
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="form-label small mb-1" for="logged_history_date_to">{{ __('End Date') }}</label>
                            <input type="date" name="date_to" id="logged_history_date_to" class="form-control form-control-sm"
                                value="{{ request('date_to') }}">
                        </div>
                        <div class="col-12 col-md-auto d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="ti ti-filter align-text-bottom"></i> {{ __('Filter') }}
                            </button>
                            <a href="{{ route('logged.history') }}" class="btn btn-outline-secondary btn-sm">{{ __('Clear') }}</a>
                        </div>
                    </div>
                    {{ Form::close() }}
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Login Date') }}</th>
                                    <th>{{ __('System IP') }}</th>
                                    <th>{{ __('City') }}</th>
                                    <th>{{ __('State') }}</th>
                                    <th>{{ __('Country') }}</th>
                                    <th>{{ __('System') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($histories as $history)
                                    @php
                                        $historydetail = json_decode($history->details);
                                    @endphp
                                    <tr>
                                        <td>{{ !empty($history->user) ? $history->user->name : '-' }}</td>
                                        <td>{{ !empty($history->user) ? $history->user->email : '-' }}</td>
                                        <td>{{ !empty($history->date) ? dateFormat($history->date) : '-' }}</td>
                                        <td>{{ $history->ip }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->city : '-' }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->regionName : '-' }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->country : '-' }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->os : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $histories])

                </div>
            </div>
        </div>
    </div>
@endsection
