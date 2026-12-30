@extends('layouts.app')

@section('page-title')
    {{ __('Warehouse Overview') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Warehouse Overview') }}</li>
    </ul>
@endsection

@section('content')
    @php
        $kpis = $kpis ?? [];
        $roleFlags = $role_flags ?? [];
        $flow01Queues = collect($flow01_queues ?? []);
        $flow02Prs = collect($flow02_queues['prs'] ?? []);
        $flow02Pos = collect($flow02_queues['pos'] ?? []);
        $flow02Grs = collect($flow02_queues['grs_3way'] ?? []);
        $flow02Total = $flow02Prs->count() + $flow02Pos->count() + $flow02Grs->count();
        $flow03Queues = collect($flow03_queues ?? []);
        $flow04Queues = collect($flow04_queues ?? []);

        $rawAlerts = $low_stock_alerts ?? [];
        if (is_array($rawAlerts) && (array_key_exists('open', $rawAlerts) || array_key_exists('resolved', $rawAlerts))) {
            $openLowAlerts = collect($rawAlerts['open'] ?? []);
            $resolvedLowAlerts = collect($rawAlerts['resolved'] ?? []);
        } else {
            $allLowAlerts = collect($rawAlerts);
            $openLowAlerts = $allLowAlerts->where('status', 'open')->values();
            $resolvedLowAlerts = $allLowAlerts->whereIn('status', ['pr_created', 'reviewed_no_order'])->values();
        }

        $roleBadges = [];
        if (!empty($roleFlags['is_warehouse'])) {
            $roleBadges[] = __('คลังสินค้า');
        }
        if (!empty($roleFlags['is_purchasing'])) {
            $roleBadges[] = __('จัดซื้อ');
        }
        if (!empty($roleFlags['is_finance'])) {
            $roleBadges[] = __('การเงินและบัญชี');
        }
        if (!empty($roleFlags['can_approve'])) {
            $roleBadges[] = __('ผู้อนุมัติ');
        }
        if (empty($roleBadges)) {
            $roleBadges[] = __('ผู้ปฏิบัติงานคลัง');
        }

        $kpiPendingReq = (int) ($kpis['pending_requisitions'] ?? $flow01Queues->count());
        $kpiPendingProc = (int) ($kpis['pending_procurement'] ?? ($flow02Prs->count() + $flow02Pos->count()));
        $kpiPendingRet = (int) ($kpis['pending_uniform_returns'] ?? $flow03Queues->count());
        $kpiPendingCount = (int) ($kpis['pending_stock_counts'] ?? $flow04Queues->count());
        $kpiLowStock = (int) ($kpis['open_low_stock_alerts'] ?? $openLowAlerts->count());
        $kpi3Way = (int) ($kpis['pending_3way_match'] ?? $flow02Grs->count());
    @endphp

    {{-- Operational Command Header --}}
    <div class="wh-dash-header">
        <div>
            <h4 class="wh-dash-title">{{ __('Warehouse Overview') }}</h4>
            <p class="wh-dash-subtitle">
                {{ __('คิวงานคลังสินค้า จัดซื้อ ตรวจรับ และแจ้งเตือนสต็อกต่ำตามสิทธิ์ของคุณ') }}
                <span class="ms-2 d-inline-flex flex-wrap gap-1 align-middle">
                    @foreach ($roleBadges as $rb)
                        <span class="badge bg-light text-dark border fw-normal">{{ $rb }}</span>
                    @endforeach
                </span>
            </p>
        </div>
        <div class="wh-dash-actions">
            @if (Auth::user()->can('manage stock') || Auth::user()->can('create purchase request'))
                <form method="POST" action="{{ route('warehouse.dashboard.check-low-stock') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="ti ti-refresh me-1"></i>{{ __('Check Low Stock Now') }}
                    </button>
                </form>
            @endif
            @if (Gate::check('create stock requisition'))
                <a href="{{ route('stock-requisition.create') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="ti ti-file-plus me-1"></i>{{ __('เปิดใบเบิก') }}
                </a>
            @endif
            @if (Gate::check('create purchase request'))
                <a href="{{ route('purchase-request.create') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="ti ti-shopping-cart-plus me-1"></i>{{ __('สร้างใบขอซื้อ (PR)') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Compact Operational KPI Strip --}}
    <div class="wh-dash-strip" role="region" aria-label="{{ __('สรุปงานค้างคลังสินค้า') }}">
        <div class="wh-dash-kpi" style="--wh-kpi-accent: #1e3a5f;">
            <div class="wh-dash-kpi-label">{{ __('ใบเบิกค้างดำเนินการ') }}</div>
            <div class="wh-dash-kpi-value">{{ number_format($kpiPendingReq) }}</div>
            <div class="wh-dash-kpi-meta">{{ __('Flow 01 เบิกจ่าย') }}</div>
        </div>
        <div class="wh-dash-kpi" style="--wh-kpi-accent: #2563eb;">
            <div class="wh-dash-kpi-label">{{ __('งานจัดซื้อรอดำเนินการ') }}</div>
            <div class="wh-dash-kpi-value">{{ number_format($kpiPendingProc) }}</div>
            <div class="wh-dash-kpi-meta">{{ __('PR และ PO ค้าง') }}</div>
        </div>
        <div class="wh-dash-kpi {{ $kpi3Way > 0 ? 'is-warn' : '' }}" style="--wh-kpi-accent: {{ $kpi3Way > 0 ? '#d97706' : '#cbd5e1' }};">
            <div class="wh-dash-kpi-label">{{ __('รอตรวจเอกสาร / ชำระเงิน') }}</div>
            <div class="wh-dash-kpi-value">{{ number_format($kpi3Way) }}</div>
            <div class="wh-dash-kpi-meta">{{ __('ใบรับของ (GR)') }}</div>
        </div>
        <div class="wh-dash-kpi" style="--wh-kpi-accent: #0d9488;">
            <div class="wh-dash-kpi-label">{{ __('รับคืนชุดมือสองรอส่งบัญชี') }}</div>
            <div class="wh-dash-kpi-value">{{ number_format($kpiPendingRet) }}</div>
            <div class="wh-dash-kpi-meta">{{ __('Flow 03 รับคืนชุด') }}</div>
        </div>
        <div class="wh-dash-kpi" style="--wh-kpi-accent: #475569;">
            <div class="wh-dash-kpi-label">{{ __('ใบตรวจนับสต็อกค้าง') }}</div>
            <div class="wh-dash-kpi-value">{{ number_format($kpiPendingCount) }}</div>
            <div class="wh-dash-kpi-meta">{{ __('Flow 04 ตรวจนับ') }}</div>
        </div>
        <div class="wh-dash-kpi {{ $kpiLowStock > 0 ? 'is-alert' : '' }}" style="--wh-kpi-accent: {{ $kpiLowStock > 0 ? '#b91c1c' : '#15803d' }};">
            <div class="wh-dash-kpi-label">{{ __('แจ้งเตือนสต็อก') }}</div>
            <div class="wh-dash-kpi-value">{{ number_format($kpiLowStock) }}</div>
            <div class="wh-dash-kpi-meta">{{ $kpiLowStock > 0 ? __('หมด :out ถึงจุดสั่ง :low ใกล้ถึง :pre', ['out' => $kpis['out_of_stock_count'] ?? 0, 'low' => $kpis['low_stock_count'] ?? 0, 'pre' => $kpis['pre_reorder_count'] ?? 0]) : __('สต็อกอยู่ในเกณฑ์ปกติ') }}</div>
        </div>
    </div>

    @if ($conditionTotals)
        @include('stock.partials.condition-summary')
    @endif

    {{-- 2-Column Operational Workspace --}}
    <div class="row g-3 align-items-stretch">
        {{-- Left Column: Flow 00 Role-Based Work Queue --}}
        <div class="col-12 col-xl-7">
            <div class="wh-dash-panel">
                <div class="wh-dash-panel-head">
                    <h5 class="wh-dash-panel-title">
                        <i class="ti ti-list-check text-primary"></i>
                        {{ __('คิวงานตามกระบวนการคลังสินค้า') }}
                    </h5>
                    <span class="text-muted small">{{ __('แสดงรายการล่าสุดที่ต้องติดตาม') }}</span>
                </div>

                <ul class="nav nav-tabs wh-dash-tabs" id="whQueueTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-flow01-btn" data-bs-toggle="tab" data-bs-target="#tab-flow01" type="button" role="tab">
                            {{ __('เบิกจ่ายสินค้า') }}
                            <span class="wh-dash-tab-count">{{ $flow01Queues->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-flow02-btn" data-bs-toggle="tab" data-bs-target="#tab-flow02" type="button" role="tab">
                            {{ __('จัดซื้อและตรวจรับ') }}
                            <span class="wh-dash-tab-count">{{ $flow02Total }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-flow03-btn" data-bs-toggle="tab" data-bs-target="#tab-flow03" type="button" role="tab">
                            {{ __('รับคืนชุดมือสอง') }}
                            <span class="wh-dash-tab-count">{{ $flow03Queues->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-flow04-btn" data-bs-toggle="tab" data-bs-target="#tab-flow04" type="button" role="tab">
                            {{ __('ตรวจนับสต็อก') }}
                            <span class="wh-dash-tab-count">{{ $flow04Queues->count() }}</span>
                        </button>
                    </li>
                </ul>

                <div class="wh-dash-panel-body tab-content" id="whQueueTabsContent">
                    {{-- Flow 01: Stock Requisitions --}}
                    <div class="tab-pane fade show active" id="tab-flow01" role="tabpanel">
                        @if ($flow01Queues->isEmpty())
                            <div class="wh-dash-empty">
                                <div class="wh-dash-empty-title">{{ __('ไม่มีใบเบิกค้างดำเนินการ') }}</div>
                                <div class="wh-dash-empty-sub">{{ __('ใบเบิกทั้งหมดได้รับการจัดการเรียบร้อยแล้ว หรือเริ่มต้นเปิดใบเบิกรายการใหม่ได้ทันที') }}</div>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    @if (Gate::check('create stock requisition'))
                                        <a href="{{ route('stock-requisition.create') }}" class="btn btn-primary btn-sm">{{ __('เปิดใบเบิก') }}</a>
                                    @endif
                                    <a href="{{ route('stock-requisition.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ดูรายการใบเบิกทั้งหมด') }}</a>
                                </div>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table wh-dash-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('เลขที่เอกสาร') }}</th>
                                            <th>{{ __('ผู้ขอเบิก') }}</th>
                                            <th class="text-center">{{ __('รายการ') }}</th>
                                            <th>{{ __('สถานะ') }}</th>
                                            <th class="text-end">{{ __('จัดการ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($flow01Queues as $req)
                                            @php
                                                $reqBadge = match($req->status) {
                                                    'rejected' => 'danger',
                                                    'partially_disbursed', 'disbursed' => 'primary',
                                                    'pending_executive_approval' => 'info',
                                                    'approved' => 'primary',
                                                    'completed' => 'success',
                                                    'draft' => 'secondary',
                                                    default => 'warning',
                                                };
                                                if (in_array($req->discrepancy_status, ['open', 'reported'], true)) {
                                                    $reqBadge = 'danger';
                                                }
                                            @endphp
                                            <tr>
                                                <td class="fw-semibold wh-num">{{ $req->requisition_no ?? ('REQ-' . $req->id) }}</td>
                                                <td>{{ $req->requester?->name ?? $req->requester_name ?? '-' }}</td>
                                                <td class="text-center wh-num">{{ $req->items?->count() ?? 0 }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $reqBadge }}">
                                                        {{ $req->statusLabel() }}
                                                    </span>
                                                    @if (in_array($req->status, ['submitted', 'pending'], true) && $req->stock_ready_notified_at)
                                                        <span class="badge bg-success ms-1">{{ __('ของเข้าแล้ว รอพิจารณา') }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ route('stock-requisition.show', encrypt($req->id)) }}" class="btn btn-outline-primary btn-sm">
                                                        {{ __('เปิดดู') }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-2 text-end">
                                <a href="{{ route('stock-requisition.index') }}" class="small text-decoration-none">{{ __('ดูรายการใบเบิกทั้งหมด') }}</a>
                            </div>
                        @endif
                    </div>

                    {{-- Flow 02: Procurement (PR / PO / GR 3-Way Match) --}}
                    <div class="tab-pane fade" id="tab-flow02" role="tabpanel">
                        @if ($flow02Total === 0)
                            <div class="wh-dash-empty">
                                <div class="wh-dash-empty-title">{{ __('ไม่มีงานจัดซื้อหรือตรวจรับค้างดำเนินการ') }}</div>
                                <div class="wh-dash-empty-sub">{{ __('ใบขอซื้อ ใบสั่งซื้อ และใบรับของทั้งหมดผ่านการตรวจสอบแล้ว') }}</div>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    @if (Gate::check('create purchase request'))
                                        <a href="{{ route('purchase-request.create') }}" class="btn btn-primary btn-sm">{{ __('สร้างใบขอซื้อ (PR)') }}</a>
                                    @endif
                                    <a href="{{ route('purchase-order.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ไปที่ใบสั่งซื้อ') }}</a>
                                </div>
                            </div>
                        @else
                            {{-- GR Pending 3-Way Match / Payment --}}
                            <div class="wh-dash-subhead">
                                <span>{{ __('ใบรับของรอตรวจเอกสาร / ชำระเงิน') }}</span>
                                <span class="badge bg-light text-dark border wh-num">{{ $flow02Grs->count() }}</span>
                            </div>
                            @if ($flow02Grs->isEmpty())
                                <p class="text-muted small mb-3">{{ __('ไม่มีใบรับของรอตรวจสอบการเงินในขณะนี้') }}</p>
                            @else
                                <div class="table-responsive mb-3">
                                    <table class="table wh-dash-table align-middle">
                                        <thead>
                                            <tr>
                                                <th>{{ __('เลขที่ GR') }}</th>
                                                <th>{{ __('เงื่อนไขชำระ') }}</th>
                                                <th>{{ __('ผลตรวจเอกสาร') }}</th>
                                                <th>{{ __('สถานะชำระ') }}</th>
                                                <th class="text-end">{{ __('จัดการ') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($flow02Grs as $gr)
                                                @php
                                                    $grTerm = $gr->payment_term_type ?? $gr->purchaseOrder?->payment_term_type ?? 'credit';
                                                    $grMatch = $gr->three_way_match_status ?? 'pending';
                                                    $grPay = $gr->payment_status ?? 'unpaid';
                                                    $matchBadge = match($grMatch) {
                                                        'matched' => 'success',
                                                        'on_hold' => 'danger',
                                                        default => 'warning',
                                                    };
                                                    $payBadge = match($grPay) {
                                                        'paid' => 'success',
                                                        'ap_recorded' => 'info',
                                                        default => 'secondary',
                                                    };
                                                @endphp
                                                <tr>
                                                    <td class="fw-semibold wh-num">{{ $gr->reference_no }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ $grTerm === 'cod' ? 'warning text-dark' : 'light text-dark border' }}">
                                                            {{ $grTerm === 'cod' ? __('COD') : __('เครดิต') }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-{{ $matchBadge }}">
                                                            {{ $grMatch === 'matched' ? __('ตรงกันแล้ว') : ($grMatch === 'on_hold' ? __('พักการจ่าย') : __('รอตรวจสอบ')) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-{{ $payBadge }}">
                                                            {{ $grPay === 'paid' ? __('ชำระเงินแล้ว') : ($grPay === 'ap_recorded' ? __('ตั้งเจ้าหนี้แล้ว') : __('ยังไม่ชำระ')) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <a href="{{ route('goods-receipt.show', encrypt($gr->id)) }}" class="btn btn-outline-primary btn-sm">
                                                            {{ __('ตรวจสอบ') }}
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            {{-- Pending PRs --}}
                            <div class="wh-dash-subhead">
                                <span>{{ __('ใบขอสั่งซื้อ (PR) รอพิจารณา') }}</span>
                                <span class="badge bg-light text-dark border wh-num">{{ $flow02Prs->count() }}</span>
                            </div>
                            @if ($flow02Prs->isEmpty())
                                <p class="text-muted small mb-3">{{ __('ไม่มีใบขอสั่งซื้อค้างพิจารณา') }}</p>
                            @else
                                <div class="table-responsive mb-3">
                                    <table class="table wh-dash-table align-middle">
                                        <thead>
                                            <tr>
                                                <th>{{ __('เลขที่ PR') }}</th>
                                                <th>{{ __('ผู้ขอซื้อ / หน่วยงาน') }}</th>
                                                <th>{{ __('สถานะ') }}</th>
                                                <th class="text-end">{{ __('จัดการ') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($flow02Prs as $pr)
                                                <tr>
                                                    <td class="fw-semibold wh-num">{{ $pr->reference_no ?? $pr->document_no }}</td>
                                                    <td>{{ $pr->requester_name ?? $pr->department ?? '-' }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ ['submitted' => 'success', 'rejected' => 'danger'][$pr->status] ?? 'warning' }}">
                                                            {{ $pr->status === 'submitted' ? __('อนุมัติแล้ว รอออกใบสั่งซื้อ') : __(\App\Models\PurchaseRequest::$statuses[$pr->status] ?? $pr->status) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <a href="{{ route('purchase-request.show', encrypt($pr->id)) }}" class="btn btn-outline-primary btn-sm">
                                                            {{ __('เปิดดู') }}
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            {{-- Active / Partial POs --}}
                            <div class="wh-dash-subhead">
                                <span>{{ __('ใบสั่งซื้อ (PO) กำลังดำเนินการ') }}</span>
                                <span class="badge bg-light text-dark border wh-num">{{ $flow02Pos->count() }}</span>
                            </div>
                            @if ($flow02Pos->isEmpty())
                                <p class="text-muted small mb-0">{{ __('ไม่มีใบสั่งซื้อที่รอรับของในขณะนี้') }}</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table wh-dash-table align-middle">
                                        <thead>
                                            <tr>
                                                <th>{{ __('เลขที่ PO') }}</th>
                                                <th>{{ __('ผู้ขาย / ถึง') }}</th>
                                                <th>{{ __('สถานะ') }}</th>
                                                <th class="text-end">{{ __('จัดการ') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($flow02Pos as $po)
                                                <tr>
                                                    <td class="fw-semibold wh-num">{{ $po->reference_no ?? $po->document_no }}</td>
                                                    <td>{{ $po->vendor?->name ?? $po->to ?? '-' }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ in_array($po->status, ['emergency_pending_approval', 'rejected'], true) ? 'danger' : (in_array($po->status, ['pending_executive_approval', 'approved'], true) ? 'info' : ($po->status === 'submitted' ? 'primary' : 'warning')) }}">
                                                            {{ __(\App\Models\PurchaseOrder::$statuses[$po->status] ?? $po->status) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <a href="{{ route('purchase-order.show', encrypt($po->id)) }}" class="btn btn-outline-primary btn-sm">
                                                            {{ __('เปิดดู') }}
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        @endif
                    </div>

                    {{-- Flow 03: Uniform Buyback --}}
                    <div class="tab-pane fade" id="tab-flow03" role="tabpanel">
                        @if ($flow03Queues->isEmpty())
                            <div class="wh-dash-empty">
                                <div class="wh-dash-empty-title">{{ __('ไม่มีรายการรับซื้อคืนชุดที่ค้างอยู่') }}</div>
                                <div class="wh-dash-empty-sub">{{ __('ทุกรายการจ่ายเงินหรือยุติเรียบร้อยแล้ว') }}</div>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    @can('manage stock')
                                        <a href="{{ route('uniform-return.create') }}" class="btn btn-primary btn-sm">{{ __('บันทึกรับคืนชุดมือสอง') }}</a>
                                    @endcan
                                    <a href="{{ route('uniform-return.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ดูประวัติรับคืนทั้งหมด') }}</a>
                                </div>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table wh-dash-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('เลขที่รับคืน') }}</th>
                                            <th>{{ __('พนักงาน') }}</th>
                                            <th class="text-end">{{ __('ยอดรับซื้อคืน') }}</th>
                                            <th>{{ __('สถานะ') }}</th>
                                            <th class="text-end">{{ __('จัดการ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($flow03Queues as $ret)
                                            <tr>
                                                <td class="fw-semibold wh-num">{{ $ret->return_no ?? ('UR-' . $ret->id) }}</td>
                                                <td>{{ $ret->guardUser?->name ?? '-' }}</td>
                                                <td class="text-end wh-num">{{ priceFormat($ret->refund_amount ?? 0) }}</td>
                                                <td>
                                                    <span class="badge bg-warning">
                                                        {{ __($ret->stageLabel()) }}
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ route('uniform-return.show', $ret->id) }}" class="btn btn-outline-primary btn-sm">
                                                        {{ __('เปิดดู') }}
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    {{-- Flow 04: Stock Counts --}}
                    <div class="tab-pane fade" id="tab-flow04" role="tabpanel">
                        @if ($flow04Queues->isEmpty())
                            <div class="wh-dash-empty">
                                <div class="wh-dash-empty-title">{{ __('ไม่มีใบตรวจนับสต็อกค้างดำเนินการ') }}</div>
                                <div class="wh-dash-empty-sub">{{ __('สามารถเปิดรอบตรวจนับสต็อกเพื่อตรวจสอบยอดคงเหลือจริงได้ทุกเมื่อ') }}</div>
                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                    <a href="{{ route('stock-count.create') }}" class="btn btn-primary btn-sm">{{ __('เปิดรอบตรวจนับสต็อก') }}</a>
                                    <a href="{{ route('stock-count.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('ดูรายการตรวจนับทั้งหมด') }}</a>
                                </div>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table wh-dash-table align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('เลขที่ตรวจนับ') }}</th>
                                            <th>{{ __('คลัง') }}</th>
                                            <th>{{ __('วันที่นับ') }}</th>
                                            <th>{{ __('สถานะ') }}</th>
                                            <th class="text-end">{{ __('จัดการ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($flow04Queues as $sc)
                                            @php
                                                $scBadge = match($sc->status) {
                                                    'verified' => 'success',
                                                    'counted' => 'warning',
                                                    'verified_pending_approval' => 'info',
                                                    'on_hold' => 'danger',
                                                    'rejected' => 'danger',
                                                    default => 'secondary',
                                                };
                                            @endphp
                                            <tr>
                                                <td class="fw-semibold wh-num">{{ $sc->count_no ?? ('SC-' . $sc->id) }}</td>
                                                <td>{{ $sc->warehouse?->name ?? '-' }}</td>
                                                <td class="wh-num">{{ $sc->count_date?->format('d/m/Y') ?? '-' }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $scBadge }}">
                                                        {{ $sc->statusLabel() }}
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ route('stock-count.show', $sc->id) }}" class="btn btn-outline-primary btn-sm">
                                                        {{ __('เปิดดู') }}
                                                    </a>
                                                </td>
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

        {{-- Right Column: Flow 00.1 Auto Low-Stock Alert Panel --}}
        <div class="col-12 col-xl-5" id="low-stock-alerts">
            <div class="wh-dash-panel">
                <div class="wh-dash-panel-head">
                    <h5 class="wh-dash-panel-title">
                        <i class="ti ti-alert-triangle text-warning"></i>
                        {{ __('แจ้งเตือนสต็อก') }}
                    </h5>
                    <span class="badge bg-{{ $openLowAlerts->isNotEmpty() ? 'danger' : 'success' }} wh-num">
                        {{ $openLowAlerts->count() }} {{ __('รายการรอตัดสินใจ') }}
                    </span>
                </div>

                <div class="wh-dash-panel-body">
                    @if ($openLowAlerts->isEmpty())
                        <div class="wh-dash-empty mb-3">
                            <div class="wh-dash-empty-title">{{ __('ไม่มีสินค้าต่ำกว่าเกณฑ์ในขณะนี้') }}</div>
                            <div class="wh-dash-empty-sub">{{ __('ระบบจะตรวจเช็กอัตโนมัติทุกวัน หรือกดตรวจสอบสต็อกต่ำทันทีเพื่ออัปเดตล่าสุด') }}</div>
                            @if (Auth::user()->can('manage stock') || Auth::user()->can('create purchase request'))
                                <form method="POST" action="{{ route('warehouse.dashboard.check-low-stock') }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm">
                                        <i class="ti ti-refresh me-1"></i>{{ __('Check Low Stock Now') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @else
                        @php $canCreateLowStockPr = Auth::user()->can('manage stock') || Auth::user()->can('create purchase request'); @endphp
                        <div class="d-flex flex-wrap gap-1 mb-2 px-1" role="group" aria-label="{{ __('กรองตามระดับ') }}">
                            <button type="button" class="btn btn-sm btn-secondary js-alert-level" data-level="" aria-pressed="true">{{ __('ทั้งหมด') }} {{ $openLowAlerts->count() }}</button>
                            @foreach (\App\Models\StockLowAlert::$levels as $levelKey => $levelMeta)
                                <button type="button" class="btn btn-sm btn-outline-secondary js-alert-level" data-level="{{ $levelKey }}" aria-pressed="false">{{ __($levelMeta['label']) }} {{ $openLowAlerts->where('alert_level', $levelKey)->count() }}</button>
                            @endforeach
                        </div>
                        @if ($canCreateLowStockPr)
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 px-1">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="lowStockSelectAll">
                                    <label class="form-check-label small fw-semibold" for="lowStockSelectAll">
                                        {{ __('เลือกทั้งหมด') }}
                                    </label>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm" id="btnOpenLowStockBatchPr" disabled>
                                    <i class="ti ti-shopping-cart-plus me-1"></i>{{ __('เปิด PR รวมที่เลือก') }} (<span id="lowStockSelectedCount">0</span>)
                                </button>
                            </div>
                        @endif
                        <div class="mb-3" style="max-height: 430px; overflow-y: auto; padding-right: 4px;">
                            @foreach ($openLowAlerts as $alert)
                                @php
                                    $itemName = $alert->stockItem?->documentName() ?? __('สินค้า #') . $alert->stock_item_id;
                                    $itemCode = $alert->stockItem?->equipment_code ?? '-';
                                    $currentQty = (int) ($alert->current_qty ?? 0);
                                    $minStock = (int) ($alert->min_stock ?? 0);
                                    $shortfall = max(0, $minStock - $currentQty);
                                    $preReorder = (int) ($alert->pre_reorder_qty ?? 0);
                                    $suggestedOrder = $alert->suggestedOrderQty();
                                    $levelMeta = \App\Models\StockLowAlert::$levels[$alert->alert_level] ?? \App\Models\StockLowAlert::$levels['low_stock'];
                                    // ของมือสองมาจากการรับคืน จึงไม่มีปุ่มสั่งซื้อ
                                    $canOrder = $canCreateLowStockPr && !$alert->stockItem?->isSecondHand();
                                @endphp
                                <div class="wh-dash-alert-item {{ $currentQty <= 0 ? 'is-critical' : '' }}" data-alert-level="{{ $alert->alert_level }}">
                                    <div class="wh-dash-alert-top">
                                        <div class="d-flex align-items-start gap-2">
                                            @if ($canOrder)
                                                <input type="checkbox"
                                                    class="form-check-input mt-1 lowstock-select-cb"
                                                    value="{{ $alert->id }}"
                                                    data-alert-id="{{ $alert->id }}"
                                                    data-item-name="{{ $itemName }}"
                                                    data-item-code="{{ $itemCode }}"
                                                    data-current-qty="{{ $currentQty }}"
                                                    data-min-stock="{{ $minStock }}"
                                                    data-pre-reorder="{{ $preReorder }}"
                                                    data-suggested-qty="{{ $suggestedOrder }}"
                                                    aria-label="{{ __('เลือก') }} {{ $itemName }}">
                                            @endif
                                            <div>
                                                <div class="wh-dash-alert-name">{{ $itemName }}</div>
                                                <div class="wh-dash-alert-code">
                                                    {{ $itemCode }}
                                                    @if ($alert->warehouse)
                                                        — {{ $alert->warehouse->name }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <span class="badge" style="{{ $levelMeta['badge'] }}">{{ __($levelMeta['label']) }}</span>
                                    </div>
                                    <div class="wh-dash-alert-metrics">
                                        <span>{{ __('คงเหลือ') }}: <strong>{{ number_format($currentQty) }}</strong></span>
                                        <span>{{ __('จุดสั่งซื้อ (Min)') }}: <strong>{{ number_format($minStock) }}</strong></span>
                                        <span>{{ __('เตือนล่วงหน้า') }}: <strong>{{ number_format($preReorder) }}</strong></span>
                                        @if ($shortfall > 0)
                                            <span class="wh-dash-alert-shortfall">{{ __('ขาดอีก') }}: {{ number_format($shortfall) }}</span>
                                        @endif
                                    </div>
                                    @if (Auth::user()->can('manage stock') || Auth::user()->can('create purchase request'))
                                        <div class="wh-dash-alert-actions">
                                            @if ($canOrder)
                                            <button type="button"
                                                class="btn btn-primary btn-sm btn-open-lowstock-pr"
                                                data-submit-url="{{ route('warehouse.dashboard.low-stock.create-pr', $alert->id) }}"
                                                data-item-name="{{ $itemName }}"
                                                data-suggested-qty="{{ $suggestedOrder }}">
                                                <i class="ti ti-shopping-cart-plus me-1"></i>{{ __('เปิด PR เติมสต็อก') }}
                                            </button>
                                            @endif
                                            <button type="button"
                                                class="btn btn-outline-secondary btn-sm btn-open-lowstock-review"
                                                data-submit-url="{{ route('warehouse.dashboard.low-stock.mark-reviewed', $alert->id) }}"
                                                data-item-name="{{ $itemName }}">
                                                <i class="ti ti-note me-1"></i>{{ __('บันทึกผลตรวจสอบ (ยังไม่เติม)') }}
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Recent Resolved Alerts --}}
                    @if ($resolvedLowAlerts->isNotEmpty())
                        <div class="wh-dash-subhead">
                            <span>{{ __('ประวัติการจัดการล่าสุด') }}</span>
                            <span class="badge bg-light text-dark border wh-num">{{ $resolvedLowAlerts->count() }}</span>
                        </div>
                        <div style="max-height: 280px; overflow-y: auto; padding-right: 4px;">
                        @foreach ($resolvedLowAlerts as $resolved)
                            <div class="wh-dash-resolved-item">
                                <div>
                                    <div class="fw-semibold text-dark">{{ $resolved->stockItem?->name ?? ('#' . $resolved->stock_item_id) }}</div>
                                    @if ($resolved->status === 'pr_created')
                                        <div class="text-muted">
                                            <span class="badge bg-success me-1">{{ __('เปิด PR แล้ว') }}</span>
                                            @if ($resolved->purchase_request_id)
                                                <a href="{{ route('purchase-request.show', encrypt($resolved->purchase_request_id)) }}" class="text-decoration-none">
                                                    {{ $resolved->purchaseRequest?->reference_no ?? __('ดูใบขอสั่งซื้อ') }}
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <div class="text-muted">
                                            <span class="badge bg-secondary me-1">{{ __('ตรวจสอบแล้ว (ยังไม่เติม)') }}</span>
                                            {{ $resolved->review_notes ?? '-' }}
                                        </div>
                                    @endif
                                </div>
                                <div class="text-muted small wh-num">
                                    {{ $resolved->reviewed_at?->format('d/m/Y H:i') ?? '' }}
                                </div>
                            </div>
                        @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Create PR from Low-Stock Alert --}}
    <div class="modal fade wh-modal-safe" id="lowStockCreatePrModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="" id="lowStockCreatePrForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('เปิด PR เติมสต็อก') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">
                            {{ __('รายการสินค้า') }}: <strong class="text-dark" id="lowStockPrItemName">-</strong>
                        </p>
                        <div class="mb-3">
                            <label for="lowStockOrderQty" class="form-label">{{ __('จำนวนที่ต้องการสั่งซื้อ') }} <span class="text-danger">*</span></label>
                            <input type="number" class="form-control wh-num" id="lowStockOrderQty" name="order_qty" min="1" step="1" value="1" required>
                        </div>
                        <div class="mb-0">
                            <label for="lowStockPrNotes" class="form-label">{{ __('หมายเหตุเพิ่มเติม') }}</label>
                            <textarea class="form-control" id="lowStockPrNotes" name="notes" rows="3" placeholder="{{ __('ระบุเหตุผลหรือความเร่งด่วนในการสั่งซื้อ (ถ้ามี)') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('ยืนยันเปิด PR เติมสต็อก') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal: Mark Low-Stock Alert Reviewed (No Order Yet) --}}
    <div class="modal fade wh-modal-safe" id="lowStockMarkReviewedModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="" id="lowStockMarkReviewedForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('บันทึกผลตรวจสอบ (ยังไม่เติม)') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">
                            {{ __('รายการสินค้า') }}: <strong class="text-dark" id="lowStockReviewItemName">-</strong>
                        </p>
                        <div class="mb-0">
                            <label for="lowStockReviewNotes" class="form-label">{{ __('เหตุผลที่ยังไม่สั่งซื้อเติม') }} <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="lowStockReviewNotes" name="review_notes" rows="3" required placeholder="{{ __('เช่น อยู่ระหว่างรอรับของจาก PO เดิม หรือปรับลดการใช้งานรุ่นนี้') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-secondary">{{ __('บันทึกผลการตรวจสอบ') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal: Batch Create PR from Multiple Low-Stock Alerts --}}
    <div class="modal fade wh-modal-safe" id="lowStockBatchPrModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('warehouse.dashboard.low-stock.create-pr-batch') }}" id="lowStockBatchPrForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('เปิด PR เติมสต็อกรวมหลายรายการ') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive mb-3" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('รายการสินค้า') }}</th>
                                        <th class="text-center" style="width: 90px;">{{ __('คงเหลือ') }}</th>
                                        <th class="text-center" style="width: 130px;">{{ __('เตือนล่วงหน้า / ขั้นต่ำ') }}</th>
                                        <th class="text-center" style="width: 130px;">{{ __('จำนวนสั่งซื้อ') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="lowStockBatchPrBody"></tbody>
                            </table>
                        </div>
                        <div class="mb-0">
                            <label for="lowStockBatchPrNotes" class="form-label">{{ __('หมายเหตุเพิ่มเติม') }}</label>
                            <textarea class="form-control" id="lowStockBatchPrNotes" name="notes" rows="2" placeholder="{{ __('ระบุเหตุผลหรือความเร่งด่วนในการสั่งซื้อ (ถ้ามี)') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('ยืนยันเปิด PR เติมสต็อก') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var prModalEl = document.getElementById('lowStockCreatePrModal');
            var reviewModalEl = document.getElementById('lowStockMarkReviewedModal');
            var batchModalEl = document.getElementById('lowStockBatchPrModal');
            var batchBody = document.getElementById('lowStockBatchPrBody');
            var selectAllCb = document.getElementById('lowStockSelectAll');
            var batchBtn = document.getElementById('btnOpenLowStockBatchPr');
            var selectedCountEl = document.getElementById('lowStockSelectedCount');

            function visibleCheckboxes() {
                return Array.prototype.slice.call(document.querySelectorAll('.lowstock-select-cb')).filter(function (cb) {
                    return !cb.closest('.wh-dash-alert-item').hidden;
                });
            }

            // รายการที่ถูกกรองออกต้องไม่ติดไปกับใบขอซื้อโดยไม่เห็น
            document.querySelectorAll('.js-alert-level').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.querySelectorAll('.js-alert-level').forEach(function (other) {
                        var active = other === button;
                        other.classList.toggle('btn-secondary', active);
                        other.classList.toggle('btn-outline-secondary', !active);
                        other.setAttribute('aria-pressed', String(active));
                    });
                    document.querySelectorAll('[data-alert-level]').forEach(function (row) {
                        row.hidden = button.dataset.level !== '' && row.dataset.alertLevel !== button.dataset.level;
                        var cb = row.querySelector('.lowstock-select-cb');
                        if (row.hidden && cb) { cb.checked = false; }
                    });
                    syncLowStockSelection();
                });
            });

            function syncLowStockSelection() {
                var cbs = visibleCheckboxes();
                var checked = cbs.filter(function (cb) { return cb.checked; });
                if (selectedCountEl) selectedCountEl.textContent = String(checked.length);
                if (batchBtn) batchBtn.disabled = checked.length === 0;
                if (selectAllCb) {
                    selectAllCb.checked = cbs.length > 0 && checked.length === cbs.length;
                    selectAllCb.indeterminate = checked.length > 0 && checked.length < cbs.length;
                }
            }

            if (selectAllCb) {
                selectAllCb.addEventListener('change', function () {
                    visibleCheckboxes().forEach(function (cb) {
                        cb.checked = selectAllCb.checked;
                    });
                    syncLowStockSelection();
                });
            }

            document.querySelectorAll('.lowstock-select-cb').forEach(function (cb) {
                cb.addEventListener('change', syncLowStockSelection);
            });

            if (batchBtn && batchModalEl && batchBody) {
                batchBtn.addEventListener('click', function () {
                    var checked = Array.prototype.slice.call(document.querySelectorAll('.lowstock-select-cb:checked'));
                    if (checked.length === 0) return;
                    batchBody.innerHTML = '';
                    checked.forEach(function (cb) {
                        var aid = cb.getAttribute('data-alert-id');
                        var name = cb.getAttribute('data-item-name') || '-';
                        var code = cb.getAttribute('data-item-code') || '-';
                        var cur = cb.getAttribute('data-current-qty') || '0';
                        var min = cb.getAttribute('data-min-stock') || '0';
                        var sug = cb.getAttribute('data-suggested-qty') || '1';

                        var tr = document.createElement('tr');
                        var tdItem = document.createElement('td');
                        var hiddenId = document.createElement('input');
                        hiddenId.type = 'hidden';
                        hiddenId.name = 'alert_ids[]';
                        hiddenId.value = aid;
                        var strongName = document.createElement('div');
                        strongName.className = 'fw-semibold';
                        strongName.textContent = name;
                        var smallCode = document.createElement('small');
                        smallCode.className = 'text-muted';
                        smallCode.textContent = code;
                        tdItem.appendChild(hiddenId);
                        tdItem.appendChild(strongName);
                        tdItem.appendChild(smallCode);

                        var tdCur = document.createElement('td');
                        tdCur.className = 'text-center wh-num';
                        tdCur.textContent = cur;

                        var tdMin = document.createElement('td');
                        tdMin.className = 'text-center wh-num';
                        tdMin.textContent = (cb.getAttribute('data-pre-reorder') || '0') + ' / ' + min;

                        var tdQty = document.createElement('td');
                        var qtyInput = document.createElement('input');
                        qtyInput.type = 'number';
                        qtyInput.name = 'order_qtys[' + aid + ']';
                        qtyInput.className = 'form-control form-control-sm text-center wh-num';
                        qtyInput.min = '1';
                        qtyInput.step = '1';
                        qtyInput.required = true;
                        qtyInput.value = sug;
                        tdQty.appendChild(qtyInput);

                        tr.appendChild(tdItem);
                        tr.appendChild(tdCur);
                        tr.appendChild(tdMin);
                        tr.appendChild(tdQty);
                        batchBody.appendChild(tr);
                    });
                    var notesEl = document.getElementById('lowStockBatchPrNotes');
                    if (notesEl) notesEl.value = '';
                    new bootstrap.Modal(batchModalEl).show();
                });
            }

            document.querySelectorAll('.btn-open-lowstock-pr').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('lowStockCreatePrForm').setAttribute('action', btn.getAttribute('data-submit-url'));
                    document.getElementById('lowStockPrItemName').textContent = btn.getAttribute('data-item-name') || '-';
                    document.getElementById('lowStockOrderQty').value = btn.getAttribute('data-suggested-qty') || '1';
                    document.getElementById('lowStockPrNotes').value = '';
                    new bootstrap.Modal(prModalEl).show();
                });
            });

            document.querySelectorAll('.btn-open-lowstock-review').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('lowStockMarkReviewedForm').setAttribute('action', btn.getAttribute('data-submit-url'));
                    document.getElementById('lowStockReviewItemName').textContent = btn.getAttribute('data-item-name') || '-';
                    document.getElementById('lowStockReviewNotes').value = '';
                    new bootstrap.Modal(reviewModalEl).show();
                });
            });
        });
    </script>
    @endpush
@endsection
