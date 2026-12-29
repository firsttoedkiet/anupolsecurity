@extends('layouts.app')

@section('page-title')
    {{ __('ส่งต่อเปิดหน่วยงานใหม่และสำรวจหน้างาน') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('ส่งต่อเปิดหน่วยงานใหม่') }}</li>
@endsection

@section('content')
    @php
        $canOperateSurvey = \App\Services\Marketing\MarketingWorkflowLogService::isOperationsStaff(auth()->user());
        $isOpOrAdmin = $canOperateSurvey;
    @endphp
<style>
    .mkt-sticky-table-wrap {
        max-height: 62vh;
        overflow-y: auto;
        overflow-x: auto;
        position: relative;
        border-top: 1px solid #e9ecef;
        border-bottom: 1px solid #e9ecef;
    }
    .mkt-sticky-table-wrap table {
        margin-bottom: 0;
    }
    .mkt-sticky-table-wrap thead th,
    .mkt-sticky-table-wrap .dataTables_scrollHead {
        position: sticky;
        top: 0;
        z-index: 2;
        background-color: #f8fafc;
        box-shadow: inset 0 -1px 0 #dee2e6;
    }
    .mkt-sticky-table-wrap .dataTables_scrollHead {
        z-index: 3;
    }
    .mkt-table-pager {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 1.25rem;
        border-top: 1px solid #e9ecef;
        background-color: #fcfcfd;
    }
