@extends('layouts.app')
@section('page-title')
    {{ __('ใบเบิกเครื่องแบบและอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบเบิกเครื่องแบบและอุปกรณ์') }}</li>
    </ul>
@endsection

@section('content')
    @php $access = app(\App\Services\StockRequisitionAccess::class); @endphp
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>{{ __('Import failed') }}:</strong> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>{{ __('Import failed') }}:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
        </div>
    @endif
    @php $srImportResult = session('stock_requisition_import_result'); @endphp
    @if (! empty($srImportResult['messages'] ?? []))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>{{ __('stock requisition import errors heading') }}</strong>
            <ul class="mb-0 mt-2 small">
                @foreach ($srImportResult['messages'] as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
        </div>
    @endif
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('ใบเบิกเครื่องแบบและอุปกรณ์รักษาความปลอดภัย') }}</h5>
                        </div>
                        <div class="col-12 col-xl-auto">
                            <div class="wh-toolbar">
                                {{ \Collective\Html\FormFacade::open(['method' => 'GET', 'url' => route('stock-requisition.index'), 'class' => 'wh-filter-form js-sr-index-filter-form']) }}
                                @unless ($ownOnly)
                                <div class="wh-select-wrap" style="--wh-select-w: 210px;">
                                    {{ \Collective\Html\FormFacade::select('client_id', ['' => __('หน่วยงาน (ทั้งหมด)')] + ($clientFilterOptions ?? collect())->toArray(), request('client_id'), ['class' => 'form-control form-select form-select-sm basic-select', 'id' => 'sr_filter_client_id', 'aria-label' => __('หน่วยงาน')]) }}
                                </div>
                                @endunless
                                <div class="wh-select-wrap" style="--wh-select-w: 150px;">
                                    {{ \Collective\Html\FormFacade::select('status', ['' => __('ทั้งหมด')] + \App\Models\StockRequisition::$statuses + ['awaiting_finance' => __('รอการเงินตรวจยอดหักเงินเดือน')], request('status'), ['class' => 'form-control form-select form-select-sm basic-select', 'id' => 'sr_filter_status', 'aria-label' => __('สถานะ')]) }}
                                </div>
                                <div class="wh-select-wrap" style="--wh-select-w: 160px;">
                                    {{ \Collective\Html\FormFacade::select('requisition_scope', ['' => __('ทุกประเภทใบเบิก')] + array_map('__', \App\Models\StockRequisition::$requisitionScopes), request('requisition_scope'), ['class' => 'form-control form-select form-select-sm basic-select', 'aria-label' => __('ประเภทใบเบิก')]) }}
                                </div>
                                @unless ($ownOnly)
                                <div class="wh-select-wrap" style="--wh-select-w: 160px;">
                                    {{ \Collective\Html\FormFacade::select('hr_review_status', ['' => __('ผลตรวจ HR (ทั้งหมด)'), 'none' => __('HR ยังไม่ตรวจ')] + array_map('__', \App\Models\StockRequisition::$hrReviewStatuses), request('hr_review_status'), ['class' => 'form-control form-select form-select-sm basic-select', 'aria-label' => __('ผลตรวจ HR')]) }}
                                </div>
                                @endunless
                                <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('Filter') }}</button>
                                {{ \Collective\Html\FormFacade::close() }}
                                @if ($financeQueueCount !== null)
                                    <a href="{{ route('stock-requisition.index', ['status' => 'awaiting_finance']) }}"
                                        class="btn btn-sm {{ request('status') === 'awaiting_finance' ? 'btn-primary' : 'btn-outline-primary' }} text-nowrap">
                                        {{ __('รอการเงินตรวจยอดหักเงินเดือน') }}
                                        <span class="badge bg-warning text-dark ms-1">{{ number_format($financeQueueCount) }}</span>
                                    </a>
                                @endif
                                @if (Gate::check('manage stock requisition') || Gate::check('manage purchase request') || Gate::check('manage purchase order'))
                                    <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="modal"
                                        data-bs-target="#equipmentPurchaseReportModal">
                                        <i class="ti ti-report-money align-text-bottom"></i>
                                        {{ __('รายงานการซื้ออุปกรณ์') }}
                                    </button>
                                @endif
                                @if (Gate::check('create stock requisition'))
                                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" data-bs-toggle="modal"
                                        data-bs-target="#stockRequisitionImportModal">
                                        <i class="ti ti-file-import align-text-bottom"></i>
                                        {{ __('stock requisition import excel btn') }}
                                    </button>
                                @endif
                                @if ($access->canCreate(Auth::user()))
                                    <a class="btn btn-sm btn-secondary text-nowrap" href="{{ route('stock-requisition.create') }}">
                                        <i class="ti ti-circle-plus align-text-bottom"></i>
                                        {{ __('สร้างใบเบิก') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('ผู้เบิก') }}</th>
                                    <th>{{ __('ประเภทใบเบิก') }}</th>
                                    <th>{{ __('วัตถุประสงค์') }}</th>
                                    <th>{{ __('คลัง') }}</th>
                                    <th>{{ __('จำนวนรายการ') }}</th>
                                    <th class="text-end">{{ __('รวมเงิน') }}</th>
                                    <th>{{ __('สถานะ') }}</th>
                                    <th>{{ __('การชำระเงิน') }}</th>
                                    <th>{{ __('วันเบิก') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($requisitions as $r)
                                    <tr>
                                        <td>{{ $r->requisition_no }}</td>
                                        <td>{{ $r->requester_name ?? $r->requester?->name }}</td>
                                        <td><span class="badge {{ $r->isSiteScope() ? 'bg-secondary' : 'bg-info text-dark' }}">{{ $r->requisitionScopeLabel() }}</span></td>
                                        <td>{{ __(\App\Models\StockRequisition::$purposes[$r->purpose] ?? $r->purpose) }}</td>
                                        <td>{{ $r->warehouse?->name ?? '-' }}</td>
                                        <td>{{ $r->items->count() }}</td>
                                        <td class="text-end wh-num">{{ priceFormat($r->total_amount) }}</td>
                                        <td><span class="badge bg-{{ $r->status === 'completed' ? 'success' : ($r->status === 'draft' ? 'secondary' : 'primary') }}">{{ $r->statusLabel() }}</span>
                                            @if (!$ownOnly && $r->hr_review_status)
                                                <span class="badge {{ $r->hr_review_status === 'flagged' ? 'bg-danger' : 'bg-light text-dark border' }}">{{ __(\App\Models\StockRequisition::$hrReviewStatuses[$r->hr_review_status] ?? $r->hr_review_status) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $pdMode = $r->payroll_deduction_mode ?? 'full';
                                                $pdN = (int) ($r->payroll_deduction_installments ?? 1);
                                            @endphp
                                            @if ($r->payment_method === \App\Models\StockRequisition::PAYMENT_NONE)
                                                <span class="badge bg-light text-dark border">{{ $r->paymentMethodLabel() }}</span>
                                            @elseif ($r->isCash())
                                                <span class="badge {{ $r->cash_payment_status === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ __('เงินสด') }} {{ $r->cash_payment_status === 'paid' ? __('ชำระแล้ว') : __('ยังไม่ชำระ') }}</span>
                                            @elseif ($pdMode === 'installment' && $pdN > 1)
                                                <span class="badge bg-info text-dark">{{ $pdN }} {{ __('งวด') }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ __('หักเงินเดือน') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ btDate($r->requisition_date ?? $r->created_at, 'd/m/Y') }}</td>
                                        <td>
                                            <div class="d-inline-flex align-items-center flex-wrap gap-2">
                                                <a href="{{ route('stock-requisition.show', encrypt($r->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                @if ($access->canEdit(Auth::user(), $r))
                                                        <a href="{{ route('stock-requisition.edit', encrypt($r->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                @endif
                                                @if ($r->payment_method === \App\Models\StockRequisition::PAYMENT_PAYROLL && $access->canSetPayrollDeduction(Auth::user(), $r))
                                                    <a href="#" role="button" class="avtar avtar-xs btn-link-secondary"
                                                        title="{{ __('กำหนดการหัก') }}"
                                                        data-bs-toggle="modal" data-bs-target="#payrollDeductionModal"
                                                        data-update-url="{{ route('stock-requisition.payroll-deduction', encrypt($r->id)) }}"
                                                        data-mode="{{ $pdMode }}"
                                                        data-installments="{{ max(2, $pdN) }}"
                                                        data-req-no="{{ $r->requisition_no }}"
                                                        onclick="event.preventDefault();"><i data-feather="percent"></i></a>
                                                @endif
                                                @can('delete stock requisition')
                                                    @if ($r->canDelete())
                                                        {!! \Collective\Html\FormFacade::open(['method' => 'DELETE', 'route' => ['stock-requisition.destroy', encrypt($r->id)], 'class' => 'd-inline m-0 js-void-form']) !!}
                                                        <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                        {!! \Collective\Html\FormFacade::close() !!}
                                                    @endif
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="11" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($requisitions->hasPages())
                        <div class="d-flex justify-content-center mt-3">{{ $requisitions->withQueryString()->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @can('create stock requisition')
        <div class="modal fade" id="stockRequisitionImportModal" tabindex="-1"
            aria-labelledby="stockRequisitionImportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('stock-requisition.import') }}" enctype="multipart/form-data">
                        @csrf
                        @foreach (['client_id', 'status'] as $srImportPreserve)
                            @if (request()->filled($srImportPreserve))
                                <input type="hidden" name="{{ $srImportPreserve }}" value="{{ request($srImportPreserve) }}">
                            @endif
                        @endforeach
                        <div class="modal-header">
                            <h5 class="modal-title" id="stockRequisitionImportModalLabel">{{ __('stock requisition import modal title') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            @if (session('error'))
                                <div class="alert alert-danger mb-3" role="alert">
                                    <strong>{{ __('Cannot import') }}:</strong> {{ session('error') }}
                                </div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger mb-3" role="alert">
                                    <strong>{{ __('Cannot import') }}:</strong>
                                    <ul class="mb-0 mt-1">
                                        @foreach ($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <p class="text-muted small mb-2">{{ __('stock requisition import modal intro') }}</p>
                            @if (!$access->actsForOthers(Auth::user()))
                                <p class="text-muted small mb-3">{{ __('stock requisition import guard hint') }}</p>
                            @endif
                            <div class="mb-3">
                                <a href="{{ route('stock-requisition.import.template') }}" class="btn btn-outline-secondary w-100">
                                    <i class="ti ti-download align-text-bottom me-1"></i>{{ __('Download Template Excel') }}
                                </a>
                            </div>
                            <div class="mb-3">
                                <label for="sr_import_file" class="form-label">{{ __('stock requisition import file label') }}</label>
                                <div class="border rounded d-flex flex-column align-items-center justify-content-center py-4 px-3 text-center" style="min-height: 100px; cursor: pointer; background: var(--bs-body-bg); border-style: dashed !important;" id="srImportDropzone">
                                    <input type="file" name="import_file" id="sr_import_file" class="d-none" accept=".xlsx,.xls" required>
                                    <i class="ti ti-file-upload text-muted mb-2" id="srImportDropIcon"></i>
                                    <span class="small text-muted" id="srImportDropText">{{ __('stock requisition import dropzone hint') }}</span>
                                    <span class="small text-muted mt-1" id="srImportFileName"></span>
                                </div>
                            </div>
                            <div class="mb-0">
                                <a class="text-muted text-decoration-none small" data-bs-toggle="collapse" href="#srImportFormatCollapse">
                                    <i class="ti ti-chevron-down"></i> {{ __('Format & Columns') }}
                                </a>
                                <div class="collapse mt-2 small text-muted" id="srImportFormatCollapse">
                                    {!! __('stock requisition import format collapse body') !!}
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-secondary">
                                <i class="ti ti-file-import align-text-bottom me-1"></i>{{ __('Import') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @push('script-page')
            <script>
                (function () {
                    var drop = document.getElementById('srImportDropzone');
                    var input = document.getElementById('sr_import_file');
                    var text = document.getElementById('srImportDropText');
                    var nameEl = document.getElementById('srImportFileName');
                    var icon = document.getElementById('srImportDropIcon');
                    if (!drop || !input) return;
                    var defaultHint = @json(__('stock requisition import dropzone hint'));
                    drop.onclick = function () { input.click(); };
                    input.onchange = function () {
                        var f = input.files[0];
                        if (f) {
                            text.textContent = f.name;
                            nameEl.textContent = '';
                            icon.className = 'ti ti-file-check text-success mb-2';
                            drop.classList.add('border-success');
                        } else {
                            text.textContent = defaultHint;
                            nameEl.textContent = '';
                            icon.className = 'ti ti-file-upload text-muted mb-2';
                            drop.classList.remove('border-success');
                        }
                    };
                    drop.ondragover = function (e) { e.preventDefault(); drop.classList.add('border-secondary'); };
                    drop.ondragleave = function () { drop.classList.remove('border-secondary'); };
                    drop.ondrop = function (e) {
                        e.preventDefault();
                        drop.classList.remove('border-secondary');
                        if (e.dataTransfer.files.length) {
                            input.files = e.dataTransfer.files;
                            input.dispatchEvent(new Event('change'));
                        }
                    };
                })();
            </script>
            @if (session('error') || $errors->any())
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        var importModal = document.getElementById('stockRequisitionImportModal');
                        if (importModal) {
                            var modal = new bootstrap.Modal(importModal);
                            modal.show();
                        }
                    });
                </script>
            @endif
        @endpush
    @endcan
    @if (Gate::check('manage stock requisition') || Gate::check('manage purchase request') || Gate::check('manage purchase order'))
        <div class="modal fade" id="equipmentPurchaseReportModal" tabindex="-1"
            aria-labelledby="equipmentPurchaseReportModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="equipmentPurchaseReportModalLabel">{{ __('รายงานการซื้ออุปกรณ์') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <form method="GET" action="{{ route('equipment-purchase-report.export-excel') }}" target="_blank">
                        <div class="modal-body">
                            <p class="text-muted small mb-3">{{ __('เลือกช่วงเดือน (ตามวันที่จ่าย/สร้างใบเบิก) แล้วส่งออก Excel แผ่นเดียว แบบตารางกว้าง (ซ้าย: รหัส/ชื่อ/แผนก/รวมเงิน — กลาง: กลุ่มเดือน × รายการสินค้า — ขวา: รวม/เบิก/หัก/หมายเหตุ)') }}</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('ตั้งแต่เดือน') }}</label>
                                    <input type="month" name="month_from" class="form-control" value="{{ now()->format('Y-m') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('ถึงเดือน') }}</label>
                                    <input type="month" name="month_to" class="form-control" value="{{ now()->format('Y-m') }}" required>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('ส่งออก Excel') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @can('edit stock requisition')
        <div class="modal fade" id="payrollDeductionModal" tabindex="-1" aria-labelledby="payrollDeductionModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form id="payrollDeductionForm" method="post">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header">
                            <h5 class="modal-title" id="payrollDeductionModalLabel">{{ __('กำหนดการหักเงินเดือน') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted small mb-3"><span id="payrollDeductionReqLabel"></span></p>
                            <p class="small text-muted mb-3">{{ __('โหมดแบ่งงวด: หักยอดเท่าๆ กันรายเดือน นับจากเดือนที่มีวันจ่ายของ จนครบจำนวนงวดที่กำหนด') }}</p>
                            <div class="mb-3">
                                <label class="form-label">{{ __('รูปแบบการหัก') }}</label>
                                <select name="payroll_deduction_mode" class="form-select basic-select" id="payrollDeductionMode">
                                    <option value="full">{{ __('หักเต็มจำนวน (งวดที่จ่ายของ)') }}</option>
                                    <option value="installment">{{ __('หักแบ่งงวด (ตามเดือนงวดเงินเดือน)') }}</option>
                                </select>
                            </div>
                            <div class="mb-3 d-none" id="payrollInstallmentsWrap">
                                <label class="form-label">{{ __('จำนวนงวด') }}</label>
                                <input type="number" name="payroll_deduction_installments" class="form-control" min="2" max="60" value="2" id="payrollDeductionInstallments">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
            (function () {
                var modal = document.getElementById('payrollDeductionModal');
                if (!modal) return;
                var form = document.getElementById('payrollDeductionForm');
                var modeEl = document.getElementById('payrollDeductionMode');
                var instEl = document.getElementById('payrollDeductionInstallments');
                var wrap = document.getElementById('payrollInstallmentsWrap');
                var reqLabel = document.getElementById('payrollDeductionReqLabel');

                function toggleInstallments() {
                    var isInst = modeEl.value === 'installment';
                    wrap.classList.toggle('d-none', !isInst);
                    instEl.required = isInst;
                }

                modeEl.addEventListener('change', toggleInstallments);

                modal.addEventListener('show.bs.modal', function (event) {
                    var btn = event.relatedTarget;
                    if (!btn || !form) return;
                    form.action = btn.getAttribute('data-update-url') || '#';
                    var mode = btn.getAttribute('data-mode') || 'full';
                    var inst = btn.getAttribute('data-installments') || '2';
                    modeEl.value = mode === 'installment' ? 'installment' : 'full';
                    instEl.value = inst;
                    var no = btn.getAttribute('data-req-no') || '';
                    reqLabel.textContent = no ? @json(__('เลขที่')) + ': ' + no : '';
                    toggleInstallments();
                });
            })();
        </script>
    @endcan
@endsection

@push('script-page')
    <script>
        (function () {
            function initStockRequisitionIndexFilterSelect2() {
                if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
                    return;
                }
                var $ = jQuery;
                var $form = $('form.js-sr-index-filter-form').first();
                if (!$form.length) {
                    return;
                }

                var $client = $('#sr_filter_client_id');
                if ($client.length) {
                    if ($client.hasClass('select2-hidden-accessible')) {
                        $client.select2('destroy');
                    }
                    $client.select2({
                        width: 'style',
                        placeholder: @json(__('หน่วยงาน (ทั้งหมด)')),
                        allowClear: true,
                        dropdownParent: $form,
                    });
                }

                var $status = $('#sr_filter_status');
                if ($status.length) {
                    if ($status.hasClass('select2-hidden-accessible')) {
                        $status.select2('destroy');
                    }
                    $status.select2({
                        width: 'style',
                        placeholder: @json(__('ทั้งหมด')),
                        allowClear: true,
                        minimumResultsForSearch: Infinity,
                        dropdownParent: $form,
                    });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initStockRequisitionIndexFilterSelect2);
            } else {
                initStockRequisitionIndexFilterSelect2();
            }
        })();
    </script>
@endpush
