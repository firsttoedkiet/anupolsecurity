@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดรับคืนชุดมือสอง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('uniform-return.index') }}">{{ __('รับคืนชุดมือสอง') }}</a></li>
        <li class="breadcrumb-item active">{{ $uniformReturn->return_no }}</li>
    </ul>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-xl-9">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">
                        {{ $uniformReturn->return_no }}
                        <span class="badge bg-{{ $uniformReturn->accounting_status === 'settled' ? 'success' : 'warning' }} ms-1">
                            {{ \App\Models\UniformReturn::$accountingStatuses[$uniformReturn->accounting_status] ?? $uniformReturn->accounting_status }}
                        </span>
                    </h5>
                    <div class="d-flex gap-2">
                        @php
                            $canApproveBuyback = Auth::user()->can('approve uniform buyback') && (int) $uniformReturn->created_by !== (int) Auth::id();
                        @endphp
                        @if ($uniformReturn->approval_status === 'pending' && $uniformReturn->condition_status === 'usable' && $canApproveBuyback)
                            <form method="POST" action="{{ route('uniform-return.approve-buyback', $uniformReturn->id) }}" class="d-inline" onsubmit="return confirm('{{ __('อนุมัติเครดิตซื้อคืนและรับเข้าสต็อกมือสอง (-2ND)?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('อนุมัติเครดิตซื้อคืน') }}</button>
                            </form>
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectBuybackModal">{{ __('ไม่อนุมัติเครดิต') }}</button>
                        @endif
                        @if ($uniformReturn->approval_status === 'approved' && !$uniformReturn->credit_applied_to_payroll && (float) $uniformReturn->credit_amount > 0)
                            <form method="POST" action="{{ route('uniform-return.apply-credit', $uniformReturn->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">{{ __('หักกลบเครดิต/ส่งบัญชี') }}</button>
                            </form>
                        @elseif ($uniformReturn->accounting_status !== 'settled')
                            <form method="POST" action="{{ route('uniform-return.settle', $uniformReturn->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">{{ __('ทำเครื่องหมายส่งบัญชีแล้ว') }}</button>
                            </form>
                        @endif
                        <a href="{{ route('uniform-return.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('กลับ') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="wh-kv-grid mb-3">
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('พนักงาน') }}</div>
                            <div class="wh-kv-value">{{ $uniformReturn->guardUser?->name ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('วันที่รับคืน') }}</div>
                            <div class="wh-kv-value wh-num">{{ $uniformReturn->returned_at?->format('d/m/Y') ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('สินค้าต้นทาง') }}</div>
                            <div class="wh-kv-value">{{ $uniformReturn->stockItem?->equipment_code }} - {{ $uniformReturn->stockItem?->name }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('รหัสสต็อกมือสอง (-2ND)') }}</div>
                            <div class="wh-kv-value">{{ $uniformReturn->secondHandStockItem?->equipment_code ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('จำนวนที่คืน') }}</div>
                            <div class="wh-kv-value wh-num">{{ $uniformReturn->quantity }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('อายุงาน') }}</div>
                            <div class="wh-kv-value wh-num">{{ $uniformReturn->months_worked }} {{ __('เดือน') }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('อัตราคืนเงิน') }}</div>
                            <div class="wh-kv-value wh-num">{{ number_format((float) $uniformReturn->refund_rate * 100, 0) }}%</div>
                        </div>
                    </div>
                    <div class="wh-summary-strip">
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ราคาเต็มตั้งต้น') }}</div>
                            <div class="wh-kv-value wh-num">{{ number_format((float) $uniformReturn->original_price, 2) }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ยอดคืนเงินพนักงาน') }}</div>
                            <div class="wh-kv-value wh-num fs-5 text-primary">{{ number_format((float) $uniformReturn->refund_amount, 2) }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ราคาขายมือสอง') }}</div>
                            <div class="wh-kv-value wh-num">{{ number_format((float) $uniformReturn->resale_price, 2) }}</div>
                        </div>
                    </div>
                    @if ($uniformReturn->notes)
                        <div class="mt-3 pt-3 border-top">
                            <div class="wh-kv-label">{{ __('หมายเหตุ') }}</div>
                            <div class="fw-medium">{{ $uniformReturn->notes }}</div>
                        </div>
                    @endif
                    @if ($uniformReturn->rejection_reason || $uniformReturn->disposition_notes)
                        <div class="mt-3 pt-3 border-top">
                            <div class="wh-kv-label">{{ __('เหตุผล/วิธีจัดการ') }}</div>
                            <div class="fw-medium">{{ $uniformReturn->rejection_reason }} {{ $uniformReturn->disposition_notes ? '— ' . $uniformReturn->disposition_notes : '' }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @if ($uniformReturn->approval_status === 'pending' && $canApproveBuyback)
    <div class="modal fade" id="rejectBuybackModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('uniform-return.reject-buyback', $uniformReturn->id) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ไม่อนุมัติยอดเครดิตรับซื้อคืน') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">{{ __('เหตุผลการไม่อนุมัติ') }}</label>
                        <textarea name="rejection_reason" rows="3" class="form-control" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-danger">{{ __('ยืนยันไม่อนุมัติ') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endsection