</style>
<div class="mkt-page">
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4 col-xl">
            <div class="card mkt-stat-card mkt-accent-navy">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('หน่วยงานทั้งหมด') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['total_sites'] ?? 0) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-map-pin"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card mkt-stat-card mkt-accent-amber">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('รอ OP จัดตารางเวร') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['pending_op'] ?? 0) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-clock"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card mkt-stat-card mkt-accent-green">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('จัดตารางเวรแล้ว') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['op_scheduled'] ?? 0) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-circle-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card mkt-stat-card mkt-accent-sky">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('คำขอสำรวจค้าง') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['open_surveys'] ?? 0) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-clipboard-list"></i></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card mkt-stat-card mkt-accent-teal">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ใบขอกำลังพล') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['personnel_requests'] ?? 0) }}</div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-users"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Clean Single-Row Filter Bar --}}
    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.handoff.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">{{ __('ลูกค้า') }}</label>
                    <select name="client_id" class="form-control basic-select" onchange="this.form.submit()">
                        <option value="">{{ __('ลูกค้าทั้งหมด') }}</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" {{ (int) $filterClientId === (int) $client->id ? 'selected' : '' }}>
                                {{ $client->users->name ?? (__('Client') . ' #' . $client->id) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">{{ __('สถานะจัดเวร OP') }}</label>
                    <select name="handoff_status" class="form-control basic-select" onchange="this.form.submit()">
                        <option value="">{{ __('ทุกสถานะ') }}</option>
                        <option value="pending" {{ $filterHandoffStatus === 'pending' ? 'selected' : '' }}>{{ __('รอ OP จัดตารางเวร') }}</option>
                        <option value="op_scheduled" {{ $filterHandoffStatus === 'op_scheduled' ? 'selected' : '' }}>{{ __('จัดตารางเวรแล้ว') }}</option>
                    </select>
                </div>
                <div class="col-md-5 d-flex gap-2 flex-wrap justify-content-md-end">
                    @if ($isOpOrAdmin && \Illuminate\Support\Facades\Route::has('operations.v24.surveys.index'))
                        <a href="{{ route('operations.v24.surveys.index', ['tab' => 'handoffs']) }}" class="btn mkt-btn-navy">
                            <i class="ti ti-building-community"></i>{{ __('ศูนย์งานเปิดหน่วยงาน (OP)') }}
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('stock-requisition.new-site-check'))
                        <a href="{{ route('stock-requisition.new-site-check') }}" class="btn mkt-btn-ghost">
                            <i class="ti ti-package"></i>{{ __('ตรวจสต็อกคลังสินค้า') }}
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('site-survey-info.create'))
                        <a href="{{ route('site-survey-info.create') }}" class="btn mkt-btn-primary">
                            <i class="ti ti-circle-plus"></i>{{ __('สร้างคำขอสำรวจหน้างาน') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-sm-12">
            <div class="card mkt-card table-card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mkt-card-title mb-0"><i class="ti ti-building-community"></i>{{ __('รายการส่งต่อเปิดหน่วยงานใหม่') }}</h5>
                    <span class="mkt-badge mkt-badge-teal">{{ number_format($locations->count()) }} {{ __('หน่วยงาน') }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="dt-responsive table-responsive mkt-sticky-table-wrap">
                        <table id="handoffLocationsTable" data-sticky-pager="handoffLocationsPager" class="table table-hover mkt-table-compact advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                                    <th>{{ __('สัญญา') }}</th>
                                    <th>{{ __('ใบขอกำลังพล') }}</th>
                                    <th>{{ __('สำรวจหน้างาน') }}</th>
                                    <th>{{ __('สต็อกคลัง') }}</th>
                                    <th>{{ __('สถานะจัดเวร OP') }}</th>
                                    <th class="text-end">{{ __('จัดการ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($locations as $loc)
                                    @php
                                        $contract = ($contractsByLocation[$loc->id] ?? collect())->first()
                                            ?? ($contractsByClient[$loc->client_id] ?? collect())->first();
                                        $pr = ($prByLocation[$loc->id] ?? collect())->first()
                                            ?? ($contract ? ($prByContract[$contract->id] ?? collect())->first() : null);
                                        $survey = ($surveysByLocation[$loc->id] ?? collect())->first();
                                        $isScheduled = ($loc->handoff_status ?? null) === 'op_scheduled';
                                    @endphp
                                    <tr>
                                        <td class="mkt-wrap-col">
                                            <div class="fw-semibold">{{ $loc->site_name ?: ($loc->location ?: (__('หน่วยงาน') . ' #' . $loc->id)) }}</div>
                                            <small class="text-muted">{{ $loc->client->users->name ?? (__('Client') . ' #' . $loc->client_id) }}</small>
                                        </td>
                                        <td>
                                            @if ($contract)
                                                <div class="small fw-semibold">{{ $contract->contract_no }}</div>
                                                <span class="mkt-badge {{ $contract->status === 'published' ? 'mkt-badge-green' : 'mkt-badge-slate' }}">
                                                    {{ $contract->status === 'published' ? __('เผยแพร่แล้ว') : __('ร่าง') }}
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($pr)
                                                <div class="small">{{ __('ใบขอกำลังพล') }} #{{ $pr->id }} ({{ (int) $pr->qty_security_guard_male + (int) $pr->qty_security_guard_female }})</div>
                                                <span class="mkt-badge mkt-badge-sky">{{ __(\Illuminate\Support\Str::headline($pr->status ?? 'draft')) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($survey)
                                                @php
                                                    $svStatus = $survey->status ?? 'requested';
                                                    $svBadge = $svStatus === 'returned' ? 'mkt-badge-green' : ($svStatus === 'scheduled' ? 'mkt-badge-sky' : 'mkt-badge-amber');
                                                @endphp
                                                <div class="small">{{ $survey->survey_no ?: ('#' . $survey->id) }}</div>
                                                <span class="mkt-badge {{ $svBadge }}">{{ __(\Illuminate\Support\Str::headline($svStatus)) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if (\Illuminate\Support\Facades\Route::has('stock-requisition.new-site-check'))
                                                <a href="{{ route('stock-requisition.new-site-check', ['client_location_id' => $loc->id]) }}"
                                                   class="btn btn-sm mkt-btn-ghost py-1 px-2" title="{{ __('ตรวจสต็อกคลังสินค้า') }}">
                                                    <i class="ti ti-box"></i> {{ __('ตรวจสต็อก') }}
                                                </a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($isScheduled)
                                                <span class="mkt-badge mkt-badge-green">{{ __('จัดเวรแล้ว') }}</span>
                                                @if ($loc->op_scheduled_at)
                                                    <div><small class="text-muted">{{ btDate($loc->op_scheduled_at, 'd/m/Y H:i') }}</small></div>
                                                @endif
                                            @else
                                                <span class="mkt-badge mkt-badge-amber">{{ __('รอจัดเวร') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="mkt-actions">
                                                @if ($isOpOrAdmin && $contract && ($contract->customer_sign_status ?? '') === 'signed')
                                                    @if (\Illuminate\Support\Facades\Route::has('operations.v24.contract.work.equipment'))
                                                        <a href="{{ route('operations.v24.contract.work.equipment', $contract->id) }}"
                                                           class="btn btn-sm btn-warning text-dark py-1 px-2"
                                                           data-bs-toggle="tooltip"
                                                           data-bs-placement="top"
                                                           title="{{ __('เบิกอุปกรณ์') }}">
                                                            <i class="ti ti-package"></i> {{ __('เบิกอุปกรณ์') }}
                                                        </a>
                                                    @endif
                                                    @if (\Illuminate\Support\Facades\Route::has('operations.v24.contract.work.manpower'))
                                                        <a href="{{ route('operations.v24.contract.work.manpower', $contract->id) }}"
                                                           class="btn btn-sm mkt-btn-navy py-1 px-2"
                                                           data-bs-toggle="tooltip"
                                                           data-bs-placement="top"
                                                           title="{{ __('ขอกำลังพล') }}">
                                                            <i class="ti ti-users"></i> {{ __('ขอกำลังพล') }}
                                                        </a>
                                                    @endif
                                                @endif
                                                @if ($contract && $contract->status !== 'published' && $contract->canOpenSite())
                                                    <form method="POST" action="{{ route('security-employment-contract.confirm-open-site', $contract->id) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm mkt-btn-navy py-1 px-2">
                                                            {{ __('ยืนยันเปิดหน่วยงาน') }}
                                                        </button>
                                                    </form>
                                                @endif
                                                @if (!$isScheduled)
                                                    <form method="POST" action="{{ route('client-user-assignment.mark-schedule-complete', $loc->id) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm mkt-btn-primary py-1 px-2">
                                                            {{ __('จัดเวรเสร็จ') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div id="handoffLocationsPager" class="mkt-table-pager" data-total-count="{{ $locations->count() }}">
                        <div class="small text-muted" data-pager-info>
                            {{ __('ทั้งหมด') }} {{ number_format($locations->count()) }} {{ __('หน่วยงาน') }}
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <label class="small text-muted mb-0 d-flex align-items-center gap-1">
                                <span>{{ __('แสดง') }}</span>
                                <select class="form-select form-select-sm" style="width: auto;" data-pager-size aria-label="{{ __('จำนวนรายการต่อหน้า') }}">
                                    <option value="20" selected>20</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                    <option value="0">{{ __('ทั้งหมด') }}</option>
                                </select>
                            </label>
                            <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('เปลี่ยนหน้า') }}">
                                <button type="button" class="btn btn-outline-secondary" data-pager-prev>{{ __('ก่อนหน้า') }}</button>
                                <span class="btn btn-outline-secondary disabled" data-pager-page>1 / 1</span>
                                <button type="button" class="btn btn-outline-secondary" data-pager-next>{{ __('ถัดไป') }}</button>
                            </div>
                        </div>
                    </div>
                    @if ($locations instanceof \Illuminate\Pagination\AbstractPaginator && $locations->hasPages())
                        <div class="d-flex justify-content-end px-3 pb-3">
                            {{ $locations->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('ความคืบหน้าการสำรวจหน้างาน') }}</h5>
                    <span class="mkt-badge mkt-badge-sky">{{ number_format($surveys->count()) }} {{ __('รายการ') }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="dt-responsive table-responsive mkt-sticky-table-wrap">
                        <table id="handoffSurveysTable" data-sticky-pager="handoffSurveysPager" class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Survey No') }}</th>
                                    <th>{{ __('Establishment / Unit') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Appointment') }}</th>
                                    <th>{{ __('Guards / Shift') }}</th>
                                    <th>{{ __('Next Step') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($surveys as $sv)
                                    @php
                                        $svStatus = $sv->status ?? 'requested';
                                        $svBadge = $svStatus === 'returned' ? 'bg-success' : ($svStatus === 'scheduled' ? 'bg-primary' : 'bg-warning text-dark');
                                    @endphp
                                    <tr>
                                        <td>
                                            <a href="{{ route('site-survey-info.show', $sv->id) }}">
                                                {{ $sv->survey_no ?: (__('Site Survey') . ' #' . $sv->id) }}
                                            </a>
                                        </td>
                                        <td>
                                            <div>{{ $sv->establishment_name ?: '-' }}</div>
                                            @if ($sv->clientLocation)
                                                <small class="text-muted">{{ $sv->clientLocation->site_name }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $svBadge }}">{{ __(\Illuminate\Support\Str::headline($svStatus)) }}</span>
                                        </td>
                                        <td>
                                            {{ $sv->appointment_at ? btDate($sv->appointment_at, 'd/m/Y H:i') : '-' }}
                                        </td>
                                        <td>
                                            <div>{{ $sv->guard_headcount !== null ? $sv->guard_headcount : '-' }}</div>
                                            <small class="text-muted">{{ $sv->shift_info ?: '-' }}</small>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                @if ($canOperateSurvey && $svStatus === 'requested')
                                                    <form method="POST" action="{{ route('site-survey-info.accept-schedule', $sv->id) }}" class="d-flex align-items-center gap-1">
                                                        @csrf
                                                        <input type="datetime-local" name="appointment_at" class="form-control form-control-sm" required style="max-width: 190px;">
                                                        <button type="submit" class="btn btn-primary btn-sm">{{ __('Schedule') }}</button>
                                                    </form>
                                                @elseif ($canOperateSurvey && $svStatus === 'scheduled' && !$sv->patrol_user_id)
                                                    <form method="POST" action="{{ route('site-survey-info.submit-result', $sv->id) }}" class="d-flex align-items-center gap-1 flex-wrap">
                                                        @csrf
                                                        <input type="number" name="guard_headcount" class="form-control form-control-sm" placeholder="{{ __('Guards') }}" min="0" style="max-width: 85px;">
                                                        <input type="text" name="survey_result_notes" class="form-control form-control-sm" placeholder="{{ __('Result notes') }}" style="max-width: 160px;">
                                                        <button type="submit" class="btn btn-success btn-sm">{{ __('Return Result') }}</button>
                                                    </form>
                                                @else
                                                    <a href="{{ route('site-survey-info.show', $sv->id) }}" class="btn btn-outline-info btn-sm">{{ __('View') }}</a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div id="handoffSurveysPager" class="mkt-table-pager" data-total-count="{{ $surveys->count() }}">
                        <div class="small text-muted" data-pager-info>
                            {{ __('ทั้งหมด') }} {{ number_format($surveys->count()) }} {{ __('รายการ') }}
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <label class="small text-muted mb-0 d-flex align-items-center gap-1">
                                <span>{{ __('แสดง') }}</span>
                                <select class="form-select form-select-sm" style="width: auto;" data-pager-size aria-label="{{ __('จำนวนรายการต่อหน้า') }}">
                                    <option value="20" selected>20</option>
                                    <option value="50">50</option>
                                    <option value="100">100</option>
                                    <option value="0">{{ __('ทั้งหมด') }}</option>
                                </select>
                            </label>
                            <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('เปลี่ยนหน้า') }}">
                                <button type="button" class="btn btn-outline-secondary" data-pager-prev>{{ __('ก่อนหน้า') }}</button>
                                <span class="btn btn-outline-secondary disabled" data-pager-page>1 / 1</span>
                                <button type="button" class="btn btn-outline-secondary" data-pager-next>{{ __('ถัดไป') }}</button>
                            </div>
                        </div>
                    </div>
                    @if ($surveys instanceof \Illuminate\Pagination\AbstractPaginator && $surveys->hasPages())
                        <div class="d-flex justify-content-end px-3 pb-3">
                            {{ $surveys->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script-page')
<script>
(function () {
    function initStickyTablePager(tableEl) {
        var pagerId = tableEl.getAttribute('data-sticky-pager');
        var pagerEl = pagerId ? document.getElementById(pagerId) : null;
        if (!pagerEl) return;

        var infoEl = pagerEl.querySelector('[data-pager-info]');
        var sizeEl = pagerEl.querySelector('[data-pager-size]');
        var prevBtn = pagerEl.querySelector('[data-pager-prev]');
        var nextBtn = pagerEl.querySelector('[data-pager-next]');
        var pageEl = pagerEl.querySelector('[data-pager-page]');
        var scrollWrap = tableEl.closest('.mkt-sticky-table-wrap');
        var currentPage = 1;

        function getDataRows() {
            var tbody = tableEl.querySelector('tbody');
            if (!tbody) return [];
            return Array.prototype.slice.call(tbody.querySelectorAll('tr')).filter(function (tr) {
                return !tr.querySelector('td.dataTables_empty');
            });
        }

        function render() {
            var rows = getDataRows();
            var total = rows.length;
            var pageSize = sizeEl ? parseInt(sizeEl.value, 10) : 20;
            var totalPages = pageSize > 0 && total > 0 ? Math.ceil(total / pageSize) : 1;
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            var startIdx = pageSize > 0 ? (currentPage - 1) * pageSize : 0;
            var endIdx = pageSize > 0 ? Math.min(startIdx + pageSize, total) : total;

            rows.forEach(function (tr, idx) {
                tr.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
            });

            if (infoEl) {
                if (total === 0) {
                    infoEl.textContent = @json(__('ไม่พบรายการที่ตรงเงื่อนไข'));
                } else {
                    infoEl.textContent = @json(__('แสดง :from–:to จากทั้งหมด :total รายการ'))
                        .replace(':from', startIdx + 1).replace(':to', endIdx).replace(':total', total);
                }
            }
            if (pageEl) {
                pageEl.textContent = currentPage + ' / ' + totalPages;
            }
            if (prevBtn) prevBtn.disabled = currentPage <= 1;
            if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
        }

        if (sizeEl) {
            sizeEl.addEventListener('change', function () {
                currentPage = 1;
                render();
                if (scrollWrap) scrollWrap.scrollTop = 0;
            });
        }
        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                if (currentPage > 1) {
                    currentPage--;
                    render();
                    if (scrollWrap) scrollWrap.scrollTop = 0;
                }
            });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                currentPage++;
                render();
                if (scrollWrap) scrollWrap.scrollTop = 0;
            });
        }

        if (window.jQuery) {
            window.jQuery(tableEl).on('draw.dt', function () {
                currentPage = 1;
                render();
            });
        }

        render();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('table[data-sticky-pager]').forEach(initStickyTablePager);
    });
})();
</script>
@endpush
