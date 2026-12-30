@extends('layouts.app')

@section('page-title')
    {{ __('สร้างใบวางบิลแบบชุด (Batch Invoice)') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('Invoice') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('สร้างใบวางบิลแบบชุด') }}</li>
@endsection

@section('content')
<style>
    .cmk-batch-table-wrap {
        max-height: 55vh;
        overflow-y: auto;
        overflow-x: auto;
        position: relative;
        border: 1px solid #e2e8f0;
        border-radius: 0.5rem;
    }
    .cmk-batch-table-wrap table {
        margin-bottom: 0;
    }
    .cmk-batch-table-wrap thead th {
        position: sticky;
        top: 0;
        z-index: 5;
        background-color: #f8fafc;
        box-shadow: inset 0 -1px 0 #cbd5e1;
        white-space: nowrap;
    }
    .cmk-batch-pager {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 0 0;
    }
    .cmk-batch-sticky-footer {
        position: sticky;
        bottom: 0;
        z-index: 20;
        background-color: #ffffff;
        border-top: 2px solid #e2e8f0;
        box-shadow: 0 -6px 18px rgba(15, 23, 42, 0.08);
        padding: 0.9rem 1.25rem;
    }
</style>

<div class="mkt-page">
    <div class="row">
        <div class="col-12">
            <form action="{{ route('invoice-new.batch-store') }}"
                  method="POST"
                  id="batchInvoiceForm"
                  data-confirm-title="{{ __('ยืนยันการสร้างใบวางบิลแบบชุด') }}"
                  data-confirm-desc="{{ __('ต้องการสร้างใบวางบิลสำหรับสัญญาที่เลือกใช่หรือไม่?') }}"
                  data-confirm-label="{{ __('ยืนยันสร้างใบวางบิล') }}"
                  data-confirm-class="btn-success">
                @csrf
                <div class="card mkt-card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mkt-card-title mb-0"><i class="ti ti-files"></i>{{ __('สร้างใบวางบิลแบบชุดตามสัญญาที่ใช้งานอยู่') }}</h5>
                        <a href="{{ route('invoice-new.index') }}" class="btn btn-sm mkt-btn-ghost">
                            <i class="ti ti-arrow-left"></i> {{ __('กลับหน้ารายการ') }}
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">{{ __('วันที่ออกใบวางบิล') }} <span class="text-danger">*</span></label>
                                <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('รอบบริการเริ่มต้น') }}</label>
                                <input type="date" name="period_start_date" class="form-control" value="{{ old('period_start_date', date('Y-m-01')) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('รอบบริการสิ้นสุด') }}</label>
                                <input type="date" name="period_end_date" class="form-control" value="{{ old('period_end_date', date('Y-m-t')) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('เล่มที่') }}</label>
                                <input type="text" name="book_no" class="form-control" value="{{ old('book_no', '001') }}" maxlength="50">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label d-block">{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}</label>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="vat_included" id="batch_vat_yes" value="1" @checked(old('vat_included', '1') == '1')>
                                    <label class="form-check-label" for="batch_vat_yes">{{ __('รวม VAT') }} ({{ (float) config('vat.rate', 0.07) * 100 }}%)</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="vat_included" id="batch_vat_no" value="0" @checked(old('vat_included') == '0')>
                                    <label class="form-check-label" for="batch_vat_no">{{ __('ไม่รวม VAT') }}</label>
                                </div>
                            </div>
                        </div>

                        @if($contracts->isEmpty())
                            <div class="alert alert-info mb-0">
                                {{ __('ยังไม่มีสัญญาว่าจ้างที่เผยแพร่แล้วสำหรับออกใบวางบิลแบบชุด') }}
                            </div>
                        @else
                            @if ($focusId > 0 && !$focusContract)
                                <div class="alert alert-warning">{{ __('ไม่พบสัญญาที่เปิดมา หรือสัญญายังไม่พร้อมวางบิล') }}</div>
                            @elseif ($focusContract?->lastInvoice)
                                <div class="alert alert-warning">
                                    {{ __('สัญญา :no เคยออกใบวางบิลแล้ว กรุณาตรวจรอบบริการก่อนเลือกออกใบใหม่', ['no' => $focusContract->contract_no]) }}
                                </div>
                            @elseif ($focusContract)
                                <div class="alert alert-info">
                                    {{ __('เลือกสัญญา :no ไว้ให้แล้ว กรุณาตรวจรอบบริการและจำนวนคนก่อนสร้างใบวางบิล', ['no' => $focusContract->contract_no]) }}
                                </div>
                            @endif

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                                <div class="d-flex flex-wrap align-items-center gap-3 flex-grow-1">
                                    <input type="search" id="batch_search" class="form-control" style="max-width: 340px;"
                                           placeholder="{{ __('ค้นหาเลขที่สัญญา ลูกค้า หรือหน่วยงาน') }}"
                                           aria-label="{{ __('ค้นหาเลขที่สัญญา ลูกค้า หรือหน่วยงาน') }}">
                                    <div class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input" id="batch_awaiting_only">
                                        <label class="form-check-label" for="batch_awaiting_only">
                                            {{ __('เฉพาะที่การตลาดส่งมา รอออกใบแรก') }} ({{ $awaitingCount }})
                                        </label>
                                    </div>
                                    <div class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input" id="batch_selected_only">
                                        <label class="form-check-label" for="batch_selected_only">
                                            {{ __('แสดงเฉพาะที่เลือกแล้ว') }} (<span id="batch_selected_filter_count">0</span>)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="cmk-batch-table-wrap" id="batchTableScrollWrap">
                                <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mkt-table-compact mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 38px;" class="text-center">
                                                <input type="checkbox" class="form-check-input" id="batch_check_all" title="{{ __('เลือกทั้งหมดในหน้านี้') }}">
                                            </th>
                                            <th>{{ __('เลขที่สัญญา') }}</th>
                                            <th>{{ __('ลูกค้า / หน่วยงาน') }}</th>
                                            <th class="text-center">{{ __('วันบิล') }}</th>
                                            <th class="text-end">{{ __('ยอดสัญญา/ด.') }}</th>
                                            <th class="text-center">{{ __('กำลังพล') }}</th>
                                            <th style="width: 115px;" class="text-center">{{ __('ยืนยันจริง') }}</th>
                                            <th class="text-end">{{ __('ก่อน VAT') }}</th>
                                            <th class="text-end">{{ __('ยอดสุทธิ') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($contracts as $contract)
                                            @php
                                                $contractHeadcount = $contract->contractedHeadcount();
                                                $headcountBreakdown = $contract->headcountBreakdown();
                                                $lastInvoice = $contract->lastInvoice;
                                                $preselected = is_array(old('contract_ids'))
                                                    ? in_array($contract->id, old('contract_ids'))
                                                    : ((int) $contract->id === $focusId && !$lastInvoice);
                                                $baseSubtotal = (float) $contract->subtotal_amount;
                                                if ($baseSubtotal <= 0 && (float) $contract->discount_amount <= 0) {
                                                    $baseSubtotal = (float) $contract->items->sum('price_per_month');
                                                }
                                                if ($baseSubtotal <= 0 && (float) $contract->discount_amount <= 0) {
                                                    $baseSubtotal = (float) $contract->head_team_monthly_fee + (float) $contract->guard_team_monthly_fee;
                                                }
                                                $clientName = $contract->employer_company_name ?: ($contract->client?->users?->name ?? '-');
                                                $siteName = $contract->employerClientLocation?->site_name ?? '';
                                                $billingTerms = $contract->billingTerms();
                                                $billingDay = $billingTerms['day'];
                                                $oldConfirmed = old('confirmed_headcount.' . $contract->id, $contractHeadcount);
                                            @endphp
                                            <tr class="batch-contract-row"
                                                data-search="{{ mb_strtolower($contract->contract_no . ' ' . $clientName . ' ' . $siteName) }}"
                                                data-awaiting="{{ $contract->awaiting_first_invoice ? '1' : '0' }}"
                                                data-base-subtotal="{{ $baseSubtotal }}"
                                                data-base-headcount="{{ $contractHeadcount }}">
                                                <td class="text-center">
                                                    <input type="checkbox"
                                                           class="form-check-input batch-contract-check"
                                                           name="contract_ids[]"
                                                           value="{{ $contract->id }}"
                                                           @checked($preselected)>
                                                </td>
                                                <td class="fw-semibold mkt-num">
                                                    {{ $contract->contract_no ?: ('#' . $contract->id) }}
                                                    @if ($contract->awaiting_first_invoice)
                                                        <div><span class="mkt-badge mkt-badge-amber">{{ __('การตลาดส่งมาแล้ว รอออกใบ') }}</span></div>
                                                    @elseif ($lastInvoice)
                                                        <div class="small text-muted fw-normal">
                                                            {{ __('ใบล่าสุด') }} {{ $lastInvoice->ref_no ?: invoiceNewPrefix() . $lastInvoice->invoice_prefix_id }}
                                                            ({{ $lastInvoice->invoice_date?->format('d/m/Y') ?? '-' }})
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="mkt-wrap-col">
                                                    <div class="fw-semibold">{{ $clientName }}</div>
                                                    @if($siteName !== '')
                                                        <small class="text-muted">{{ __('หน่วยงาน') }}: {{ $siteName }}</small>
                                                    @endif
                                                    @if ($billingTerms['condition'])
                                                        <div class="small text-muted">{{ __('เงื่อนไขวางบิล') }}: {{ $billingTerms['condition'] }}</div>
                                                    @endif
                                                    @if ((float) $contract->discount_amount > 0)
                                                        <div class="small text-success">{{ __('หักส่วนลดตามสัญญาแล้ว') }} {{ number_format((float) $contract->discount_amount, 2) }}</div>
                                                    @endif
                                                </td>
                                                <td class="text-center mkt-num">
                                                    {{ $billingDay ? (__('วันที่') . ' ' . $billingDay) : '-' }}
                                                    @if ($billingTerms['cycle'])
                                                        <div class="small text-muted">{{ \App\Support\BillingCycleCatalog::label($billingTerms['cycle']) }}</div>
                                                    @endif
                                                </td>
                                                <td class="text-end mkt-num">{{ number_format($baseSubtotal, 2) }}</td>
                                                <td class="text-center mkt-num">
                                                    {{ $contractHeadcount }}
                                                    @if ($headcountBreakdown !== '')
                                                        <div class="small text-muted">{{ $headcountBreakdown }}</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <input type="number"
                                                           name="confirmed_headcount[{{ $contract->id }}]"
                                                           class="form-control form-control-sm text-center batch-confirmed-headcount"
                                                           min="0"
                                                           step="1"
                                                           value="{{ $oldConfirmed }}">
                                                </td>
                                                <td class="text-end mkt-num batch-row-subtotal">{{ number_format($baseSubtotal, 2) }}</td>
                                                <td class="text-end mkt-num fw-semibold batch-row-total">{{ number_format($baseSubtotal, 2) }}</td>
                                            </tr>
                                        @endforeach
                                        <tr id="batch_no_match" class="d-none">
                                            <td colspan="9" class="text-center text-muted py-4">{{ __('ไม่พบสัญญาที่ตรงกับการค้นหา') }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                </div>
                            </div>

                            {{-- CMK-25: Pagination Bar --}}
                            <div class="cmk-batch-pager" id="batchTablePager">
                                <div class="small text-muted" id="batchPagerInfo"></div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <label class="small text-muted mb-0 d-flex align-items-center gap-1">
                                        <span>{{ __('แสดง') }}</span>
                                        <select class="form-select form-select-sm" style="width: auto;" id="batchPagerSize" aria-label="{{ __('จำนวนรายการต่อหน้า') }}">
                                            <option value="25" selected>25</option>
                                            <option value="50">50</option>
                                            <option value="100">100</option>
                                            <option value="0">{{ __('ทั้งหมด') }}</option>
                                        </select>
                                    </label>
                                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('เปลี่ยนหน้า') }}">
                                        <button type="button" class="btn btn-outline-secondary" id="batchPagerPrev">{{ __('ก่อนหน้า') }}</button>
                                        <span class="btn btn-outline-secondary disabled" id="batchPagerPage">1 / 1</span>
                                        <button type="button" class="btn btn-outline-secondary" id="batchPagerNext">{{ __('ถัดไป') }}</button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- CMK-25: Sticky Bottom Action Bar (Always reachable without scrolling to bottom) --}}
                    <div class="card-footer cmk-batch-sticky-footer d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="small">
                            {{ __('เลือกแล้ว') }} <strong id="batch_selected_count" class="text-primary">0</strong> {{ __('สัญญา') }} |
                            {{ __('รวมก่อน VAT') }}: <strong id="batch_sum_subtotal">0.00</strong> {{ __('บาท') }} |
                            {{ __('VAT') }}: <strong id="batch_sum_vat">0.00</strong> {{ __('บาท') }} |
                            {{ __('รวมสุทธิ') }}: <strong id="batch_sum_grand" class="text-success fs-6">0.00</strong> {{ __('บาท') }}
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('invoice-new.index') }}" class="btn btn-secondary">{{ __('ยกเลิก') }}</a>
                            <button type="submit" id="batch_submit_btn" class="btn btn-success" disabled>
                                <i class="ti ti-file-invoice me-1"></i>{{ __('สร้างใบวางบิลที่เลือก') }}
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@include('marketing.partials.confirm-submit-modal')
@endsection

