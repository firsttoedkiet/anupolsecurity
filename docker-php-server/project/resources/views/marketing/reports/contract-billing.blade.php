@extends('layouts.app')

@section('page-title')
    {{ __('Contract vs Billed vs Received Report') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('Contract vs Billed vs Received Report') }}</li>
@endsection

@section('content')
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
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-navy">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('มูลค่าสัญญารวม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['contract_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-file-text"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-sky">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ยอดวางบิลรวม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['billed_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-file-invoice"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-green">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ยอดรับเงินจริงรวม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['received_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-cash"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-danger">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ยอดค้างรับคงเหลือ') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['outstanding_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-alert-circle"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.reports.contract-billing') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1" for="report_status">{{ __('Contract Status') }}</label>
                    <select name="status" id="report_status" class="form-control basic-select">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="draft" {{ ($statusFilter ?? '') === 'draft' ? 'selected' : '' }}>{{ __('Draft') }}</option>
                        <option value="published" {{ ($statusFilter ?? '') === 'published' ? 'selected' : '' }}>{{ __('Published') }}</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn mkt-btn-navy">
                        <i class="ti ti-filter"></i>{{ __('Filter') }}
                    </button>
                    <a href="{{ route('marketing.reports.contract-billing') }}" class="btn mkt-btn-ghost">
                        {{ __('Reset') }}
                    </a>
                </div>
                <div class="col-md-4 d-flex gap-2 justify-content-md-end flex-wrap">
                    @if (\Illuminate\Support\Facades\Route::has('marketing.reports.contract-billing.export-pdf'))
                        <a href="{{ route('marketing.reports.contract-billing.export-pdf', array_filter(['status' => $statusFilter ?? null])) }}" class="btn btn-outline-danger">
                            <i class="ti ti-file-type-pdf me-1"></i>{{ __('Export PDF') }}
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('marketing.reports.contract-billing.export-excel'))
                        <a href="{{ route('marketing.reports.contract-billing.export-excel', array_filter(['status' => $statusFilter ?? null])) }}" class="btn mkt-btn-primary">
                            <i class="ti ti-file-spreadsheet"></i>{{ __('Export Excel') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card mkt-card mkt-no-dt-buttons">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mkt-card-title mb-0"><i class="ti ti-report-money"></i>{{ __('ตารางเปรียบเทียบยอดสัญญา การวางบิล และยอดรับจริง') }}</h5>
            <span class="mkt-badge mkt-badge-teal">{{ number_format($rows->count()) }} {{ __('รายการ') }}</span>
        </div>
        <div class="card-body p-0">
            @if ($rows->isEmpty())
                <div class="mkt-empty-state p-4">
                    <div class="mkt-empty-icon"><i class="ti ti-file-off"></i></div>
                    <div class="mkt-empty-title">{{ __('ไม่พบข้อมูลสัญญา') }}</div>
                </div>
            @else
                <div class="table-responsive mkt-sticky-table-wrap">
                    <table id="contractBillingTable" data-sticky-pager="contractBillingPager" class="table table-hover table-striped align-middle mkt-table-compact advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('เลขที่สัญญา') }}</th>
                                <th>{{ __('ลูกค้า') }}</th>
                                <th class="text-center">{{ __('วันบิล') }}</th>
                                <th class="text-end">{{ __('มูลค่าสัญญา') }}</th>
                                <th class="text-end">{{ __('ยอดวางบิล') }}</th>
                                <th class="text-end">{{ __('รับเงินจริง') }}</th>
                                <th class="text-end">{{ __('ค้างรับ') }}</th>
                                <th class="text-center">{{ __('ใบวางบิล/ใบเสร็จ') }}</th>
                                <th>{{ __('การเชื่อมโยง') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold mkt-num">{{ $row->contract_no ?? ('#' . $row->id) }}</td>
                                    <td class="mkt-wrap-col">{{ $row->employer_company_name ?? '-' }}</td>
                                    <td class="text-center mkt-num">{{ $row->billing_day ?? '-' }}</td>
                                    <td class="text-end mkt-num">{{ number_format((float) $row->contract_total, 2) }}</td>
                                    <td class="text-end mkt-num">{{ number_format((float) $row->billed_total, 2) }}</td>
                                    <td class="text-end mkt-num text-success fw-semibold">{{ number_format((float) $row->received_total, 2) }}</td>
                                    <td class="text-end mkt-num {{ (float) $row->outstanding_total > 0 ? 'text-danger fw-semibold' : '' }}">{{ number_format((float) $row->outstanding_total, 2) }}</td>
                                    <td class="text-center mkt-num">{{ $row->invoice_count }} / {{ $row->receipt_count }}</td>
                                    <td>
                                        @if ($row->invoice_count === 0)
                                            <span class="mkt-badge mkt-badge-slate">{{ __('No Invoice') }}</span>
                                        @elseif ($row->used_fallback)
                                            <span class="mkt-badge mkt-badge-amber">{{ __('Matched by Client') }}</span>
                                        @else
                                            <span class="mkt-badge mkt-badge-green">{{ __('Direct Link') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div id="contractBillingPager" class="mkt-table-pager" data-total-count="{{ $rows->count() }}">
                    <div class="small text-muted" data-pager-info>
                        {{ __('ทั้งหมด') }} {{ number_format($rows->count()) }} {{ __('รายการ') }}
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <label class="small text-muted mb-0 d-flex align-items-center gap-1">
                            <span>{{ __('แสดง') }}</span>
                            <select class="form-select form-select-sm" style="width: auto;" data-pager-size aria-label="{{ __('จำนวนรายการต่อหน้า') }}">
                                <option value="25" selected>25</option>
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
            @endif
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
            var pageSize = sizeEl ? parseInt(sizeEl.value, 10) : 25;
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
