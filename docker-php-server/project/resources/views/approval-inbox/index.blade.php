@extends('layouts.app')

@section('page-title')
    {{ __('กล่องรออนุมัติ') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('กล่องรออนุมัติ') }}</li>
    </ul>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('รายการรออนุมัติของฉัน') }}</h5>
                        <small class="text-muted">{{ __('อนุมัติ/ปฏิเสธได้เฉพาะรายการที่สิทธิ์ตาม Approval Matrix หรือได้รับมอบหมาย') }}</small>
                    </div>
                    <div class="d-flex gap-2">
                        @if (in_array(Auth::user()->type ?? '', ['super admin', 'owner'], true) || Gate::check('manage approval matrix'))
                        <a href="{{ route('approval-matrix.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Matrix วงเงิน') }}</a>
                        @endif
                        <a href="{{ route('approval-delegate.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('มอบหมายชั่วคราว') }}</a>
                    </div>
                </div>
                <div class="card-body pt-2">
                    <ul class="nav nav-pills mb-3 flex-wrap gap-1">
                        <li class="nav-item">
                            <a class="nav-link py-1 {{ $moduleFilter === '' ? 'active' : '' }}"
                               href="{{ route('approval-inbox.index') }}">{{ __('ทั้งหมด') }} ({{ array_sum($counts) }})</a>
                        </li>
                        @foreach ($modules as $key => $moduleConfig)
                            @if (($counts[$key] ?? 0) > 0)
                                <li class="nav-item">
                                    <a class="nav-link py-1 {{ $moduleFilter === $key ? 'active' : '' }}"
                                       href="{{ route('approval-inbox.index', ['module' => $key]) }}">
                                        {{ __($moduleConfig['label']) }} ({{ $counts[$key] }})
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('รายการ') }}</th>
                                    <th>{{ __('โมดูล') }}</th>
                                    <th>{{ __('ผู้ขอ') }}</th>
                                    <th>{{ __('วงเงิน') }}</th>
                                    <th>{{ __('วันที่ส่ง') }}</th>
                                    <th style="min-width: 220px">{{ __('ตัดสินใจ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $item)
                                    <tr>
                                        <td>
                                            <strong>
                                                @if ($item['view_url'])
                                                    <a href="{{ $item['view_url'] }}">{{ $item['title'] }}</a>
                                                @else
                                                    {{ $item['title'] }}
                                                @endif
                                            </strong>
                                            @if ($item['on_behalf_of'])
                                                <span class="badge bg-info text-dark ms-1">{{ __('รับมอบหมาย') }}</span>
                                            @endif
                                            @if (!empty($item['stage_label']))
                                                <div class="mt-1">
                                                    <span class="badge bg-warning text-dark fw-normal">{{ __($item['stage_label']) }}</span>
                                                </div>
                                            @endif
                                        </td>
                                        <td>{{ __($item['module_label']) }}</td>
                                        <td>{{ $item['requester'] }}</td>
                                        <td class="text-end">
                                            {{ $item['amount'] !== null ? number_format((float) $item['amount'], 2) : '—' }}
                                        </td>
                                        <td>{{ $item['created_at'] ? btDate($item['created_at'], 'd/m/Y H:i') : '—' }}</td>
                                        <td>
                                            <form method="POST"
                                                  action="{{ route('approval-inbox.decide', ['module' => $item['module'], 'id' => encrypt($item['record_id'])]) }}"
                                                  class="d-inline"
                                                  onsubmit="return confirm('{{ __('ยืนยันอนุมัติรายการนี้?') }}');">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-sm btn-success">{{ __('อนุมัติ') }}</button>
                                            </form>
                                            @if ($item['allow_reject'])
                                                <button type="button" class="btn btn-sm btn-outline-danger js-reject-btn"
                                                        data-action-url="{{ route('approval-inbox.decide', ['module' => $item['module'], 'id' => encrypt($item['record_id'])]) }}"
                                                        data-title="{{ $item['title'] }}">
                                                    {{ __('ปฏิเสธ') }}
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">{{ __('ไม่มีรายการรออนุมัติสำหรับคุณ') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('การตัดสินใจล่าสุด') }}</h5></div>
                <div class="card-body">
                    @forelse ($recent as $decision)
                        <div class="border-bottom pb-2 mb-2">
                            <div class="d-flex justify-content-between">
                                <strong>{{ __($modules[$decision->module]['label'] ?? $decision->module) }} #{{ $decision->record_id }}</strong>
                                <span class="badge {{ $decision->action === 'approved' ? 'bg-success' : 'bg-danger' }}">
                                    {{ $decision->action === 'approved' ? __('อนุมัติ') : __('ปฏิเสธ') }}
                                </span>
                            </div>
                            <small class="text-muted">
                                {{ $decision->decider?->name ?? '—' }}
                                @if ($decision->on_behalf_of)
                                    · {{ __('แทน') }} #{{ $decision->on_behalf_of }}
                                @endif
                                · {{ $decision->created_at?->diffForHumans() }}
                            </small>
                            @if ($decision->reason)
                                <div class="small mt-1">{{ __('เหตุผล') }}: {{ $decision->reason }}</div>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('ยังไม่มีประวัติการตัดสินใจ') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- modal เหตุผลการปฏิเสธ --}}
    <div class="modal fade" id="rejectReasonModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" id="rejectReasonForm" action="">
                @csrf
                <input type="hidden" name="action" value="reject">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ปฏิเสธรายการ') }}: <span id="reject-item-title"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">{{ __('เหตุผลการปฏิเสธ (บังคับ)') }}</label>
                        <textarea name="reason" class="form-control" rows="3" required maxlength="2000"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('ยืนยันปฏิเสธ') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
<script>
    document.querySelectorAll('.js-reject-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('rejectReasonForm').action = btn.dataset.actionUrl;
            document.getElementById('reject-item-title').textContent = btn.dataset.title;
            var modal = document.getElementById('rejectReasonModal');
            new bootstrap.Modal(modal).show();
        });
    });
</script>
@endsection
