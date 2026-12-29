@extends('layouts.app')
@section('page-title')
    {{ __('Usage History') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Usage History') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Usage History List') }}</h5>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('model-audits.index') }}" class="btn btn-sm btn-outline-primary">
                                {{ __('Data Change Audit') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['route' => 'logged.history', 'method' => 'get', 'class' => 'usage-history-filter-form']) }}
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label small mb-1" for="usage_history_search">{{ __('Search') }}</label>
                            <input type="text" name="search" id="usage_history_search" class="form-control form-control-sm"
                                value="{{ request('search') }}"
                                placeholder="{{ __('Usage history search placeholder') }}"
                                maxlength="255" autocomplete="off">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="usage_history_date_from">{{ __('Start Date') }}</label>
                            <input type="date" name="date_from" id="usage_history_date_from" class="form-control form-control-sm"
                                value="{{ request('date_from') }}">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="usage_history_date_to">{{ __('End Date') }}</label>
                            <input type="date" name="date_to" id="usage_history_date_to" class="form-control form-control-sm"
                                value="{{ request('date_to') }}">
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="usage_history_action">{{ __('Usage Action') }}</label>
                            <select name="action" id="usage_history_action" class="form-control form-control-sm form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($actionOptions as $actionOption)
                                    @php
                                        $actionLabel = __('usage_history.action.' . $actionOption);
                                    @endphp
                                    <option value="{{ $actionOption }}" @selected(request('action') === $actionOption)>
                                        {{ $actionLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2">
                            <label class="form-label small mb-1" for="usage_history_module">{{ __('Usage Module') }}</label>
                            <select name="module" id="usage_history_module" class="form-control form-control-sm form-select">
                                <option value="">{{ __('All') }}</option>
                                @foreach ($moduleOptions as $moduleOption)
                                    @php
                                        $moduleKey = 'usage_history.module.' . $moduleOption;
                                        $moduleLabel = __($moduleKey);
                                        if ($moduleLabel === $moduleKey) {
                                            $moduleLabel = ucfirst(str_replace('_', ' ', (string) $moduleOption));
                                        }
                                    @endphp
                                    <option value="{{ $moduleOption }}" @selected(request('module') === $moduleOption)>
                                        {{ $moduleLabel }}
                                    </option>
                                @endforeach
                            </select>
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
                                    <th>{{ __('Usage Date') }}</th>
                                    <th>{{ __('Usage Action') }}</th>
                                    <th>{{ __('Usage Module') }}</th>
                                    <th>{{ __('Usage Description') }}</th>
                                    <th>{{ __('System IP') }}</th>
                                    <th>{{ __('System') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($histories as $history)
                                    @php
                                        $details = json_decode($history->details ?? '{}');
                                        $moduleKey = 'usage_history.module.' . ($history->module ?? '');
                                        $moduleLabel = __($moduleKey);
                                        if ($moduleLabel === $moduleKey) {
                                            $moduleLabel = ucfirst(str_replace('_', ' ', (string) $history->module));
                                        }
                                        $actionKey = 'usage_history.action.' . ($history->action ?? 'other');
                                        $actionLabel = __($actionKey);
                                        if ($actionLabel === $actionKey) {
                                            $actionLabel = ucfirst(str_replace('_', ' ', (string) $history->action));
                                        }
                                    @endphp
                                    <tr>
                                        <td>{{ $history->user->name ?? '-' }}</td>
                                        <td>{{ $history->user->email ?? '-' }}</td>
                                        <td class="text-nowrap">{{ $history->created_at ? btDate($history->created_at, 'd/m/Y H:i') : '-' }}</td>
                                        <td><span class="badge bg-light-primary">{{ $actionLabel }}</span></td>
                                        <td>{{ $moduleLabel }}</td>
                                        <td>{{ $history->description ?: '-' }}</td>
                                        <td>{{ $history->ip ?: '-' }}</td>
                                        <td>{{ $details->os ?? '-' }}</td>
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
