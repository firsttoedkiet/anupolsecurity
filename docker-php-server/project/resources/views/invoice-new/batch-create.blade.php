@extends('layouts.app')

@section('page-title')
    สร้างใบวางบิลแบบชุด (Batch Invoice)
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('Invoice') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">สร้างใบวางบิลแบบชุด</li>
@endsection

@push('script-page')
<script>
    (function ($) {
        function formatMoney(num) {
            return Number(num || 0).toLocaleString('th-TH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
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
            $('#batch_sum_subtotal').text(formatMoney(sumSub));
            $('#batch_sum_vat').text(formatMoney(sumVat));
            $('#batch_sum_grand').text(formatMoney(sumGrand));
            $('#batch_submit_btn').prop('disabled', selectedCount === 0);
        }

        $(document).on('change', '#batch_check_all', function () {
            var checked = $(this).is(':checked');
            // เลือกเฉพาะแถวที่มองเห็น ไม่ให้ติ๊กสัญญาที่ถูกกรองออกโดยไม่รู้ตัว
            $('.batch-contract-row:not(.d-none) .batch-contract-check').prop('checked', checked);
            recalcBatchPreview();
        });

        function filterBatchRows() {
            var keyword = String($('#batch_search').val() || '').trim().toLowerCase();
            var awaitingOnly = $('#batch_awaiting_only').is(':checked');
            var visible = 0;

            $('.batch-contract-row').each(function () {
                var $row = $(this);
                var match = String($row.data('search')).indexOf(keyword) !== -1
                    && (!awaitingOnly || String($row.data('awaiting')) === '1');
                $row.toggleClass('d-none', !match);
                visible += match ? 1 : 0;
            });

            $('#batch_no_match').toggleClass('d-none', visible > 0);
            $('#batch_check_all').prop('checked', false);
        }

        $(document).on('input', '#batch_search', filterBatchRows);
        $(document).on('change', '#batch_awaiting_only', filterBatchRows);
        $(document).on('keydown', '#batch_search', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });

        $(document).on('change', '.batch-contract-check, input[name="vat_included"]', recalcBatchPreview);
        $(document).on('input change', '.batch-confirmed-headcount', recalcBatchPreview);

        $(document).ready(function () {
            recalcBatchPreview();
        });
    })(jQuery);
</script>
@endpush

@section('content')
<div class="mkt-page">
<div class="row">
    <div class="col-12">
        <form action="{{ route('invoice-new.batch-store') }}" method="POST">
            @csrf
            <div class="card mkt-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mkt-card-title"><i class="ti ti-files"></i>สร้างใบวางบิลแบบชุดตามสัญญาที่ใช้งานอยู่</h5>
                    <a href="{{ route('invoice-new.index') }}" class="btn btn-sm mkt-btn-ghost">
                        <i class="ti ti-arrow-left"></i> กลับหน้ารายการ
                    </a>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label">วันที่ออกใบวางบิล <span class="text-danger">*</span></label>
                            <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">รอบบริการเริ่มต้น</label>
                            <input type="date" name="period_start_date" class="form-control" value="{{ old('period_start_date', date('Y-m-01')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">รอบบริการสิ้นสุด</label>
                            <input type="date" name="period_end_date" class="form-control" value="{{ old('period_end_date', date('Y-m-t')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">เล่มที่</label>
                            <input type="text" name="book_no" class="form-control" value="{{ old('book_no', '001') }}" maxlength="50">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">ภาษีมูลค่าเพิ่ม (VAT)</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="vat_included" id="batch_vat_yes" value="1" @checked(old('vat_included', '1') == '1')>
                                <label class="form-check-label" for="batch_vat_yes">รวม VAT ({{ (float) config('vat.rate', 0.07) * 100 }}%)</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="vat_included" id="batch_vat_no" value="0" @checked(old('vat_included') == '0')>
                                <label class="form-check-label" for="batch_vat_no">ไม่รวม VAT</label>
                            </div>
                        </div>
                    </div>

                    @if($contracts->isEmpty())
                        <div class="alert alert-info mb-0">
                            ยังไม่มีสัญญาว่าจ้างที่เผยแพร่แล้วสำหรับออกใบวางบิลแบบชุด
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
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                            <input type="search" id="batch_search" class="form-control" style="max-width: 360px;"
                                   placeholder="{{ __('ค้นหาเลขที่สัญญา ลูกค้า หรือไซต์งาน') }}"
                                   aria-label="{{ __('ค้นหาเลขที่สัญญา ลูกค้า หรือไซต์งาน') }}">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input" id="batch_awaiting_only">
                                <label class="form-check-label" for="batch_awaiting_only">
                                    {{ __('เฉพาะที่การตลาดส่งมา รอออกใบแรก') }} ({{ $awaitingCount }})
                                </label>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mkt-table-compact mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 38px;" class="text-center">
                                            <input type="checkbox" class="form-check-input" id="batch_check_all" title="เลือกทั้งหมด">
                                        </th>
                                        <th>เลขที่สัญญา</th>
                                        <th>ลูกค้า / ไซต์งาน</th>
                                        <th class="text-center">วันบิล</th>
                                        <th class="text-end">ยอดสัญญา/ด.</th>
                                        <th class="text-center">กำลังพล</th>
                                        <th style="width: 115px;" class="text-center">ยืนยันจริง</th>
                                        <th class="text-end">ก่อน VAT</th>
                                        <th class="text-end">ยอดสุทธิ</th>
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
                                            if ($baseSubtotal <= 0) {
                                                $baseSubtotal = (float) $contract->items->sum('price_per_month');
                                            }
                                            if ($baseSubtotal <= 0) {
                                                $baseSubtotal = (float) $contract->head_team_monthly_fee + (float) $contract->guard_team_monthly_fee;
                                            }
                                            $clientName = $contract->employer_company_name ?: ($contract->client?->users?->name ?? '-');
                                            $siteName = $contract->employerClientLocation?->site_name ?? '';
                                            $billingDay = $contract->client?->billing_day;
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
                                                    <small class="text-muted">ไซต์: {{ $siteName }}</small>
                                                @endif
                                            </td>
                                            <td class="text-center mkt-num">
                                                {{ $billingDay ? 'วันที่ ' . $billingDay : '-' }}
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
                    @endif
                </div>
                <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="small">
                        เลือกแล้ว <strong id="batch_selected_count">0</strong> สัญญา |
                        รวมก่อน VAT: <strong id="batch_sum_subtotal">0.00</strong> บาท |
                        VAT: <strong id="batch_sum_vat">0.00</strong> บาท |
                        รวมสุทธิ: <strong id="batch_sum_grand" class="text-primary">0.00</strong> บาท
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('invoice-new.index') }}" class="btn btn-secondary">ยกเลิก</a>
                        <button type="submit" id="batch_submit_btn" class="btn btn-primary" disabled>
                            <i class="ti ti-file-invoice"></i> สร้างใบวางบิลที่เลือก
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
