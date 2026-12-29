@extends('layouts.app')

@section('page-title')
    {{ __('จัดการรายการที่ถูกยกเลิก') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('จัดการรายการที่ถูกยกเลิก') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('รายการที่ถูกยกเลิก') }}</h5>
                            <small class="text-muted">{{ __('เลือกโมดูลเพื่อดูรายการที่ถูกยกเลิก พร้อมประวัติเหตุผลและกู้คืนได้') }}</small>
                        </div>
                        <div class="col-auto">
                            <form method="GET" action="{{ route('void-manage.index') }}">
                                <label for="void-manage-module" class="form-label small mb-1">{{ __('โมดูล') }}</label>
                                <select name="module" id="void-manage-module" class="form-select form-select-sm"
                                    onchange="this.form.submit()">
                                    @foreach ($allowed as $key => $moduleConfig)
                                        <option value="{{ $key }}" @selected($module === $key)>
                                            {{ __($moduleConfig['label']) }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    @include('partials.list-search-form', ['action' => route('void-manage.index'), 'placeholder' => 'ชื่อ/เลขที่รายการที่ยกเลิก (ตามโมดูลที่เลือก)', 'keep' => array_filter(['module' => $module])])
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    @include('partials.sortable-th', ['col' => 'id', 'label' => 'ID', 'class' => ''])
                                    <th>{{ __('รายการ') }}</th>
                                    <th>{{ __('โมดูล') }}</th>
                                    @include('partials.sortable-th', ['col' => 'deleted_at', 'label' => __('วันที่ยกเลิก')])
                                    <th>{{ __('ประวัติการยกเลิก') }}</th>
                                    <th style="min-width: 320px">{{ __('กู้คืน') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $record)
                                    @php
                                        $histories = $record->voidHistories;
                                    @endphp
                                    <tr>
                                        <td>{{ $record->id }}</td>
                                        <td>
                                            <strong>{{ $displayNames[$record->id] ?? ('#' . $record->id) }}</strong>
                                        </td>
                                        <td>{{ __($config['label']) }}</td>
                                        <td class="text-nowrap">{{ $record->deleted_at ? btDate($record->deleted_at, 'd/m/Y H:i') : '-' }}</td>
                                        <td>
                                            @forelse ($histories as $history)
                                                <div class="mb-2 pb-2 {{ $loop->last ? '' : 'border-bottom' }}">
                                                    <span class="badge {{ $history->action === 'restore' ? 'bg-success' : 'bg-danger' }}">
                                                        {{ $history->action === 'restore' ? __('กู้คืน') : __('ยกเลิก') }}
                                                    </span>
                                                    <div class="small mt-1">
                                                        <span class="text-muted">{{ __('เหตุผล') }}:</span>
                                                        {{ $history->reason ?: '-' }}
                                                    </div>
                                                    <div class="small text-muted">
                                                        {{ $userNames[$history->user_id] ?? '-' }}
                                                        @if ($history->created_at)
                                                            · {{ btDate($history->created_at, 'd/m/Y H:i') }}
                                                        @endif
                                                        @if ($history->ip_address)
                                                            · {{ $history->ip_address }}
                                                        @endif
                                                    </div>
                                                </div>
                                            @empty
                                                <span class="text-muted">-</span>
                                            @endforelse
                                        </td>
                                        <td>
                                            <form method="POST"
                                                action="{{ route('void-manage.restore', [$module, encrypt($record->id)]) }}"
                                                class="d-flex gap-2" data-void-inline="1">
                                                @csrf
                                                <input type="text" name="reason" class="form-control form-control-sm"
                                                    maxlength="1000" required
                                                    placeholder="{{ __('ระบุเหตุผลการกู้คืน') }}">
                                                <button type="submit" class="btn btn-sm btn-success text-nowrap">
                                                    <i class="ti ti-arrow-back-up"></i> {{ __('กู้คืน') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">{{ __('ไม่พบรายการที่ถูกยกเลิก') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($records->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $records->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
