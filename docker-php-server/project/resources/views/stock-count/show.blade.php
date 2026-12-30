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
    @php
        $canCancelCount = !in_array($stockCount->status, ['verified', 'cancelled'], true)
            && (Gate::check('verify stock count') || Gate::check('approve stock count'));
        $showVarianceValue = $canViewCost && $stockCount->status === 'verified' && $stockCount->items->contains(fn ($it) => $it->variance_value !== null);
    @endphp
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
                                'recount' => 'warning',
                                'on_hold' => 'danger',
                                'rejected' => 'danger',
                                default => 'secondary',
                            };
                            $canHoldCount = Auth::user()->can('verify stock count') || Auth::user()->can('approve stock count');
                            $needsExplanation = $stockCount->status === 'counted' && $stockCount->needsVarianceExplanation();
                            $canExplainVariance = $needsExplanation && Auth::user()->can('count stock');
                            $canReturnToDisbursement = $canHoldCount || Auth::user()->can('count stock');
                            $isCountMaker = in_array((int) Auth::id(), [(int) $stockCount->created_by, (int) $stockCount->counted_by], true);
                            $varianceItems = $stockCount->items->filter(fn ($it) => $it->counted_qty !== null && (int) $it->diff_qty !== 0);
                            $hasVariance = $hasVariance ?? $varianceItems->isNotEmpty();
                            $varianceMovements = $varianceMovements ?? collect();
                            $resumeHoldAction = \Illuminate\Support\Facades\Route::has('stock-count.resume-hold')
                                ? route('stock-count.resume-hold', $stockCount->id)
                                : url('stock-count/' . $stockCount->id . '/resume-hold');
                            $evidenceUrl = null;
                            if (!empty($stockCount->evidence_path)) {
                                $evidencePath = ltrim($stockCount->evidence_path, '/');
                                $evidenceUrl = \Illuminate\Support\Facades\Storage::disk('public')->exists($evidencePath)
                                    ? asset('storage/' . $evidencePath)
                                    : asset($evidencePath);
                            }
                        @endphp
                        <span class="badge bg-{{ $badge }} ms-1">{{ $stockCount->statusLabel() }}</span>
                        @if ($stockCount->cutoff_at?->isFuture())
                            <span class="badge bg-info text-dark ms-1">{{ __('รอเวลาตัดยอด') }}</span>
                        @elseif (!empty($stockCount->freeze_stock_movements) && in_array($stockCount->status, ['draft', 'recount', 'rejected'], true))
                            <span class="badge bg-dark ms-1">
                                <i class="ti ti-snowflake me-1"></i>{{ __('ล็อกไม่ให้รับ–จ่ายสินค้าที่กำลังนับ') }}
                            </span>
                        @elseif (!empty($stockCount->freeze_stock_movements) && !in_array($stockCount->status, ['draft', 'recount', 'rejected', 'cancelled'], true))
                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">
                                <i class="ti ti-lock-open me-1"></i>{{ __('ปลดล็อกสต็อกแล้ว') }}
                            </span>
                        @endif
                    </h5>
                    <div class="d-flex gap-2 flex-wrap">
                        @if (in_array($stockCount->status, ['draft', 'recount', 'rejected'], true) && Auth::user()->can('count stock') && !$stockCount->cutoff_at?->isFuture())
                            <a href="{{ route('stock-count.count-form', $stockCount->id) }}" class="btn btn-primary btn-sm">{{ __('กรอกผลนับ') }}</a>
                        @endif
                        @if ($stockCount->status === 'counted' && Auth::user()->can('verify stock count'))
                            @if (!$needsExplanation && !$isCountMaker)
                            <form method="POST" action="{{ route('stock-count.verify-step2', $stockCount->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันการทวนสอบโดยผู้ตรวจคนที่สอง?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-info btn-sm text-white">{{ __('ทวนสอบ (ขั้นที่ 2)') }}</button>
                            </form>
                            @endif
                            @if (!$hasVariance && !$isCountMaker)
                                <form method="POST" action="{{ route('stock-count.verify', $stockCount->id) }}" class="d-inline" onsubmit="return confirm('{{ __('ยืนยันผลตรวจนับและปิดรอบ (ไม่มีผลต่าง)?') }}');">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">{{ __('ยืนยันและปรับยอดสต็อก') }}</button>
                                </form>
                            @endif
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectCountModal">{{ __('ส่งกลับให้นับซ้ำ') }}</button>
                        @endif
                        @if ($stockCount->status === 'verified_pending_approval' && Auth::user()->can('approve stock count'))
                            <form method="POST" action="{{ route('stock-count.approve-adjustment', $stockCount->id) }}" class="d-inline" onsubmit="return confirm('{{ __('อนุมัติปรับยอดสต็อกขั้นสุดท้ายตามผลตรวจนับ?') }}');">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm">{{ __('อนุมัติปรับยอด (ขั้นที่ 3)') }}</button>
                            </form>
                        @endif
                        @if ($stockCount->status === 'verified_pending_approval' && Auth::user()->can('approve stock count'))
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectCountModal">{{ __('ไม่อนุมัติ (ให้นับใหม่)') }}</button>
                        @endif
                        @if (in_array($stockCount->status, ['counted', 'verified_pending_approval'], true))
                            @if ($hasVariance && $canReturnToDisbursement)
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sendBackDisbursementModal">
                                    <i class="ti ti-arrow-back-up me-1"></i>{{ __('ส่งกลับงานเบิก–จ่าย') }}
                                </button>
                            @endif
                            @if ($canHoldCount)
                                <button type="button" class="btn btn-outline-warning btn-sm text-dark" data-bs-toggle="modal" data-bs-target="#holdCountModal">
                                    {{ __('พักรายการ (รอตรวจสอบ)') }}
                                </button>
                            @endif
                        @endif
                        @if ($stockCount->status === 'on_hold' && $canHoldCount)
                            @if (!$stockCount->disbursement_issue)
                                <button type="button" class="btn btn-info btn-sm text-white" data-bs-toggle="modal" data-bs-target="#resumeApprovalModal">
                                    <i class="ti ti-player-play me-1"></i>{{ __('ปลดพัก → ส่งอนุมัติปรับยอด') }}
                                </button>
                            @endif
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#resumeRecountModal">
                                <i class="ti ti-refresh me-1"></i>{{ __('ปลดพัก → ส่งกลับให้นับซ้ำ') }}
                            </button>
                        @endif
                        @if ($canCancelCount)
                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelCountModal">{{ __('ยกเลิกใบตรวจนับ') }}</button>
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
                            'on_hold' => $stockCount->verified_by ? 3 : 2,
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
                            <div class="wh-kv-label">{{ __('รอบการตรวจนับ') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->cycle_label ?? $stockCount->cycleTypeLabel() }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('วันที่นับ') }}</div>
                            <div class="wh-kv-value wh-num">{{ btDate($stockCount->count_date, 'd/m/Y') ?? '-' }}</div>
                        </div>
                        @if ($stockCount->cutoff_at)
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('เวลาตัดยอด') }}</div>
                                <div class="wh-kv-value wh-num">{{ btDate($stockCount->cutoff_at, 'd/m/Y H:i') }}</div>
                            </div>
                        @endif
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ผู้ดูแลคลัง') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->warehouseKeeper?->name ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ผู้ตรวจนับ') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->counter?->name ?? '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ผู้ร่วมตรวจนับ') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->coCounters->pluck('name')->implode(', ') ?: '-' }}</div>
                        </div>
                        <div class="wh-kv-item">
                            <div class="wh-kv-label">{{ __('ผู้ยืนยันระดับ 2') }}</div>
                            <div class="wh-kv-value">{{ $stockCount->verifier?->name ?? ($stockCount->status === 'verified' ? __('ไม่ต้องตรวจซ้ำ (นับตรง)') : '-') }}</div>
                        </div>
                        @if ($stockCount->approver)
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('ผู้อนุมัติปรับยอด') }}</div>
                                <div class="wh-kv-value">{{ $stockCount->approver->name }}</div>
                            </div>
                        @endif
                        @if ($stockCount->holder)
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('ผู้พักรายการ') }}</div>
                                <div class="wh-kv-value">{{ $stockCount->holder->name }}</div>
                            </div>
                        @endif
                        @if ($evidenceUrl)
                            <div class="wh-kv-item">
                                <div class="wh-kv-label">{{ __('เอกสารหลักฐานการตรวจนับ') }}</div>
                                <div class="wh-kv-value">
                                    <a href="{{ $evidenceUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2">
                                        <i class="ti ti-paperclip me-1"></i>{{ __('ดูหลักฐานการตรวจนับ') }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($stockCount->status === 'on_hold')
                        <div class="alert alert-warning mb-3">
                            <strong><i class="ti ti-hand-stop me-1"></i>{{ __('พักรายการปรับยอด (รอตรวจสอบเพิ่มเติม)') }}:</strong>
                            {{ $stockCount->hold_reason ?? '-' }}
                            @if ($stockCount->disbursement_issue)
                                <div>
                                    {{ __('ใบเบิกที่ต้องแก้') }}:
                                    @if ($stockCount->faultyRequisition)
                                        <a href="{{ route('stock-requisition.show', encrypt($stockCount->faulty_requisition_id)) }}">{{ $stockCount->faultyRequisition->requisition_no }}</a>
                                    @else
                                        {{ __('จ่ายของโดยไม่มีใบเบิก') }}
                                    @endif
                                    {{ __('แก้แล้วต้องนับใหม่') }}
                                </div>
                            @endif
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

                    @php
                        $showCountResult = $stockCount->showsCountResult();
                        $unexplainedCount = $varianceItems->filter(fn ($it) => empty($it->adjustment_reason))->count();
                        $countFilters = ['all' => [__('ทั้งหมด'), $stockCount->items->count()]];
                        if ($showCountResult) {
                            $countFilters += [
                                'variance' => [__('มีผลต่าง'), $varianceItems->count()],
                                'match' => [__('ตรงตามระบบ'), $stockCount->items->filter(fn ($it) => $it->counted_qty !== null && (int) $it->diff_qty === 0)->count()],
                                'unexplained' => [__('ยังไม่ระบุสาเหตุ'), $unexplainedCount],
                            ];
                        }
                    @endphp
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2" id="count-table-tools">
                        @foreach ($countFilters as $filterKey => [$filterLabel, $filterTotal])
                            <button type="button" class="btn btn-sm {{ $filterKey === 'all' ? 'btn-primary' : 'btn-outline-primary' }}" data-count-filter="{{ $filterKey }}" aria-pressed="{{ $filterKey === 'all' ? 'true' : 'false' }}">{{ $filterLabel }} ({{ $filterTotal }})</button>
                        @endforeach
                        <input type="search" id="count-table-search" class="form-control form-control-sm ms-auto" style="max-width: 260px;" placeholder="{{ __('ค้นหารหัสหรือชื่อสินค้า') }}" aria-label="{{ __('ค้นหารหัสหรือชื่อสินค้า') }}">
                        <select id="count-table-size" class="form-select form-select-sm" style="width: auto;" aria-label="{{ __('จำนวนแถวต่อหน้า') }}">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="0">{{ __('ทั้งหมด') }}</option>
                        </select>
                    </div>
                    <div class="table-responsive wh-scroll-table" style="max-height: 460px; overflow-y: auto;">
                        <table class="table table-bordered align-middle mb-0" id="count-items-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('รหัสสินค้า') }}</th>
                                    <th>{{ __('ชื่อสินค้า') }}</th>
                                    @if (in_array($stockCount->status, ['counted', 'verified_pending_approval', 'on_hold', 'verified'], true))
                                        <th class="text-center">{{ __('ยอดระบบ') }}</th>
                                        <th class="text-center">{{ __('ยอดนับจริง') }}</th>
                                        <th class="text-center">{{ __('ผลต่าง') }}</th>
                                        <th class="text-center">{{ __('จำนวนที่ขอปรับ') }}</th>
                                        @if ($showVarianceValue)
                                            <th class="text-end">{{ __('มูลค่าส่วนต่าง (บาท)') }}</th>
                                        @endif
                                    @endif
                                    <th>{{ __('เหตุผลปรับยอด / คำอธิบายผลต่าง') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stockCount->items as $idx => $item)
                                    @php
                                        $isItemVariance = $item->counted_qty !== null && (int) $item->diff_qty !== 0;
                                    @endphp
                                    <tr data-count-row data-search="{{ mb_strtolower(($item->stockItem?->equipment_code ?? '') . ' ' . ($item->stockItem?->name ?? '')) }}"
                                        @if ($showCountResult) data-state="{{ $isItemVariance ? 'variance' : ($item->counted_qty !== null ? 'match' : '') }}" data-unexplained="{{ $isItemVariance && empty($item->adjustment_reason) ? 1 : 0 }}" @endif
                                        class="{{ $isItemVariance && in_array($stockCount->status, ['counted', 'verified_pending_approval', 'on_hold', 'verified'], true) ? 'table-warning' : '' }}">
                                        <td>{{ $idx + 1 }}</td>
                                        <td>{{ $item->stockItem?->equipment_code ?? '-' }}</td>
                                        <td>
                                            {{ $item->stockItem?->name ?? '-' }}
                                            @if ($item->lot_no)
                                                <div class="small text-muted">{{ __('ล็อต') }}: {{ $item->lot_no }}</div>
                                            @endif
                                        </td>
                                        @if (in_array($stockCount->status, ['counted', 'verified_pending_approval', 'on_hold', 'verified'], true))
                                            <td class="text-center wh-num">{{ $item->system_qty }}</td>
                                            <td class="text-center wh-num">{{ $item->counted_qty ?? '-' }}</td>
                                            <td class="text-center wh-num fw-bold {{ $item->diff_qty < 0 ? 'text-danger' : ($item->diff_qty > 0 ? 'text-success' : '') }}">
                                                {{ $item->diff_qty > 0 ? '+' . $item->diff_qty : $item->diff_qty }}
                                            </td>
                                            <td class="text-center wh-num">{{ $item->proposed_adjust_qty === null ? '-' : sprintf('%+d', $item->proposed_adjust_qty) }}</td>
                                            @if ($showVarianceValue)
                                                <td class="text-end wh-num">{{ $item->variance_value === null ? '-' : number_format((float) $item->variance_value, 2) }}</td>
                                            @endif
                                        @endif
                                        <td>
                                            @if (!empty($item->adjustment_reason))
                                                <span>{{ $item->adjustment_reason }}</span>
                                            @elseif ($isItemVariance && in_array($stockCount->status, ['counted', 'verified_pending_approval', 'on_hold'], true))
                                                <span class="text-muted fst-italic small">{{ __('ยังไม่ได้ระบุสาเหตุผลต่าง') }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                        <span class="small text-muted" id="count-table-info" aria-live="polite"></span>
                        <div class="btn-group btn-group-sm" id="count-table-pager">
                            <button type="button" class="btn btn-outline-secondary" id="count-table-prev">{{ __('ก่อนหน้า') }}</button>
                            <button type="button" class="btn btn-outline-secondary" id="count-table-next">{{ __('ถัดไป') }}</button>
                        </div>
                    </div>

                    @if ($canExplainVariance)
                        <form method="POST" action="{{ route('stock-count.explain-variance', $stockCount->id) }}" class="border rounded p-3 mt-3">
                            @csrf
                            <div class="fw-semibold">{{ __('แจ้งสาเหตุและจำนวนที่ขอปรับ') }}</div>
                            <p class="text-muted small mb-3">{{ __('ตรวจใบเบิกในประวัติด้านล่างก่อน ถ้าใบเบิกผิดหรือตกหล่นให้กดส่งกลับงานเบิก–จ่าย ถ้าใบเบิกถูกต้องให้แจ้งสาเหตุที่นี่') }}</p>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <input type="text" id="bulk-cause" class="form-control form-control-sm" style="max-width: 320px;" maxlength="1000" placeholder="{{ __('พิมพ์สาเหตุที่ใช้กับหลายรายการ') }}" aria-label="{{ __('พิมพ์สาเหตุที่ใช้กับหลายรายการ') }}">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bulk-cause="empty">{{ __('ใช้กับรายการที่ยังว่างทั้งหมด') }}</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bulk-cause="all">{{ __('ใช้กับทุกรายการ') }}</button>
                            </div>
                            <div class="table-responsive wh-scroll-table mb-3" style="max-height: 360px; overflow-y: auto;">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>{{ __('รหัสสินค้า') }}</th>
                                            <th>{{ __('ชื่อสินค้า') }}</th>
                                            <th class="text-center">{{ __('ผลต่าง') }}</th>
                                            <th style="min-width: 240px;">{{ __('สาเหตุ') }} <span class="text-danger">*</span></th>
                                            <th style="width: 140px;">{{ __('จำนวนที่ขอปรับ') }} <span class="text-danger">*</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                            @foreach ($varianceItems as $vItem)
                                <tr>
                                    <td>{{ $vItem->stockItem?->equipment_code ?? '-' }}</td>
                                    <td>{{ $vItem->stockItem?->name ?? '-' }}</td>
                                    <td class="text-center wh-num fw-bold {{ $vItem->diff_qty < 0 ? 'text-danger' : 'text-success' }}">{{ sprintf('%+d', $vItem->diff_qty) }}</td>
                                    <td>
                                        <input type="text" data-cause aria-label="{{ __('สาเหตุ') }} {{ $vItem->stockItem?->name }}" class="form-control" id="cause_{{ $vItem->id }}" name="items[{{ $vItem->id }}][adjustment_reason]" maxlength="1000" value="{{ old("items.{$vItem->id}.adjustment_reason", $vItem->adjustment_reason) }}" required>
                                    </td>
                                    <td>
                                        <input type="number" aria-label="{{ __('จำนวนที่ขอปรับ') }} {{ $vItem->stockItem?->name }}" class="form-control wh-num" id="propose_{{ $vItem->id }}" name="items[{{ $vItem->id }}][proposed_adjust_qty]" min="{{ min(0, $vItem->diff_qty) }}" max="{{ max(0, $vItem->diff_qty) }}" value="{{ old("items.{$vItem->id}.proposed_adjust_qty", $vItem->diff_qty) }}" required>
                                    </td>
                                </tr>
                            @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">{{ __('ส่งหัวหน้าคลังตรวจ') }}</button>
                        </form>
                    @elseif ($needsExplanation)
                        <div class="alert alert-info mt-3 mb-0">{{ __('รอเจ้าหน้าที่คลังแจ้งสาเหตุและจำนวนที่ขอปรับ') }}</div>
                    @elseif ($stockCount->variance_explained_at)
                        <div class="small text-muted mt-2">{{ __('ผู้แจ้งสาเหตุ') }}: {{ $stockCount->varianceExplainer?->name ?? '-' }} {{ btDate($stockCount->variance_explained_at, 'd/m/Y H:i') }}</div>
                    @endif

                    @if ($showVarianceValue)
                        <div class="border rounded p-3 mt-3">
                            <div class="fw-semibold mb-2">
                                {{ __('มูลค่าส่วนต่างรวม') }}:
                                <span class="wh-num">{{ number_format((float) $stockCount->items->sum('variance_value'), 2) }}</span> {{ __('บาท') }}
                            </div>
                            @if ($stockCount->accounting_ref)
                                <div>{{ __('เลขอ้างอิงบัญชี') }}: <strong>{{ $stockCount->accounting_ref }}</strong></div>
                                <div class="small text-muted">{{ $stockCount->accountant?->name }} {{ $stockCount->accounting_recorded_at?->format('d/m/Y H:i') }}</div>
                            @elseif ($canRecordAccounting)
                                <form method="POST" action="{{ route('stock-count.accounting', $stockCount->id) }}" class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-md-5">
                                        <label for="accounting_ref" class="form-label">{{ __('เลขอ้างอิงบัญชี') }} <span class="text-danger">*</span></label>
                                        <input type="text" id="accounting_ref" name="accounting_ref" class="form-control" maxlength="100" value="{{ old('accounting_ref') }}" required>
                                    </div>
                                    <div class="col-auto">
                                        <button type="submit" class="btn btn-primary">{{ __('บันทึกบัญชีส่วนต่าง') }}</button>
                                    </div>
                                </form>
                            @else
                                <div class="text-muted">{{ __('รอฝ่ายการเงินบันทึกบัญชีส่วนต่าง') }}</div>
                            @endif
                        </div>
                    @endif

                    @if ($hasVariance && in_array($stockCount->status, ['counted', 'verified_pending_approval', 'on_hold', 'verified'], true))
                        <div class="card border mt-4 mb-0">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                                <button class="btn btn-link text-decoration-none text-dark fw-semibold p-0 d-flex align-items-center gap-2"
                                        type="button"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#varianceHistoryCollapse"
                                        aria-expanded="true"
                                        aria-controls="varianceHistoryCollapse">
                                    <i class="ti ti-history text-primary"></i>
                                    <span>{{ __('ประวัติรับ–จ่าย / ใบเบิกล่าสุด (ตรวจสอบผลต่าง)') }}</span>
                                    <span class="badge bg-warning text-dark">{{ $varianceItems->count() }} {{ __('รายการมีผลต่าง') }}</span>
                                    <i class="ti ti-chevron-down"></i>
                                </button>
                                @if (in_array($stockCount->status, ['counted', 'verified_pending_approval'], true) && $canReturnToDisbursement)
                                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sendBackDisbursementModal">
                                        <i class="ti ti-arrow-back-up me-1"></i>{{ __('ส่งกลับงานเบิก–จ่าย') }}
                                    </button>
                                @endif
                            </div>
                            <div class="collapse show" id="varianceHistoryCollapse">
                                <div class="card-body" style="max-height: 320px; overflow-y: auto;">
                                    <p class="text-muted small mb-3">
                                        {{ __('แสดงประวัติการรับเข้า–จ่ายออก และใบเบิกล่าสุดของสินค้าที่พบผลต่าง เพื่อใช้ตรวจสอบความถูกต้องของเอกสารก่อนทวนสอบหรืออนุมัติปรับยอด') }}
                                    </p>
                                    @foreach ($varianceItems as $vItem)
                                        @php
                                            $itemMovements = $varianceMovements->get($vItem->stock_item_id, collect());
                                        @endphp
                                        <div class="border rounded p-3 mb-3">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                                <div>
                                                    <span class="fw-semibold">{{ $vItem->stockItem?->equipment_code ?? '-' }}</span>
                                                    — {{ $vItem->stockItem?->name ?? '-' }}
                                                </div>
                                                <div class="d-flex gap-2 align-items-center small">
                                                    <span>{{ __('ยอดระบบ') }}: <strong class="wh-num">{{ $vItem->system_qty }}</strong></span>
                                                    <span>{{ __('ยอดนับจริง') }}: <strong class="wh-num">{{ $vItem->counted_qty }}</strong></span>
                                                    <span class="badge {{ $vItem->diff_qty < 0 ? 'bg-danger' : 'bg-success' }}">
                                                        {{ __('ผลต่าง') }}: {{ $vItem->diff_qty > 0 ? '+' . $vItem->diff_qty : $vItem->diff_qty }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="small mb-2">
                                                <span class="text-muted">{{ __('คำอธิบายผลต่าง') }}:</span>
                                                <span class="{{ empty($vItem->adjustment_reason) ? 'text-muted fst-italic' : 'fw-medium' }}">
                                                    {{ $vItem->adjustment_reason ?: __('ยังไม่ได้ระบุสาเหตุผลต่าง') }}
                                                </span>
                                            </div>
                                            @if ($itemMovements->isNotEmpty())
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-striped align-middle mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>{{ __('วันที่/เวลา') }}</th>
                                                                <th>{{ __('ประเภท') }}</th>
                                                                <th class="text-center">{{ __('จำนวน') }}</th>
                                                                <th>{{ __('เอกสารอ้างอิง / ใบเบิก') }}</th>
                                                                <th>{{ __('หมายเหตุ') }}</th>
                                                                <th>{{ __('ผู้บันทึก') }}</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($itemMovements->take(10) as $mv)
                                                                @php
                                                                    $mvTypeLabel = isset(\App\Models\StockMovement::$types[$mv->type]) ? __(\App\Models\StockMovement::$types[$mv->type]) : ($mv->type === 'adjustment' ? __('ปรับยอดตรวจนับ') : $mv->type);
                                                                    $mvTypeBadge = match ($mv->type) {
                                                                        'receive' => 'success',
                                                                        'issue' => 'danger',
                                                                        'transfer' => 'info',
                                                                        'adjustment' => 'secondary',
                                                                        default => 'light text-dark',
                                                                    };
                                                                @endphp
                                                                <tr>
                                                                    <td class="wh-num small text-nowrap">{{ $mv->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                                                    <td><span class="badge bg-{{ $mvTypeBadge }}">{{ $mvTypeLabel }}</span></td>
                                                                    <td class="text-center wh-num fw-semibold">{{ $mv->quantity }}</td>
                                                                    <td class="small">
                                                                        @if ($mv->stock_requisition_id && $mv->stockRequisition)
                                                                            <a href="{{ route('stock-requisition.show', encrypt($mv->stock_requisition_id)) }}" class="text-decoration-none fw-semibold">
                                                                                {{ $mv->stockRequisition->requisition_no ?? ('REQ #' . $mv->stock_requisition_id) }}
                                                                            </a>
                                                                            <span class="badge bg-light text-dark border ms-1">{{ __(\App\Models\StockRequisition::$statuses[$mv->stockRequisition->status] ?? (string) $mv->stockRequisition->status) }}</span>
                                                                            @php $mvLines = $mv->stockRequisition->items->where('stock_item_id', $mv->stock_item_id); @endphp
                                                                            <div class="text-muted">
                                                                                {{ __('จ่าย') }} {{ $mvLines->sum(fn ($line) => $mv->stockRequisition->issuedQtyFor($line)) }},
                                                                                {{ $mvLines->whereNotNull('received_qty')->isEmpty() ? __('ผู้รับยังไม่ยืนยัน') : __('ผู้รับยืนยัน') . ' ' . $mvLines->sum('received_qty') }}
                                                                            </div>
                                                                        @elseif ($mv->goods_receipt_id && $mv->goodsReceipt)
                                                                            <span class="fw-semibold">{{ $mv->goodsReceipt->reference_no ?? ('GR #' . $mv->goods_receipt_id) }}</span>
                                                                        @elseif (!empty($mv->reference))
                                                                            <span>{{ $mv->reference }}</span>
                                                                        @else
                                                                            -
                                                                        @endif
                                                                    </td>
                                                                    <td class="small">{{ $mv->note ?? '-' }}</td>
                                                                    <td class="small">{{ $mv->creator?->name ?? '-' }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @else
                                                <div class="text-muted small">{{ __('ไม่มีประวัติเคลื่อนไหวล่าสุดสำหรับสินค้านี้') }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-12">
            @include('stock-count._history')
        </div>
    </div>

    @if (in_array($stockCount->status, ['counted', 'verified_pending_approval'], true) && $canHoldCount)
        <div class="modal fade" id="rejectCountModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('stock-count.recount', $stockCount->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $stockCount->status === 'verified_pending_approval' ? __('ไม่อนุมัติปรับยอด และให้นับใหม่') : __('ส่งกลับใบตรวจนับให้นับใหม่') }}</h5>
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
                            <h5 class="modal-title">{{ __('พักรายการ (รอตรวจสอบ)') }}</h5>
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
    @if (in_array($stockCount->status, ['counted', 'verified_pending_approval'], true) && $canReturnToDisbursement)
        @if ($hasVariance)
            <div class="modal fade wh-modal-safe" id="sendBackDisbursementModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('stock-count.hold-adjustment', $stockCount->id) }}">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">{{ __('ส่งกลับงานเบิก–จ่าย') }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted mb-2">
                                    {{ __('ระบบจะพักรายการตรวจนับนี้ไว้ตรวจสอบ เพื่อให้ทีมคลังตรวจสอบและแก้ไขใบเบิก/ผลรับ–จ่ายที่เกี่ยวข้องก่อนดำเนินการต่อ') }}
                                </p>
                                <input type="hidden" name="disbursement_issue" value="1">
                                <div class="mb-3">
                                    <label for="faulty_requisition" class="form-label">{{ __('ใบเบิกที่ผิดหรือตกหล่น') }} <span class="text-danger">*</span></label>
                                    <select name="faulty_requisition" id="faulty_requisition" class="form-select" required>
                                        <option value="">{{ __('Select') }}</option>
                                        <option value="missing">{{ __('จ่ายของโดยไม่มีใบเบิก') }}</option>
                                        @foreach ($varianceRequisitions ?? [] as $reqId => $reqNo)
                                            <option value="{{ $reqId }}">{{ $reqNo }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <label for="disbursement_hold_reason" class="form-label">{{ __('สิ่งที่ต้องแก้') }} <span class="text-danger">*</span></label>
                                <textarea name="hold_reason" id="disbursement_hold_reason" rows="3" class="form-control" required></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                                <button type="submit" class="btn btn-primary">{{ __('ยืนยันส่งกลับและพักรายการ') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endif
    @if ($canCancelCount)
        <div class="modal fade wh-modal-safe" id="cancelCountModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('stock-count.cancel', $stockCount->id) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('ยกเลิกใบตรวจนับ') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-2">{{ __('ยอดสต็อกไม่เปลี่ยน และคลังที่ระงับไว้จะรับ–จ่ายได้ตามปกติ') }}</p>
                            <label for="cancel_reason" class="form-label">{{ __('เหตุผลการยกเลิก') }}</label>
                            <textarea name="cancel_reason" id="cancel_reason" rows="3" class="form-control" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('ยกเลิกใบตรวจนับ') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
    @if ($stockCount->status === 'on_hold' && $canHoldCount)
        <div class="modal fade wh-modal-safe" id="resumeApprovalModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ $resumeHoldAction }}">
                        @csrf
                        <input type="hidden" name="target_status" value="verified_pending_approval">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('ปลดพัก → ส่งอนุมัติปรับยอด') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-2">
                                {{ __('ยืนยันผลการตรวจสอบและส่งใบตรวจนับเข้าสู่ขั้นตอนรออนุมัติปรับยอด (ขั้นที่ 3)') }}
                            </p>
                            <label for="resume_approval_note" class="form-label">{{ __('หมายเหตุผลการตรวจสอบ (ถ้ามี)') }}</label>
                            <textarea name="note" id="resume_approval_note" rows="3" class="form-control" placeholder="{{ __('ระบุผลการตรวจสอบหรือเอกสารที่แก้ไขเรียบร้อยแล้ว') }}"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-info text-white">{{ __('ยืนยันส่งอนุมัติปรับยอด') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal fade wh-modal-safe" id="resumeRecountModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ $resumeHoldAction }}">
                        @csrf
                        <input type="hidden" name="target_status" value="recount">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('ปลดพัก → ส่งกลับให้นับซ้ำ') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label for="resume_recount_note" class="form-label">{{ __('เหตุผล/คำแนะนำสำหรับการนับซ้ำ') }} <span class="text-danger">*</span></label>
                            <textarea name="note" id="resume_recount_note" rows="3" class="form-control" required placeholder="{{ __('ระบุสิ่งที่แก้ไขแล้วหรือรายการที่ต้องนับซ้ำ') }}"></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('ยืนยันส่งกลับให้นับซ้ำ') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
@push('script-page')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var rows = Array.prototype.slice.call(document.querySelectorAll('[data-count-row]'));
        var search = document.getElementById('count-table-search'), size = document.getElementById('count-table-size');
        var prev = document.getElementById('count-table-prev'), next = document.getElementById('count-table-next');
        var info = @json(__('แสดง :from–:to จาก :total รายการ')), empty = @json(__('ไม่พบรายการที่ตรงกับตัวกรอง'));
        var filter = 'all', page = 0;

        function draw() {
            var term = search.value.trim().toLowerCase();
            var found = rows.filter(function (row) {
                var fits = filter === 'all' || (filter === 'unexplained' ? row.dataset.unexplained === '1' : row.dataset.state === filter);
                return fits && row.dataset.search.indexOf(term) !== -1;
            });
            var per = Number(size.value) || found.length || 1, last = Math.max(0, Math.ceil(found.length / per) - 1);
            page = Math.min(page, last);
            var from = page * per, shown = found.slice(from, from + per);
            rows.forEach(function (row) { row.hidden = true; });
            shown.forEach(function (row) { row.hidden = false; });
            document.getElementById('count-table-info').textContent = found.length
                ? info.replace(':from', from + 1).replace(':to', from + shown.length).replace(':total', found.length)
                : empty;
            document.getElementById('count-table-pager').hidden = last === 0;
            prev.disabled = page === 0;
            next.disabled = page === last;
        }
        document.querySelectorAll('[data-count-filter]').forEach(function (button, i, buttons) {
            button.addEventListener('click', function () {
                filter = button.dataset.countFilter;
                page = 0;
                buttons.forEach(function (b) {
                    b.classList.toggle('btn-primary', b === button);
                    b.classList.toggle('btn-outline-primary', b !== button);
                    b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
                });
                draw();
            });
        });
        search.addEventListener('input', function () { page = 0; draw(); });
        size.addEventListener('change', function () { page = 0; draw(); });
        prev.addEventListener('click', function () { page--; draw(); });
        next.addEventListener('click', function () { page++; draw(); });
        draw();

        document.querySelectorAll('[data-bulk-cause]').forEach(function (button) {
            button.addEventListener('click', function () {
                var bulk = document.getElementById('bulk-cause'), text = bulk.value.trim();
                if (!text) { bulk.focus(); return; }
                document.querySelectorAll('[data-cause]').forEach(function (input) {
                    if (button.dataset.bulkCause === 'all' || !input.value.trim()) input.value = text;
                });
            });
        });
    });
</script>
@endpush
