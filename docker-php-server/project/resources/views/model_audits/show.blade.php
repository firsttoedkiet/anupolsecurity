@extends('layouts.app')
@section('page-title')
    {{ __('Data Change Audit') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('model-audits.index') }}">{{ __('Data Change Audit') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">#{{ $audit->id }}</li>
@endsection

@php
    $skipKeys = ['created_at', 'updated_at', 'deleted_at'];
    $keys = [];
    foreach ((array) ($audit->before ?? []) as $k => $v) {
        if (! in_array($k, $skipKeys, true)) {
            $keys[$k] = true;
        }
    }
    foreach ((array) ($audit->after ?? []) as $k => $v) {
        if (! in_array($k, $skipKeys, true)) {
            $keys[$k] = true;
        }
    }
    $keys = array_keys($keys);
    $format = function ($v) {
        if (is_array($v) || is_object($v)) {
            $v = json_encode($v, JSON_UNESCAPED_UNICODE);
        }
        if ($v === null) {
            return '—';
        }
        $v = (string) $v;

        return mb_strlen($v) > 250 ? mb_substr($v, 0, 250).'…' : $v;
    };
@endphp

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        {{ $audit->table_name }} #{{ $audit->record_id }}
                        <span class="badge bg-secondary">{{ __('audit.'.$audit->event) }}</span>
                    </h5>
                    <a href="{{ route('model-audits.index') }}" class="btn btn-sm btn-outline-secondary">
                        {{ __('Back') }}
                    </a>
                </div>
                <div class="card-body">
                    <div class="row g-2 mb-3 small text-muted">
                        <div class="col-6 col-md-3">{{ __('Date') }}: {{ btDate($audit->created_at, 'd/m/Y H:i') }}</div>
                        <div class="col-6 col-md-3">{{ __('User') }}: {{ $audit->user?->name ?? '—' }}</div>
                        <div class="col-6 col-md-3">{{ __('IP Address') }}: {{ $audit->ip_address ?? '—' }}</div>
                        <div class="col-6 col-md-3">{{ __('Reason') }}: {{ $audit->reason ?: '—' }}</div>
                    </div>

                    @if (empty($keys))
                        <p class="text-muted mb-0">{{ __('No records found.') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-top">
                                <thead>
                                    <tr>
                                        <th style="width: 25%;">{{ __('Field') }}</th>
                                        <th style="width: 37.5%;">{{ __('Before') }}</th>
                                        <th style="width: 37.5%;">{{ __('After') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($keys as $key)
                                        @php
                                            $oldVal = (array) ($audit->before ?? []);
                                            $newVal = (array) ($audit->after ?? []);
                                            $changed = array_key_exists($key, $oldVal)
                                                && array_key_exists($key, $newVal)
                                                && $oldVal[$key] !== $newVal[$key];
                                        @endphp
                                        <tr @class(['table-warning' => $changed])>
                                            <td class="fw-semibold">{{ $key }}</td>
                                            <td>{{ array_key_exists($key, $oldVal) ? $format($oldVal[$key]) : '—' }}</td>
                                            <td>{{ array_key_exists($key, $newVal) ? $format($newVal[$key]) : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
