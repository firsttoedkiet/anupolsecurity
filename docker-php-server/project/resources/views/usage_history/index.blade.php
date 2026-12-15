@extends('layouts.app')
@section('page-title')
    {{ __('Usage History') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Usage History') }}</li>
@endsection

@section('content')
    @php
        $canDelete = Auth::user()->type === 'super admin';
    @endphp
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Usage History List') }}</h5>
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
                    @if ($canDelete)
                        <form id="usage-history-bulk-form" action="{{ route('logged.history.bulk-destroy') }}" method="POST"
                            class="mb-3 d-flex flex-wrap align-items-center gap-2"
                            onsubmit="return confirm(@json(__('Usage history bulk delete confirm')));">
                            @csrf
                            <span class="text-muted small">{{ __('Usage history bulk hint') }}</span>
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="ti ti-trash"></i> {{ __('Usage history bulk delete selected') }}
                            </button>
                        </form>
                    @endif
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @if ($canDelete)
                                        <th class="text-center" style="width: 1%">
                                            <input type="checkbox" id="usage-history-bulk-select-all" class="form-check-input"
                                                title="{{ __('Usage history bulk select all') }}"
                                                aria-label="{{ __('Usage history bulk select all') }}">
                                        </th>
                                    @endif
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Usage Date') }}</th>
                                    <th>{{ __('Usage Action') }}</th>
                                    <th>{{ __('Usage Module') }}</th>
                                    <th>{{ __('Usage Description') }}</th>
                                    <th>{{ __('System IP') }}</th>
                                    <th>{{ __('System') }}</th>
                                    @if ($canDelete)
                                        <th>{{ __('Action') }}</th>
                                    @endif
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
                                        @if ($canDelete)
                                            <td class="text-center">
                                                <input type="checkbox" form="usage-history-bulk-form" name="ids[]"
                                                    value="{{ encrypt($history->id) }}" class="form-check-input usage-history-bulk-cb"
                                                    aria-label="{{ __('Delete') }}">
                                            </td>
                                        @endif
                                        <td>{{ $history->user->name ?? '-' }}</td>
                                        <td>{{ $history->user->email ?? '-' }}</td>
                                        <td>{{ $history->created_at ? dateFormat($history->created_at) : '-' }}</td>
                                        <td><span class="badge bg-light-primary">{{ $actionLabel }}</span></td>
                                        <td>{{ $moduleLabel }}</td>
                                        <td>{{ $history->description ?: '-' }}</td>
                                        <td>{{ $history->ip ?: '-' }}</td>
                                        <td>{{ $details->os ?? '-' }}</td>
                                        @if ($canDelete)
                                            <td class="text-right">
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['logged.history.destroy', encrypt($history->id)]]) !!}
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detete') }}" href="#">
                                                        <i data-feather="trash-2"></i>
                                                    </a>
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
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

@push('script-page')
    <script>
        (function () {
            function initUsageHistoryBulkSelectAll() {
                var master = document.getElementById('usage-history-bulk-select-all');
                if (!master) {
                    return;
                }
                var boxes = function () {
                    return document.querySelectorAll('input.usage-history-bulk-cb');
                };
                master.addEventListener('change', function () {
                    boxes().forEach(function (cb) {
                        cb.checked = master.checked;
                    });
                });
                boxes().forEach(function (cb) {
                    cb.addEventListener('change', function () {
                        var list = boxes();
                        var allChecked = list.length > 0;
                        list.forEach(function (b) {
                            if (!b.checked) {
                                allChecked = false;
                            }
                        });
                        master.checked = allChecked;
                    });
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initUsageHistoryBulkSelectAll);
            } else {
                initUsageHistoryBulkSelectAll();
            }
        })();
    </script>
@endpush
