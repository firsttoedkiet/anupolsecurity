@extends('layouts.app')

@section('page-title')
    {{ __('รายงานการวางบิล') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายงานการวางบิล') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            @if (\Auth::user()->type !== 'client')
            <div class="card mb-3">
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('receipt-report.index') }}" class="row g-2 align-items-end flex-wrap">
                        <div class="col-auto">
                            <label class="form-label">{{ __('เดือนวางบิล') }}</label>
                            <div class="d-flex gap-1">
                                <select name="bill_month" class="form-select" style="min-width: 120px;">
                                    <option value="__all__" {{ $billMonth === '__all__' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    @foreach ([1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'] as $m => $name)
                                        <option value="{{ $m }}" {{ $billMonth !== null && $billMonth !== '' && $billMonth !== '__all__' && (int) $billMonth === $m ? 'selected' : '' }}>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <select name="bill_year" class="form-select" style="min-width: 96px;">
                                    <option value="__all__" {{ $billYear === '__all__' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    @for ($y = now()->year; $y >= now()->year - 5; $y--)
                                        <option value="{{ $y }}" {{ $billYear !== null && $billYear !== '' && $billYear !== '__all__' && (int) $billYear === $y ? 'selected' : '' }}>{{ $y + 543 }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('เดือนรับเงิน') }}</label>
                            <div class="d-flex gap-1">
                                <select name="receive_month" class="form-select" style="min-width: 120px;">
                                    <option value="__all__" {{ $receiveMonth === '__all__' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    @foreach ([1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'] as $m => $name)
                                        <option value="{{ $m }}" {{ $receiveMonth !== null && $receiveMonth !== '' && $receiveMonth !== '__all__' && (int) $receiveMonth === $m ? 'selected' : '' }}>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <select name="receive_year" class="form-select" style="min-width: 96px;">
                                    <option value="__all__" {{ $receiveYear === '__all__' ? 'selected' : '' }}>{{ __('ทั้งหมด') }}</option>
                                    @for ($y = now()->year; $y >= now()->year - 5; $y--)
                                        <option value="{{ $y }}" {{ $receiveYear !== null && $receiveYear !== '' && $receiveYear !== '__all__' && (int) $receiveYear === $y ? 'selected' : '' }}>{{ $y + 543 }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-auto receipt-report-client-filter">
                            <label class="form-label" for="receipt_report_filter_client">{{ __('ลูกค้า') }}</label>
                            <select name="client_id" id="receipt_report_filter_client" class="form-select receipt-report-client-select" style="min-width: 220px;">
                                <option value="" @selected(! request()->filled('client_id'))></option>
                                @foreach ($clients ?? [] as $cid => $cname)
                                    @if ($cid !== '')
                                        <option value="{{ $cid }}" @selected((string) request('client_id') === (string) $cid)>{{ $cname }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('วางบิล') }}</label>
                            <select name="bill_status" class="form-select" style="min-width: 140px;">
                                <option value="">{{ __('ทั้งหมด') }}</option>
                                <option value="pending" {{ ($billStatus ?? '') === 'pending' ? 'selected' : '' }}>{{ __('รอดำเนินการ') }}</option>
                                <option value="completed" {{ ($billStatus ?? '') === 'completed' ? 'selected' : '' }}>{{ __('เสร็จสิ้น') }}</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('รับเงิน') }}</label>
                            <select name="payment_status" class="form-select" style="min-width: 140px;">
                                <option value="">{{ __('ทั้งหมด') }}</option>
                                <option value="pending" {{ ($paymentStatus ?? '') === 'pending' ? 'selected' : '' }}>{{ __('รอดำเนินการ') }}</option>
                                <option value="completed" {{ ($paymentStatus ?? '') === 'completed' ? 'selected' : '' }}>{{ __('เสร็จสิ้น') }}</option>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-search"></i> {{ __('ค้นหา') }}
                            </button>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('receipt-report.index') }}" class="btn btn-light">{{ __('ล้างค่า') }}</a>
                        </div>
                        <div class="col-12">
                            <p class="text-muted small mb-0">{{ __('เลือก "ทั้งหมด" ที่ปี = ไม่กรองช่วงปี (ข้อมูลอาจจำนวนมาก) — เลือก "ทั้งหมด" ที่เดือน = ทุกเดือนในปีที่เลือก') }}</p>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center justify-content-between g-2">
                        <div class="col-auto">
                            <h5>{{ $title ?? __('รายงานการวางบิล') }}</h5>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('receipt-report.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm">
                                <i class="ti ti-file-export"></i> {{ __('ส่งออก Excel') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="dt-responsive table-responsive" style="overflow-x: auto;">
                        <table class="table table-hover table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th>{{ __('ลำดับ') }}</th>
                                    <th>{{ __('เลขที่บิล') }}</th>
                                    <th>{{ __('ใบเสร็จ') }}</th>
                                    <th>{{ __('วางบิล') }}</th>
                                    <th>{{ __('วันที่โอน') }}</th>
                                    <th>{{ __('รับเงิน') }}</th>
                                    <th>{{ __('รับเงินวันที่') }}</th>
                                    <th>{{ __('หน่วยงาน') }}</th>
                                    <th>{{ __('รปภ.') }}</th>
                                    <th>{{ __('ค่าแรง') }}</th>
                                    <th>{{ __('ยอดเต็ม') }}</th>
                                    <th>{{ __('หัก') }}</th>
                                    <th>{{ __('รายรับ') }}</th>
                                    <th>{{ __('ภาษี 7 %') }}</th>
                                    <th>{{ __('รวม') }}</th>
                                    <th>{{ __('หัก 3%') }}</th>
                                    <th>{{ __('รับสุทธิ') }}</th>
                                    <th>{{ __('ยอดเงินรับจริง') }}</th>
                                    <th>{{ __('ค่าธรรมเนียม') }}</th>
                                    <th>{{ __('หมายเหตุ') }}</th>
                                    <th>{{ __('สถานะการติดตาม') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($reportData ?? []) as $row)
                                    <tr>
                                        <td>{{ data_get($row, 'no', $loop->iteration) }}</td>
                                        <td>
                                            @if ($invoiceId = data_get($row, 'invoice_new_id'))
                                                <a href="{{ route('invoice-new.print', encrypt($invoiceId)) }}" target="_blank" class="text-primary text-decoration-underline">{{ data_get($row, 'bill_no', '-') }}</a>
                                            @else
                                                {{ data_get($row, 'bill_no', '-') }}
                                            @endif
                                        </td>
                                        <td>
                                            @if ($receiptId = data_get($row, 'receipt_id'))
                                                <a href="{{ route('receipt.print', encrypt($receiptId)) }}" target="_blank" class="text-primary text-decoration-underline">{{ data_get($row, 'receipt', '-') }}</a>
                                            @else
                                                {{ data_get($row, 'receipt', '-') }}
                                            @endif
                                        </td>
                                        <td>{{ data_get($row, 'bill_status', '-') }}</td>
                                        <td class="receipt-report-transfer-date-cell" data-receipt-transfer-id="{{ data_get($row, 'receipt_id') }}">
                                            @if (data_get($row, 'show_transfer_date'))
                                                <input type="date"
                                                    class="form-control form-control-sm receipt-report-transfer-date-input"
                                                    data-receipt-id="{{ data_get($row, 'receipt_id') }}"
                                                    data-update-url="{{ route('receipt-report.update-transfer-date', ['receipt' => data_get($row, 'receipt_id')]) }}"
                                                    value="{{ data_get($row, 'transfer_date_value', '') }}"
                                                    title="{{ __('(วันที่โอน)') }}">
                                                <small class="receipt-report-transfer-date-label text-muted d-block mt-1">
                                                    {{ data_get($row, 'transfer_date_value') ? data_get($row, 'transfer_date') : '' }}
                                                </small>
                                            @else
                                                {{ data_get($row, 'transfer_date', '-') }}
                                            @endif
                                        </td>
                                        <td>{{ data_get($row, 'payment_status', '-') }}</td>
                                        <td>{{ data_get($row, 'payment_received_date', '-') }}</td>
                                        <td>{{ data_get($row, 'department', '-') }}</td>
                                        <td class="text-center">{{ is_numeric($v = data_get($row, 'guard')) ? $v : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'labor_cost')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'full_amount')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'deduction')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'income')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'tax_7')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'total')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'deduction_3')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end">{{ is_numeric($v = data_get($row, 'net_receive')) ? number_format((float) $v, 2) : '-' }}</td>
                                        <td class="text-end receipt-report-actual-cell">
                                            @if (data_get($row, 'show_actual_received'))
                                                <input type="number"
                                                    class="form-control form-control-sm text-end receipt-report-actual-input"
                                                    data-receipt-id="{{ data_get($row, 'receipt_id') }}"
                                                    data-net-receive-total="{{ data_get($row, 'receipt_net_receive_total') }}"
                                                    data-update-url="{{ route('receipt-report.update-actual-received-amount', ['receipt' => data_get($row, 'receipt_id')]) }}"
                                                    value="{{ is_numeric(data_get($row, 'actual_received_amount')) ? (float) data_get($row, 'actual_received_amount') : '' }}"
                                                    step="0.01"
                                                    min="0"
                                                    placeholder="0.00"
                                                    title="{{ __('ยอดเงินรับจริง') }}">
                                            @endif
                                        </td>
                                        <td class="text-end receipt-report-fee-cell" data-receipt-fee-id="{{ data_get($row, 'receipt_id') }}">
                                            @if (data_get($row, 'show_fee'))
                                                <div class="receipt-report-fee-wrap">
                                                    <div class="receipt-report-fee-view d-inline-flex align-items-center justify-content-end gap-1 w-100">
                                                        <button type="button"
                                                            class="btn btn-link btn-sm p-0 text-secondary receipt-report-fee-edit-btn"
                                                            title="{{ __('Edit') }}">
                                                            <i class="ti ti-pencil"></i>
                                                        </button>
                                                        <span class="receipt-report-fee-display {{ data_get($row, 'fee_is_manual') ? 'text-primary fw-semibold' : '' }}">
                                                            {{ is_numeric($v = data_get($row, 'fee')) ? number_format((float) $v, 2) : '-' }}
                                                        </span>
                                                    </div>
                                                    <div class="receipt-report-fee-edit d-none">
                                                        <input type="number"
                                                            class="form-control form-control-sm text-end receipt-report-fee-input"
                                                            data-receipt-id="{{ data_get($row, 'receipt_id') }}"
                                                            data-manual="{{ data_get($row, 'fee_is_manual') ? '1' : '0' }}"
                                                            data-update-url="{{ route('receipt-report.update-fee', ['receipt' => data_get($row, 'receipt_id')]) }}"
                                                            value="{{ is_numeric(data_get($row, 'fee')) ? (float) data_get($row, 'fee') : '' }}"
                                                            step="0.01"
                                                            placeholder="{{ __('Fee auto calculated hint') }}"
                                                            title="{{ data_get($row, 'fee_is_manual') ? __('Fee manual value') : __('Fee auto calculated hint') }}">
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                        <td>{{ data_get($row, 'remark', '-') }}</td>
                                        <td class="receipt-report-follow-up-cell">
                                            @if (data_get($row, 'show_follow_up_status'))
                                                <div class="receipt-report-follow-up-wrap">
                                                    <div class="receipt-report-follow-up-view d-inline-flex align-items-center gap-1 w-100">
                                                        <button type="button"
                                                            class="btn btn-link btn-sm p-0 text-secondary receipt-report-follow-up-edit-btn"
                                                            title="{{ __('Edit') }}">
                                                            <i class="ti ti-pencil"></i>
                                                        </button>
                                                        <span class="receipt-report-follow-up-display {{ data_get($row, 'follow_up_status') ? 'text-primary fw-semibold' : '' }}">
                                                            {{ data_get($row, 'follow_up_status') ?: '-' }}
                                                        </span>
                                                    </div>
                                                    <div class="receipt-report-follow-up-edit d-none">
                                                        <input type="text"
                                                            class="form-control form-control-sm receipt-report-follow-up-input"
                                                            data-receipt-id="{{ data_get($row, 'receipt_id') }}"
                                                            data-update-url="{{ route('receipt-report.update-follow-up-status', ['receipt' => data_get($row, 'receipt_id')]) }}"
                                                            value="{{ data_get($row, 'follow_up_status', '') }}"
                                                            maxlength="500"
                                                            placeholder="{{ __('สถานะการติดตาม') }}">
                                                    </div>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="21" class="text-center text-muted py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if (($reportData ?? collect())->isNotEmpty())
                            <tfoot>
                                <tr class="table-success">
                                    <td colspan="7" class="fw-bold">{{ __('รายได้') }}</td>
                                    <td></td>
                                    <td class="text-center fw-bold">{{ $totals->guard ?? 0 }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->labor_cost ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->full_amount ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->deduction ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->income ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->tax_7 ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->total ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->deduction_3 ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($totals->net_receive ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold" id="receipt_report_total_actual">{{ number_format($totals->actual_received_amount ?? 0, 2) }}</td>
                                    <td class="text-end fw-bold" id="receipt_report_total_fee">{{ number_format($totals->fee ?? 0, 2) }}</td>
                                    <td></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        (function () {
            function initReceiptReportClientSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $sel = $('#receipt_report_filter_client');
                if (!$sel.length) {
                    return;
                }
                if ($sel.hasClass('select2-hidden-accessible')) {
                    $sel.select2('destroy');
                }
                $sel.select2({
                    width: '100%',
                    placeholder: @json(__('-- เลือกลูกค้าทั้งหมด --')),
                    allowClear: true,
                    dropdownParent: $sel.closest('form'),
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initReceiptReportClientSelect2);
            } else {
                initReceiptReportClientSelect2();
            }
        })();
    </script>
    <style>
        .receipt-report-client-filter {
            min-width: 220px;
        }
        .receipt-report-client-filter > .select2-container {
            min-width: 220px;
        }
        .receipt-report-client-filter .select2-selection--single {
            min-height: 2.375rem;
            display: flex;
            align-items: center;
        }
        .receipt-report-client-filter .select2-selection__rendered {
            line-height: 1.5;
        }
        .receipt-report-fee-cell {
            min-width: 120px;
        }
        .receipt-report-fee-edit-btn {
            line-height: 1;
            flex-shrink: 0;
        }
        .receipt-report-fee-display {
            min-width: 4.5rem;
        }
        .receipt-report-fee-input {
            min-width: 110px;
        }
        .receipt-report-fee-input.is-saving {
            opacity: 0.6;
        }
        .receipt-report-fee-input.is-saved {
            background-color: #d1e7dd;
        }
        .receipt-report-fee-input.is-error {
            background-color: #f8d7da;
        }
        .receipt-report-follow-up-cell {
            min-width: 160px;
            max-width: 240px;
        }
        .receipt-report-follow-up-edit-btn {
            line-height: 1;
            flex-shrink: 0;
        }
        .receipt-report-follow-up-display {
            word-break: break-word;
        }
        .receipt-report-follow-up-input.is-saving {
            opacity: 0.6;
        }
        .receipt-report-follow-up-input.is-saved {
            background-color: #d1e7dd;
        }
        .receipt-report-follow-up-input.is-error {
            background-color: #f8d7da;
        }
        .receipt-report-transfer-date-cell {
            min-width: 150px;
        }
        .receipt-report-transfer-date-input {
            min-width: 140px;
        }
        .receipt-report-transfer-date-input.is-saving {
            opacity: 0.6;
        }
        .receipt-report-transfer-date-input.is-saved {
            background-color: #d1e7dd;
        }
        .receipt-report-transfer-date-input.is-error {
            background-color: #f8d7da;
        }
        .receipt-report-actual-cell {
            min-width: 130px;
        }
        .receipt-report-actual-input.is-saving {
            opacity: 0.6;
        }
        .receipt-report-actual-input.is-saved {
            background-color: #d1e7dd;
        }
        .receipt-report-actual-input.is-error {
            background-color: #f8d7da;
        }
    </style>
    <script>
        (function () {
            function parseReceiptReportAmount(value) {
                if (value === null || value === undefined || value === '' || value === '-') {
                    return 0;
                }
                var num = parseFloat(String(value).replace(/,/g, ''));
                return Number.isNaN(num) ? 0 : num;
            }

            function formatReceiptReportAmount(value) {
                return parseReceiptReportAmount(value).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                });
            }

            window.recalculateReceiptReportFooterTotals = function () {
                var actualTotal = 0;
                document.querySelectorAll('.receipt-report-actual-input').forEach(function (input) {
                    actualTotal += parseReceiptReportAmount(input.value);
                });

                var feeTotal = 0;
                var countedReceipts = {};
                document.querySelectorAll('.receipt-report-fee-cell[data-receipt-fee-id]').forEach(function (cell) {
                    var receiptId = cell.getAttribute('data-receipt-fee-id');
                    if (!receiptId || countedReceipts[receiptId]) {
                        return;
                    }
                    var display = cell.querySelector('.receipt-report-fee-display');
                    if (!display) {
                        return;
                    }
                    feeTotal += parseReceiptReportAmount(display.textContent);
                    countedReceipts[receiptId] = true;
                });

                var actualFooter = document.getElementById('receipt_report_total_actual');
                var feeFooter = document.getElementById('receipt_report_total_fee');
                if (actualFooter) {
                    actualFooter.textContent = formatReceiptReportAmount(actualTotal);
                }
                if (feeFooter) {
                    feeFooter.textContent = formatReceiptReportAmount(feeTotal);
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', window.recalculateReceiptReportFooterTotals);
            } else {
                window.recalculateReceiptReportFooterTotals();
            }
        })();
    </script>
    <script>
        (function () {
            function formatFeeDisplay(value) {
                if (value === '' || value === null || value === undefined) {
                    return '-';
                }
                var num = Number(value);
                if (Number.isNaN(num)) {
                    return '-';
                }
                return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function getFeeCell(input) {
                return input.closest('.receipt-report-fee-cell');
            }

            function showFeeEdit(cell) {
                var view = cell.querySelector('.receipt-report-fee-view');
                var edit = cell.querySelector('.receipt-report-fee-edit');
                var input = cell.querySelector('.receipt-report-fee-input');
                if (!view || !edit || !input) {
                    return;
                }
                input.dataset.original = input.value;
                view.classList.add('d-none');
                edit.classList.remove('d-none');
                input.focus();
                input.select();
            }

            function showFeeView(cell, feeValue, feeIsManual) {
                var view = cell.querySelector('.receipt-report-fee-view');
                var edit = cell.querySelector('.receipt-report-fee-edit');
                var display = cell.querySelector('.receipt-report-fee-display');
                var input = cell.querySelector('.receipt-report-fee-input');
                if (!view || !edit || !display) {
                    return;
                }
                display.textContent = formatFeeDisplay(feeValue);
                display.classList.toggle('text-primary', !!feeIsManual);
                display.classList.toggle('fw-semibold', !!feeIsManual);
                if (input) {
                    input.title = feeIsManual
                        ? @json(__('Fee manual value'))
                        : @json(__('Fee auto calculated hint'));
                }
                edit.classList.add('d-none');
                view.classList.remove('d-none');
            }

            function syncReceiptFeeForReceipt(receiptId, feeValue, feeIsManual) {
                if (!receiptId) {
                    return;
                }
                document.querySelectorAll('.receipt-report-fee-cell[data-receipt-fee-id="' + receiptId + '"]').forEach(function (cell) {
                    showFeeView(cell, feeValue, feeIsManual);
                    var feeInput = cell.querySelector('.receipt-report-fee-input');
                    if (feeInput) {
                        feeInput.value = feeValue !== null && feeValue !== undefined && feeValue !== '' ? feeValue : '';
                        feeInput.dataset.original = feeInput.value;
                        feeInput.dataset.manual = feeIsManual ? '1' : '0';
                    }
                });
                if (typeof window.recalculateReceiptReportFooterTotals === 'function') {
                    window.recalculateReceiptReportFooterTotals();
                }
            }

            function saveReceiptReportFee(input) {
                var url = input.getAttribute('data-update-url');
                var cell = getFeeCell(input);
                if (!url || !cell) {
                    return;
                }

                var tokenMeta = document.querySelector('meta[name="csrf-token"]');
                var token = tokenMeta ? tokenMeta.getAttribute('content') : '';
                var body = new URLSearchParams();
                body.append('_method', 'PATCH');
                if (input.value !== '') {
                    body.append('fee', input.value);
                }

                input.classList.remove('is-saved', 'is-error');
                input.classList.add('is-saving');

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body.toString(),
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('save failed');
                        }
                        return response.json();
                    })
                    .then(function (data) {
                        input.classList.remove('is-saving', 'is-error');
                        input.classList.add('is-saved');
                        if (data.fee !== null && data.fee !== undefined) {
                            input.value = data.fee;
                        } else {
                            input.value = '';
                        }
                        input.dataset.original = input.value;
                        input.dataset.manual = data.fee_is_manual ? '1' : '0';
                        showFeeView(cell, data.fee, data.fee_is_manual);
                        if (typeof window.recalculateReceiptReportFooterTotals === 'function') {
                            window.recalculateReceiptReportFooterTotals();
                        }
                        setTimeout(function () {
                            input.classList.remove('is-saved');
                        }, 1200);
                    })
                    .catch(function () {
                        input.classList.remove('is-saving', 'is-saved');
                        input.classList.add('is-error');
                        input.value = input.dataset.original || '';
                    });
            }

            function saveReceiptReportActualReceived(input) {
                if (input.dataset.saving === '1') {
                    return;
                }

                var url = input.getAttribute('data-update-url');
                if (!url) {
                    return;
                }

                var original = input.dataset.original || '';
                if (input.value === original) {
                    return;
                }

                input.dataset.saving = '1';
                var tokenMeta = document.querySelector('meta[name="csrf-token"]');
                var token = tokenMeta ? tokenMeta.getAttribute('content') : '';
                var body = new URLSearchParams();
                body.append('_method', 'PATCH');
                if (input.value !== '') {
                    body.append('actual_received_amount', input.value);
                }

                input.classList.remove('is-saved', 'is-error');
                input.classList.add('is-saving');

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body.toString(),
                })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                throw new Error(payload.message || 'save failed');
                            }
                            return payload;
                        }).catch(function (error) {
                            if (error instanceof SyntaxError) {
                                throw new Error('save failed');
                            }
                            throw error;
                        });
                    })
                    .then(function (data) {
                        input.classList.remove('is-saving', 'is-error');
                        input.classList.add('is-saved');
                        input.value = data.actual_received_amount !== null && data.actual_received_amount !== undefined
                            ? data.actual_received_amount
                            : '';
                        input.dataset.original = input.value;
                        if (data.receipt_net_receive_total !== undefined) {
                            input.dataset.netReceiveTotal = data.receipt_net_receive_total;
                        }
                        syncReceiptFeeForReceipt(input.getAttribute('data-receipt-id'), data.fee, data.fee_is_manual);
                        if (typeof window.recalculateReceiptReportFooterTotals === 'function') {
                            window.recalculateReceiptReportFooterTotals();
                        }
                        setTimeout(function () {
                            input.classList.remove('is-saved');
                        }, 1200);
                    })
                    .catch(function (error) {
                        input.classList.remove('is-saving', 'is-saved');
                        input.classList.add('is-error');
                        input.value = input.dataset.original || '';
                        if (typeof toastr !== 'undefined') {
                            toastr.error(error.message || @json(__('บันทึกยอดเงินรับจริงไม่สำเร็จ')));
                        }
                    })
                    .finally(function () {
                        input.dataset.saving = '0';
                    });
            }

            function initReceiptReportActualReceivedEditor() {
                document.querySelectorAll('.receipt-report-actual-input').forEach(function (input) {
                    input.dataset.original = input.value || '';
                });

                document.addEventListener('change', function (event) {
                    var input = event.target.closest('.receipt-report-actual-input');
                    if (!input) {
                        return;
                    }
                    saveReceiptReportActualReceived(input);
                });

                document.addEventListener('input', function (event) {
                    var input = event.target.closest('.receipt-report-actual-input');
                    if (!input) {
                        return;
                    }
                    if (typeof window.recalculateReceiptReportFooterTotals === 'function') {
                        window.recalculateReceiptReportFooterTotals();
                    }
                });
            }

            function initReceiptReportFeeEditor() {
                document.addEventListener('click', function (event) {
                    var btn = event.target.closest('.receipt-report-fee-edit-btn');
                    if (!btn) {
                        return;
                    }
                    event.preventDefault();
                    var cell = btn.closest('.receipt-report-fee-cell');
                    if (cell) {
                        showFeeEdit(cell);
                    }
                });

                document.addEventListener('change', function (event) {
                    var input = event.target.closest('.receipt-report-fee-input');
                    if (!input) {
                        return;
                    }
                    saveReceiptReportFee(input);
                });

                document.addEventListener('keydown', function (event) {
                    var input = event.target.closest('.receipt-report-fee-input');
                    if (!input || event.key !== 'Escape') {
                        return;
                    }
                    var cell = getFeeCell(input);
                    if (!cell) {
                        return;
                    }
                    input.value = input.dataset.original || '';
                    showFeeView(
                        cell,
                        input.value !== '' ? input.value : null,
                        input.dataset.manual === '1'
                    );
                });

                document.addEventListener('focusout', function (event) {
                    var input = event.target.closest('.receipt-report-fee-input');
                    if (!input) {
                        return;
                    }
                    var cell = getFeeCell(input);
                    if (!cell || cell.contains(event.relatedTarget)) {
                        return;
                    }
                    if (input.value === (input.dataset.original || '')) {
                        showFeeView(
                            cell,
                            input.value !== '' ? input.value : null,
                            input.dataset.manual === '1'
                        );
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initReceiptReportFeeEditor);
                document.addEventListener('DOMContentLoaded', initReceiptReportActualReceivedEditor);
            } else {
                initReceiptReportFeeEditor();
                initReceiptReportActualReceivedEditor();
            }
        })();
    </script>
    <script>
        (function () {
            function formatFollowUpDisplay(value) {
                if (value === null || value === undefined || String(value).trim() === '') {
                    return '-';
                }
                return String(value);
            }

            function getFollowUpCell(input) {
                return input.closest('.receipt-report-follow-up-cell');
            }

            function showFollowUpEdit(cell) {
                var view = cell.querySelector('.receipt-report-follow-up-view');
                var edit = cell.querySelector('.receipt-report-follow-up-edit');
                var input = cell.querySelector('.receipt-report-follow-up-input');
                if (!view || !edit || !input) {
                    return;
                }
                input.dataset.original = input.value;
                view.classList.add('d-none');
                edit.classList.remove('d-none');
                input.focus();
                input.select();
            }

            function showFollowUpView(cell, value) {
                var view = cell.querySelector('.receipt-report-follow-up-view');
                var edit = cell.querySelector('.receipt-report-follow-up-edit');
                var display = cell.querySelector('.receipt-report-follow-up-display');
                var input = cell.querySelector('.receipt-report-follow-up-input');
                if (!view || !edit || !display) {
                    return;
                }
                var hasValue = value !== null && value !== undefined && String(value).trim() !== '';
                display.textContent = formatFollowUpDisplay(value);
                display.classList.toggle('text-primary', hasValue);
                display.classList.toggle('fw-semibold', hasValue);
                if (input) {
                    input.value = hasValue ? value : '';
                }
                edit.classList.add('d-none');
                view.classList.remove('d-none');
            }

            function saveReceiptReportFollowUp(input) {
                var url = input.getAttribute('data-update-url');
                var cell = getFollowUpCell(input);
                if (!url || !cell) {
                    return;
                }

                var tokenMeta = document.querySelector('meta[name="csrf-token"]');
                var token = tokenMeta ? tokenMeta.getAttribute('content') : '';
                var body = new URLSearchParams();
                body.append('_method', 'PATCH');
                body.append('follow_up_status', input.value);

                input.classList.remove('is-saved', 'is-error');
                input.classList.add('is-saving');

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body.toString(),
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('save failed');
                        }
                        return response.json();
                    })
                    .then(function (data) {
                        input.classList.remove('is-saving', 'is-error');
                        input.classList.add('is-saved');
                        input.value = data.follow_up_status || '';
                        input.dataset.original = input.value;
                        showFollowUpView(cell, data.follow_up_status);
                        setTimeout(function () {
                            input.classList.remove('is-saved');
                        }, 1200);
                    })
                    .catch(function () {
                        input.classList.remove('is-saving', 'is-saved');
                        input.classList.add('is-error');
                        input.value = input.dataset.original || '';
                    });
            }

            function initReceiptReportFollowUpEditor() {
                document.addEventListener('click', function (event) {
                    var btn = event.target.closest('.receipt-report-follow-up-edit-btn');
                    if (!btn) {
                        return;
                    }
                    event.preventDefault();
                    var cell = btn.closest('.receipt-report-follow-up-cell');
                    if (cell) {
                        showFollowUpEdit(cell);
                    }
                });

                document.addEventListener('change', function (event) {
                    var input = event.target.closest('.receipt-report-follow-up-input');
                    if (!input) {
                        return;
                    }
                    saveReceiptReportFollowUp(input);
                });

                document.addEventListener('keydown', function (event) {
                    var input = event.target.closest('.receipt-report-follow-up-input');
                    if (!input) {
                        return;
                    }
                    if (event.key === 'Escape') {
                        var cell = getFollowUpCell(input);
                        if (!cell) {
                            return;
                        }
                        input.value = input.dataset.original || '';
                        showFollowUpView(cell, input.value !== '' ? input.value : null);
                        return;
                    }
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        saveReceiptReportFollowUp(input);
                    }
                });

                document.addEventListener('focusout', function (event) {
                    var input = event.target.closest('.receipt-report-follow-up-input');
                    if (!input) {
                        return;
                    }
                    var cell = getFollowUpCell(input);
                    if (!cell || cell.contains(event.relatedTarget)) {
                        return;
                    }
                    if (input.value === (input.dataset.original || '')) {
                        showFollowUpView(cell, input.value !== '' ? input.value : null);
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initReceiptReportFollowUpEditor);
            } else {
                initReceiptReportFollowUpEditor();
            }
        })();
    </script>
    <script>
        (function () {
            function syncReceiptTransferDateFields(receiptId, data) {
                if (!receiptId) {
                    return;
                }

                document.querySelectorAll('.receipt-report-transfer-date-input[data-receipt-id="' + receiptId + '"]').forEach(function (input) {
                    input.value = data.transfer_date_value || '';
                    input.dataset.original = input.value;
                });

                document.querySelectorAll('[data-receipt-transfer-id="' + receiptId + '"] .receipt-report-transfer-date-label').forEach(function (label) {
                    label.textContent = data.transfer_date || '';
                    label.classList.toggle('text-success', !!data.transfer_date_value);
                    label.classList.toggle('text-muted', !data.transfer_date_value);
                });
            }

            function showTransferDateError(input, message) {
                input.classList.remove('is-saving', 'is-saved');
                input.classList.add('is-error');
                input.value = input.dataset.original || '';
                if (typeof toastr !== 'undefined') {
                    toastr.error(message || @json(__('บันทึกวันที่โอนไม่สำเร็จ')));
                } else {
                    alert(message || @json(__('บันทึกวันที่โอนไม่สำเร็จ')));
                }
            }

            function saveReceiptReportTransferDate(input) {
                if (input.dataset.saving === '1') {
                    return;
                }

                var url = input.getAttribute('data-update-url');
                if (!url) {
                    return;
                }

                var original = input.dataset.original || '';
                if (input.value === original) {
                    return;
                }

                input.dataset.saving = '1';
                var tokenMeta = document.querySelector('meta[name="csrf-token"]');
                var token = tokenMeta ? tokenMeta.getAttribute('content') : '';
                var body = new URLSearchParams();
                body.append('_method', 'PATCH');
                body.append('transfer_date', input.value);

                input.classList.remove('is-saved', 'is-error');
                input.classList.add('is-saving');

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: body.toString(),
                })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                throw new Error(payload.message || 'save failed');
                            }
                            return payload;
                        }).catch(function (error) {
                            if (error instanceof SyntaxError) {
                                throw new Error('save failed');
                            }
                            throw error;
                        });
                    })
                    .then(function (data) {
                        if (input.value && !data.transfer_date_value) {
                            throw new Error(@json(__('บันทึกวันที่โอนไม่สำเร็จ')));
                        }

                        input.classList.remove('is-saving', 'is-error');
                        input.classList.add('is-saved');
                        syncReceiptTransferDateFields(input.getAttribute('data-receipt-id'), data);
                        setTimeout(function () {
                            input.classList.remove('is-saved');
                        }, 1200);
                    })
                    .catch(function (error) {
                        showTransferDateError(input, error.message);
                    })
                    .finally(function () {
                        input.dataset.saving = '0';
                    });
            }

            function initReceiptReportTransferDateEditor() {
                document.querySelectorAll('.receipt-report-transfer-date-input').forEach(function (input) {
                    input.dataset.original = input.value || '';
                });

                document.addEventListener('change', function (event) {
                    var input = event.target.closest('.receipt-report-transfer-date-input');
                    if (!input) {
                        return;
                    }
                    saveReceiptReportTransferDate(input);
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initReceiptReportTransferDateEditor);
            } else {
                initReceiptReportTransferDateEditor();
            }
        })();
    </script>
@endpush