@push('script-page')
<script>
    (function ($) {
        var currentPage = 1;
        var i18nShowing = @json(__('แสดง'));
        var i18nOf = @json(__('จากทั้งหมด'));
        var i18nItems = @json(__('รายการ'));
        var i18nNoMatch = @json(__('ไม่พบสัญญาที่ตรงกับการค้นหา'));

        function formatMoney(num) {
            return AnupolMoney.format(num);
        }

        function syncCheckAllState() {
            var $visibleChecks = $('.batch-contract-row:not(.d-none) .batch-contract-check');
            var totalVisible = $visibleChecks.length;
            var checkedVisible = $visibleChecks.filter(':checked').length;
            var checkAllEl = document.getElementById('batch_check_all');
            if (!checkAllEl) return;
            checkAllEl.checked = totalVisible > 0 && checkedVisible === totalVisible;
            checkAllEl.indeterminate = checkedVisible > 0 && checkedVisible < totalVisible;
        }

        function applyFiltersAndPagination() {
            var keyword = String($('#batch_search').val() || '').trim().toLowerCase();
            var awaitingOnly = $('#batch_awaiting_only').is(':checked');
            var selectedOnly = $('#batch_selected_only').is(':checked');
            var pageSize = parseInt($('#batchPagerSize').val(), 10);
            if (isNaN(pageSize)) pageSize = 25;

            var matchedRows = [];
            $('.batch-contract-row').each(function () {
                var $row = $(this);
                var isChecked = $row.find('.batch-contract-check').is(':checked');
                var match = String($row.data('search')).indexOf(keyword) !== -1
                    && (!awaitingOnly || String($row.data('awaiting')) === '1')
                    && (!selectedOnly || isChecked);
                if (match) {
                    matchedRows.push($row);
                } else {
                    $row.addClass('d-none');
                }
            });

            var total = matchedRows.length;
            var totalPages = (pageSize > 0 && total > 0) ? Math.ceil(total / pageSize) : 1;
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            var startIdx = pageSize > 0 ? (currentPage - 1) * pageSize : 0;
            var endIdx = pageSize > 0 ? Math.min(startIdx + pageSize, total) : total;

            matchedRows.forEach(function ($row, idx) {
                if (idx >= startIdx && idx < endIdx) {
                    $row.removeClass('d-none');
                } else {
                    $row.addClass('d-none');
                }
            });

            $('#batch_no_match').toggleClass('d-none', total > 0);

            if (total === 0) {
                $('#batchPagerInfo').text(i18nNoMatch);
            } else {
                $('#batchPagerInfo').text(i18nShowing + ' ' + (startIdx + 1) + '–' + endIdx + ' ' + i18nOf + ' ' + total + ' ' + i18nItems);
            }
            $('#batchPagerPage').text(currentPage + ' / ' + totalPages);
            $('#batchPagerPrev').prop('disabled', currentPage <= 1);
            $('#batchPagerNext').prop('disabled', currentPage >= totalPages);

            syncCheckAllState();
        }

        function recalcBatchPreview() {
            var vatIncluded = $('input[name="vat_included"]:checked').val() === '1';
            var vatRate = {{ (float) config('vat.rate', 0.07) }};
            var selectedCount = 0;
            var sumSub = 0;
            var sumVat = 0;
            var sumGrand = 0;

            $('.batch-contract-row').each(function () {
                var $row = $(this);
                var checked = $row.find('.batch-contract-check').is(':checked');
                var baseSub = parseFloat($row.data('base-subtotal')) || 0;
                var baseHeadcount = parseInt($row.data('base-headcount'), 10) || 0;
                var $hcInput = $row.find('.batch-confirmed-headcount');
                var confirmed = parseInt($hcInput.val(), 10);
                if (isNaN(confirmed) || confirmed < 0) {
                    confirmed = baseHeadcount;
                }

                var ratio = (baseHeadcount > 0) ? (confirmed / baseHeadcount) : 1;
                var rowSub = baseSub * ratio;
                var rowVat = vatIncluded ? (rowSub * vatRate) : 0;
                var rowTotal = rowSub + rowVat;

                $row.find('.batch-row-subtotal').text(formatMoney(rowSub));
                $row.find('.batch-row-total').text(formatMoney(rowTotal));

                if (checked) {
                    selectedCount++;
                    sumSub += rowSub;
                    sumVat += rowVat;
                    sumGrand += rowTotal;
                    $row.addClass('table-active');
                } else {
                    $row.removeClass('table-active');
                }
            });

            $('#batch_selected_count').text(selectedCount);
            $('#batch_selected_filter_count').text(selectedCount);
            $('#batch_sum_subtotal').text(formatMoney(sumSub));
            $('#batch_sum_vat').text(formatMoney(sumVat));
            $('#batch_sum_grand').text(formatMoney(sumGrand));
            $('#batch_submit_btn').prop('disabled', selectedCount === 0);
            var batchForm = document.getElementById('batchInvoiceForm');
            if (batchForm) {
                batchForm.dataset.confirmDesc = @json(__('ต้องการสร้างใบวางบิลสำหรับสัญญาที่เลือก'))
                    + ' ' + selectedCount + ' ' + @json(__('สัญญา'))
                    + ' (' + @json(__('รวมสุทธิ')) + ' ' + formatMoney(sumGrand) + ' ' + @json(__('บาท')) + ') '
                    + @json(__('ใช่หรือไม่?'));
            }
            syncCheckAllState();
        }

        $(document).on('change', '#batch_check_all', function () {
            var checked = $(this).is(':checked');
            $('.batch-contract-row:not(.d-none) .batch-contract-check').prop('checked', checked);
            recalcBatchPreview();
            if ($('#batch_selected_only').is(':checked')) {
                applyFiltersAndPagination();
            }
        });

        $(document).on('input', '#batch_search', function () {
            currentPage = 1;
            applyFiltersAndPagination();
        });
        $(document).on('change', '#batch_awaiting_only, #batch_selected_only', function () {
            currentPage = 1;
            applyFiltersAndPagination();
        });
        $(document).on('keydown', '#batch_search', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });

        $(document).on('change', '#batchPagerSize', function () {
            currentPage = 1;
            applyFiltersAndPagination();
            var wrap = document.getElementById('batchTableScrollWrap');
            if (wrap) wrap.scrollTop = 0;
        });
        $(document).on('click', '#batchPagerPrev', function () {
            if (currentPage > 1) {
                currentPage--;
                applyFiltersAndPagination();
                var wrap = document.getElementById('batchTableScrollWrap');
                if (wrap) wrap.scrollTop = 0;
            }
        });
        $(document).on('click', '#batchPagerNext', function () {
            currentPage++;
            applyFiltersAndPagination();
            var wrap = document.getElementById('batchTableScrollWrap');
            if (wrap) wrap.scrollTop = 0;
        });

        $(document).on('change', '.batch-contract-check', function () {
            recalcBatchPreview();
            if ($('#batch_selected_only').is(':checked')) {
                applyFiltersAndPagination();
            }
        });
        $(document).on('change', 'input[name="vat_included"]', recalcBatchPreview);
        $(document).on('input change', '.batch-confirmed-headcount', recalcBatchPreview);

        $(document).ready(function () {
            recalcBatchPreview();
            applyFiltersAndPagination();
        });
    })(jQuery);
</script>
@endpush
