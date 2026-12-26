@extends('layouts.app')
@section('page-title')
    {{ __('รายละเอียดใบตรวจนับสต็อก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock-count.index') }}">{{ __('ตรวจนับสินค้า') }}</a></li>
        <li class="breadcrumb-item active">{{ $stockCount->count_no }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">
                        {{ $stockCount->count_no }}
                        @php
                            $badge = match($stockCount->status) {
                                'verified' => 'success',
                                'counted' => 'warning',
                                'verified_pending_approval' => 'info',
                                'on_hold' => 'danger',
                                'rejected' => 'danger',
                                default => 'secondary',
                            };
                            $canHoldCount = Auth::user()->can('verify stock count') || Auth::user()->can('approve stock count');
                        @endphp
                        <span class="badge bg-{{ $badge }} ms-1">{{ \App\Models\StockCount::$statuses[$stockCount->status] ?? $stockCount->status }}</span>
                        @if (!empty($stockCount->freeze_stock_movements))
                            <span class="badge bg-dark ms-1">
                                <i class="ti ti-snowflake me-1"></i>{{ __('ระงับการรับ–จ่ายระหว่างนับ') }}
                            </span>
                        @endif
                    </h5>
                    <div class="d-flex gap-2">
                        @if (in_array($stockCount->status, ['draft', 'recount', 'rejected'], true) && Auth::user()->can('count stock'))
                            <a href="{{ route('stock-count.count-form', $stockCount->id) }}" class="btn btn-primary btn-sm">{{ __('กรอกผลนับ (Blind Count)') }}</a>
                        @endif
                        @if ($stockCount->status === 'counted' && Auth::user()->can('verify stock count'))
                            <form method="POST" action="{{ route('stock-count.verify-step2', $stockCount->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันการทวนสอบโดยผู้ตรวจคนที่สอง?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-info btn-sm text-white">{{ __('ทวนสอบ (ขั้นที่ 2)') }}</button>
                            </form>
                            <form method="POST" action="{{ route('stock-count.verify', $stockCount->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันผลตรวจนับและปรับยอดสต็อกจริง?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">{{ __('ยืนยันและปรับยอดสต็อก') }}</button>
                            </form>
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectCountModal">{{ __('ส่งกลับให้นับซ้ำ') }}</button>
                        @endif
                        @if ($stockCount->status === 'verified_pending_approval' && Auth::user()->can('verify stock count'))
                            <form method="POST" action="{{ route('stock-count.approve-adjustment', $stockCount->id) }}" class="d-inline" onsubmit="return confirm('{{ __('อนุมัติปรับยอดสต็อกขั้นสุดท้ายตามผลตรวจนับ?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">{{ __('อนุมัติปรับยอด (ขั้นที่ 3)') }}</button>
                            </form>
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectCountModal">{{ __('ส่งกลับให้นับซ้ำ') }}</button>
                        @endif
                        @if (in_array($stockCount->status, ['counted', 'verified_pending_approval'], true) && $canHoldCount)
                            <button type="button" class="btn btn-outline-warning btn-sm text-dark" data-bs-toggle="modal" data-bs-target="#holdCountModal">
                                {{ __('ไม่อนุมัติ / พักรายการ (รอตรวจสอบ)') }}
                            </button>
                        @endif
                        <a href="{{ route('stock-count.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('กลับ') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    @php
                        $cntStage = match ($stockCount->status) {
                            'draft', 'recount', 'rejected' => 1,
                            'counted' => 2,
                            'verified_pending_approval' => 3,
                            'verified' => 4,
                            default => 1,
                        };
                    @endphp
                    <div class="wh-stepper">
                        <div class="wh-step {{ $cntStage > 1 ? 'is-done' : ($stockCount->status === 'recount' ? 'is-alert' : 'is-active') }}">
                            <span class="wh-step-dot">1</span>{{ __('ตรวจนับจริง (ผู้นับ)') }}
                            @if ((int) ($stockCount->recount_count ?? 0) > 0)
                                <span class="badge bg-danger-subtle text-danger ms-1">{{ __('นับซ้ำครั้งที่') }} {{ $stockCount->recount_count }}</span>
                            @endif
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $cntStage > 2 ? 'is-done' : ($cntStage === 2 ? 'is-active' : '') }}">
                            <span class="wh-step-dot">2</span>{{ __('ทวนสอบ (ผู้ตรวจคนที่ 2)') }}
                        </div>
                        <span class="wh-step-sep"></span>
                        <div class="wh-step {{ $cntStage >= 4 ? 'is-done' : ($cntStage === 3 ? 'is-active' : '') }}">
                            <span class="wh-step-dot">3</span>{{ __('อนุมัติปรับยอด (ผู้อนุมัติ)') }}
                        </div>
                    </div>
                    <div class="wh-summary-strip mb-3">
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('คลัง') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->warehouse?->name ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('วันที่นับ') }}</div>
                            <div class="wh-kv-value wh-num">{{ $stockCount->count_date?->format('d/m/Y') ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ผู้ดูแลคลัง') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->warehouseKeeper?->name ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ผู้ตรวจนับ') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->counter?->name ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ผู้ยืนยันระดับ 2') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->verifier?->name ?? '-' }}</div>
                        </div>
                    </div>

                    @if ($stockCount->status === 'on_hold')
                        <div class="alert alert-warning mb-3">
                            <strong><i class="ti ti-hand-stop me-1"></i>{{ __('พักรายการปรับยอด (รอตรวจสอบเพิ่มเติม)') }}:</strong>
                            {{ $stockCount->hold_reason ?? '-' }}
                            @if ($stockCount->held_at)
                                <span class="text-muted small ms-2 wh-num">({{ \Carbon\Carbon::parse($stockCount->held_at)->format('d/m/Y H:i') }})</span>
                            @endif
                        </div>
                    @endif
                    @if (in_array($stockCount->status, ['rejected', 'recount'], true) && $stockCount->reject_reason)
                        <div class="alert alert-danger mb-3">
                            <strong>{{ __('เหตุผลที่ส่งกลับ') }}:</strong> {{ $stockCount->reject_reason }}
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('รหัสสินค้า') }}</th>
                                    <th>{{ __('ชื่อสินค้า') }}</th>
                                    @if (in_array($stockCount->status, ['counted', 'verified_pending_approval', 'on_hold', 'verified'], true))
                                        <th class="text-center">{{ __('ยอดระบบ') }}</th>
                                        <th class="text-center">{{ __('ยอดนับจริง') }}</th>
                                        <th class="text-center">{{ __('ผลต่าง') }}</th>
                                    @endif
                                    <th>{{ __('เหตุผลปรับยอด') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stockCount->items as $idx => $item)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>{{ $item->stockItem?->equipment_code ?? '-' }}</td>
                                        <td>{{ $item->stockItem?->name ?? '-' }}</td>
                                        @if (in_array($stockCount->status, ['counted', 'verified_pending_approval', 'on_hold', 'verified'], true))
                                            <td class="text-center wh-num">{{ $item->system_qty }}</td>
                                            <td class="text-center wh-num">{{ $item->counted_qty ?? '-' }}</td>
                                            <td class="text-center wh-num fw-bold {{ $item->diff_qty < 0 ? 'text-danger' : ($item->diff_qty > 0 ? 'text-success' : '') }}">
                                                {{ $item->diff_qty > 0 ? '+' . $item->diff_qty : $item->diff_qty }}
                                            </td>
                                        @endif
                                        <td>{{ $item->adjustment_reason ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (in_array($stockCount->status, ['counted', 'verified_pending_approval'], true) && Auth::user()->can('verify stock count'))
        <div class="modal fade" id="rejectCountModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('stock-count.recount', $stockCount->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('ส่งกลับใบตรวจนับให้นับใหม่') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label for="reject_reason" class="form-label">{{ __('เหตุผล') }} <span class="text-danger">*</span></label>
                            <textarea name="reject_reason" id="reject_reason" rows="3" class="form-control" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('ยืนยันส่งกลับ') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
    @if (in_array($stockCount->status, ['counted', 'verified_pending_approval'], true) && $canHoldCount)
        <div class="modal fade wh-modal-safe" id="holdCountModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('stock-count.hold-adjustment', $stockCount->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('ไม่อนุมัติ / พักรายการ (รอตรวจสอบ)') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label for="hold_reason" class="form-label">{{ __('เหตุผลการพักรายการ') }} <span class="text-danger">*</span></label>
                            <textarea name="hold_reason" id="hold_reason" rows="3" class="form-control" required placeholder="{{ __('ระบุเหตุผลที่ต้องพักรายการเพื่อตรวจสอบเพิ่มเติม') }}"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-warning text-dark">{{ __('ยืนยันพักรายการ') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
