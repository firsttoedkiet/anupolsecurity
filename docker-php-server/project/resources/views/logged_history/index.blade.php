@extends('layouts.app')
@section('page-title')
    {{ __('Logged History') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Logged History') }}</li>
@endsection

@section('content')
    @php
        $loggedHistoryCanDelete = Gate::check('delete logged history');
    @endphp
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
                    @if ($loggedHistoryCanDelete)
                        <form id="logged-history-bulk-form" action="{{ route('logged.history.bulk-destroy') }}" method="POST"
                            class="mb-3 d-flex flex-wrap align-items-center gap-2"
                            onsubmit="return confirm(@json(__('Logged history bulk delete confirm')));">
                            @csrf
                            <span class="text-muted small">{{ __('Logged history bulk hint') }}</span>
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="ti ti-trash"></i> {{ __('Logged history bulk delete selected') }}
                            </button>
                        </form>
                    @endif
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    @if ($loggedHistoryCanDelete)
                                        <th class="text-center" style="width: 1%">
                                            <input type="checkbox" id="logged-history-bulk-select-all" class="form-check-input"
                                                title="{{ __('Logged history bulk select all') }}"
                                                aria-label="{{ __('Logged history bulk select all') }}">
                                        </th>
                                    @endif
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Login Date') }}</th>
                                    <th>{{ __('System IP') }}</th>
                                    <th>{{ __('City') }}</th>
                                    <th>{{ __('State') }}</th>
                                    <th>{{ __('Country') }}</th>
                                    <th>{{ __('System') }}</th>
                                    @if ($loggedHistoryCanDelete)
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($histories as $history)
                                    @php
                                        $historydetail = json_decode($history->details);
                                    @endphp
                                    <tr>
                                        @if ($loggedHistoryCanDelete)
                                            <td class="text-center">
                                                <input type="checkbox" form="logged-history-bulk-form" name="ids[]"
                                                    value="{{ encrypt($history->id) }}" class="form-check-input logged-history-bulk-cb"
                                                    aria-label="{{ __('Delete') }}">
                                            </td>
                                        @endif
                                        <td>{{ !empty($history->user) ? $history->user->name : '-' }}</td>
                                        <td>{{ !empty($history->user) ? $history->user->email : '-' }}</td>
                                        <td>{{ !empty($history->date) ? dateFormat($history->date) : '-' }}</td>
                                        <td>{{ $history->ip }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->city : '-' }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->regionName : '-' }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->country : '-' }}</td>
                                        <td>{{ !empty($historydetail) ? $historydetail->os : '-' }}</td>
                                        @if ($loggedHistoryCanDelete)
                                            <td class="text-right">
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['logged.history.destroy', encrypt($history->id)]]) !!}
                                                    <a class=" avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                            data-feather="trash-2"></i></a>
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
            function initLoggedHistoryBulkSelectAll() {
                var master = document.getElementById('logged-history-bulk-select-all');
                if (!master) {
                    return;
                }
                var boxes = function () {
                    return document.querySelectorAll('input.logged-history-bulk-cb');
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
                document.addEventListener('DOMContentLoaded', initLoggedHistoryBulkSelectAll);
            } else {
                initLoggedHistoryBulkSelectAll();
            }
        })();
    </script>
@endpush
