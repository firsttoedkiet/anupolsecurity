@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@include('receipt.partials.th-buddhist-datepicker')

@section('page-title')
    {{ __('ใบรับ') }} - {{ __('Create') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('receipt.index') }}">{{ __('ใบรับ') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Create') }}</li>
@endsection

@push('script-page')
<script>
function setChildNames($row, gIdx, cIdx) {
    $row.find('[data-child-field]').each(function() {
        var field = $(this).data('child-field');
        $(this).attr('name', 'groups[' + gIdx + '][children][' + cIdx + '][' + field + ']');
    });
}
function setGroupNames($group, gIdx) {
    $group.find('[data-group-field]').each(function() {
        $(this).attr('name', 'groups[' + gIdx + '][' + $(this).data('group-field') + ']');
    });
}
function reindexGroup($group, gIdx) {
    setGroupNames($group, gIdx);
    $group.find('.child-row').each(function(cIdx) { setChildNames($(this), gIdx, cIdx); });
}
$(document).on('click', '.group-add', function() {
    var gIdx = $('.receipt-group:not(.deduction-group-tpl)').length;
    var tpl = $('.receipt-group.normal-group').first().clone();
    tpl.find('input, textarea').val('');
    tpl.find('select.group-invoice-select').val('');
    tpl.find('.child-guard-type-select').val('');
    tpl.find('.child-row').not(':first').remove();
    tpl.find('.child-qty').val('1');
    tpl.find('.child-price').val('0');
    tpl.find('.child-amount').val('0.00');
    tpl.attr('data-group-idx', gIdx);
    reindexGroup(tpl, gIdx);
    $('#groups-container').append(tpl);
});
$(document).on('click', '.deduction-add', function() {
    var gIdx = $('.receipt-group:not(.deduction-group-tpl)').length;
    var tpl = $('.deduction-group-tpl').clone().removeClass('deduction-group-tpl d-none');
    tpl.find('input, select, textarea').prop('disabled', false);
    reindexGroup(tpl, gIdx);
    $('#groups-container').append(tpl);
});
$(document).on('click', '.group-remove, .deduction-remove', function() {
    var $groups = $('.receipt-group:not(.deduction-group-tpl)');
    if ($groups.length > 1) {
        $(this).closest('.receipt-group').remove();
        $('#groups-container .receipt-group:not(.deduction-group-tpl)').each(function(gIdx) { reindexGroup($(this), gIdx); });
    }
});
$(document).on('click', '.child-add', function() {
    var $group = $(this).closest('.receipt-group');
    var gIdx = $('.receipt-group').index($group);
    var cIdx = $group.find('.child-row').length;
    var tpl = $group.find('.child-row').first().clone();
    tpl.find('input').val('');
    tpl.find('.child-guard-type-select').val('');
    tpl.find('.child-qty').val('1');
    tpl.find('.child-price').val('0');
    tpl.find('.child-amount').val('0.00');
    setChildNames(tpl, gIdx, cIdx);
    $group.find('.children-container').append(tpl);
});
$(document).on('click', '.child-remove', function() {
    var $group = $(this).closest('.receipt-group');
    if ($group.find('.child-row').length > 1) {
        $(this).closest('.child-row').remove();
        var gIdx = $('.receipt-group').index($group);
        $group.find('.child-row').each(function(cIdx) { setChildNames($(this), gIdx, cIdx); });
    }
});
$(document).on('input', '.child-qty, .child-price', function() {
    var row = $(this).closest('.child-row');
    var qty = parseFloat(row.find('.child-qty').val()) || 0;
    var price = parseFloat(row.find('.child-price').val()) || 0;
    row.find('.child-amount').val((qty * price).toFixed(2));
});
$(document).on('change', '.child-guard-type-select', function() {
    $(this).closest('.child-row').find('.child-desc').val($(this).find('option:selected').data('name') || '');
});
function rcClientSelect2() {
    var $c = $('#receipt_client_id');
    if (!$c.length || !$.fn.select2) {
        return;
    }
    if ($c.hasClass('select2-hidden-accessible')) {
        $c.select2('destroy');
    }
    var ph = $c.data('placeholder') || '';
    $c.select2({
        width: '100%',
        dropdownParent: $c.closest('form'),
        allowClear: !!ph,
        placeholder: ph ? { id: '', text: ph } : undefined,
    });
}
window.rcClientSelect2 = rcClientSelect2;
$(document).on('change', 'select[name="client_id"]', function() {
    var id = $(this).val();
    if (!id) {
        $('input[name="customer_name"]').val('');
        $('textarea[name="customer_address"]').val('');
        $('input[name="customer_tax_id"]').val('');
        if (typeof window.rcClearMainSite === 'function') window.rcClearMainSite();
        return;
    }
    $.get('{{ route("receipt.client-details") }}', { client_id: id }, function(res) {
        $('input[name="customer_name"]').val(res.name);
        $('textarea[name="customer_address"]').val(res.address);
        $('input[name="customer_tax_id"]').val(res.tax_id);
    });
    if (typeof window.rcRefreshMainSites === 'function') window.rcRefreshMainSites(id);
});
$(document).on('change', '.group-invoice-select', function() {
    var $select = $(this);
    var invoiceId = $select.val();
    var $group = $select.closest('.receipt-group');
    if (!invoiceId) return;
    var $firstRow = $('.receipt-group.normal-group').first().find('.child-row').first();
    if (!$firstRow.length) return;
    $.get('{{ route("receipt.invoice-details") }}', { invoice_id: invoiceId }, function(res) {
        if (!res.groups || res.groups.length === 0) return;
        var first = res.groups[0];
        $group.find('[data-group-field="description"]').val(first.description || '');
        $group.find('[data-group-field="notes"]').val(first.notes || '');
        var $container = $group.find('.children-container');
        $container.empty();
        var gIdx = $('.receipt-group:not(.deduction-group-tpl)').index($group);
        (first.children || []).forEach(function(c, cIdx) {
            var $row = $firstRow.clone();
            $row.find('.child-desc').val(c.description || '');
            $row.find('.child-qty').val(c.quantity || 1);
            $row.find('.child-price').val(c.unit_price || 0);
            $row.find('.child-amount').val((c.amount || 0).toFixed(2));
            $row.find('.child-guard-type-select').val('');
            setChildNames($row, gIdx, cIdx);
            $container.append($row);
        });
        if ((first.children || []).length === 0) {
            var $row = $firstRow.clone();
            $row.find('input').val('');
            $row.find('.child-guard-type-select').val('');
            $row.find('.child-qty').val('1');
            $row.find('.child-price').val('0');
            $row.find('.child-amount').val('0.00');
            setChildNames($row, gIdx, 0);
            $container.append($row);
        }
        if (res.groups.length > 1) {
            for (var i = 1; i < res.groups.length; i++) {
                var grp = res.groups[i];
                var newGIdx = $('.receipt-group:not(.deduction-group-tpl)').length;
                var $newGroup, $sourceRow;
                if (grp.is_deduction) {
                    $newGroup = $('.deduction-group-tpl').clone().removeClass('deduction-group-tpl d-none');
                    $newGroup.find('input, select, textarea').prop('disabled', false);
                    $sourceRow = $newGroup.find('.child-row').first();
                    $newGroup.find('[data-group-field="description"]').val(grp.description || '');
                    $newGroup.find('[data-group-field="notes"]').val(grp.notes || '');
                    var $newContainer = $newGroup.find('.children-container');
                    $newContainer.empty();
                    (grp.children || []).forEach(function(c, cIdx) {
                        var $row = $sourceRow.clone();
                        $row.find('.deduction-child-desc, [data-child-field="description"]').val(grp.description || c.description || '');
                        $row.find('.deduction-qty').val(c.quantity || 1);
                        $row.find('.deduction-price').val(c.unit_price || 0);
                        $row.find('.deduction-amount').val((c.amount || 0).toFixed(2));
                        setChildNames($row, newGIdx, cIdx);
                        $newContainer.append($row);
                    });
                    if ((grp.children || []).length === 0) {
                        var $row = $sourceRow.clone();
                        $row.find('.deduction-child-desc, [data-child-field="description"]').val(grp.description || '');
                        $row.find('.deduction-qty').val('1');
                        $row.find('.deduction-price').val('0');
                        $row.find('.deduction-amount').val('0.00');
                        setChildNames($row, newGIdx, 0);
                        $newContainer.append($row);
                    }
                } else {
                    $newGroup = $('.receipt-group.normal-group').first().clone();
                    $newGroup.find('input, textarea').val('');
                    $newGroup.find('.group-invoice-select').val(invoiceId);
                    $newGroup.find('[data-group-field="description"]').val(grp.description || '');
                    $newGroup.find('[data-group-field="notes"]').val(grp.notes || '');
                    var $newContainer = $newGroup.find('.children-container');
                    $newContainer.empty();
                    (grp.children || []).forEach(function(c, cIdx) {
                        var $row = $firstRow.clone();
                        $row.find('.child-desc').val(c.description || '');
                        $row.find('.child-qty').val(c.quantity || 1);
                        $row.find('.child-price').val(c.unit_price || 0);
                        $row.find('.child-amount').val((c.amount || 0).toFixed(2));
                        $row.find('.child-guard-type-select').val('');
                        setChildNames($row, newGIdx, cIdx);
                        $newContainer.append($row);
                    });
                    if ((grp.children || []).length === 0) {
                        var $row = $firstRow.clone();
                        $row.find('input').val('');
                        $row.find('.child-guard-type-select').val('');
                        $row.find('.child-qty').val('1');
                        $row.find('.child-price').val('0');
                        $row.find('.child-amount').val('0.00');
                        setChildNames($row, newGIdx, 0);
                        $newContainer.append($row);
                    }
                }
                reindexGroup($newGroup, newGIdx);
                $('#groups-container').append($newGroup);
            }
            $('#groups-container .receipt-group:not(.deduction-group-tpl)').each(function(idx) {
                reindexGroup($(this), idx);
            });
        } else {
            reindexGroup($group, gIdx);
        }
    });
});
$(document).on('submit', '#receipt-form', function(e) {
    var $form = $(this);
    if ($form.data('receipt-reindex-done')) return;
    e.preventDefault();
    $form.find('.receipt-group:not(.deduction-group-tpl)').each(function(gIdx) { reindexGroup($(this), gIdx); });
    $form.find('.deduction-group:not(.deduction-group-tpl)').each(function() {
        var groupDesc = $(this).find('[data-group-field="description"]').val() || '';
        $(this).find('.deduction-child-desc, [data-child-field="description"]').val(groupDesc);
    });
    $form.data('receipt-reindex-done', true);
    $form[0].submit();
});
$(document).on('input', '.deduction-qty, .deduction-price', function() {
    var row = $(this).closest('.child-row');
    var qty = parseFloat(row.find('.deduction-qty').val()) || 0;
    var price = parseFloat(row.find('.deduction-price').val()) || 0;
    row.find('.deduction-amount').val((qty * price).toFixed(2));
});
</script>
@include('receipt.partials.invoice-header-fill-script')
<script>
$(function() {
    rcClientSelect2();
    if (typeof window.receiptInitThBuddhistDatepickers === 'function') {
        window.receiptInitThBuddhistDatepickers();
    }
    var cid = $('select[name="client_id"]').val();
    if (cid && typeof window.rcRefreshMainSites === 'function') {
        window.rcRefreshMainSites(cid, function() {
            var lid = $('#receipt_client_location_id').val();
            if (lid) {
                $('#receipt_main_site_select').val(String(lid)).trigger('change');
            }
        });
    } else if (typeof window.rcMainSiteSelect2 === 'function') {
        window.rcMainSiteSelect2();
    }
});
</script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            {{ Form::open(['route' => 'receipt.store', 'method' => 'post', 'id' => 'receipt-form']) }}
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ข้อมูลลูกค้า') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Reference invoice (full document)') }}</label>
                            {!! Form::select('invoice_new_id', $invoices, null, ['class' => 'form-control form-select header-invoice-select']) !!}
                            <small class="text-muted">{{ __('Select to copy customer, VAT, period and all line items from bill/invoice.') }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Client') }}</label>
                            {!! Form::select('client_id', $clients, null, ['class' => 'form-control form-select', 'id' => 'receipt_client_id', 'data-placeholder' => __('Select client')]) !!}
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Customer Name') }} <span class="text-danger">*</span></label>
                            {{ Form::text('customer_name', null, ['class' => 'form-control', 'required']) }}
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="receipt_main_site_select">{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}</label>
                            {{ Form::hidden('client_location_id', old('client_location_id'), ['id' => 'receipt_client_location_id']) }}
                            <select id="receipt_main_site_select" class="form-control form-select basic-select hidesearch" data-placeholder="{{ __('เลือกไซต์ (ถ้ามี)') }}">
                                <option value="">{{ __('เลือกไซต์ (ถ้ามี)') }}</option>
                            </select>
                            <small class="text-muted">{{ __('เช่นเดียวกับคอลัมน์ Site Name ในลูกค้า > รายละเอียดไซต์') }}</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Address') }}</label>
                            {{ Form::textarea('customer_address', null, ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Tax ID') }}</label>
                            {{ Form::text('customer_tax_id', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Receipt Date') }} <span class="text-danger">*</span></label>
                            {{ Form::text('receipt_date', old('receipt_date', date('Y-m-d')), ['class' => 'form-control receipt-th-datepicker', 'required', 'autocomplete' => 'off']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Book No') }}</label>
                            {{ Form::text('book_no', '001', ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Ref No') }}</label>
                            {{ Form::text('ref_no', null, ['class' => 'form-control bg-light', 'placeholder' => getReceiptRefNo(), 'readonly']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Period start date') }}</label>
                            {{ Form::text('period_start_date', old('period_start_date'), ['class' => 'form-control receipt-th-datepicker', 'autocomplete' => 'off']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Period end date') }}</label>
                            {{ Form::text('period_end_date', old('period_end_date'), ['class' => 'form-control receipt-th-datepicker', 'autocomplete' => 'off']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('รับเงินวันที่') }}</label>
                            {{ Form::text('payment_received_date', old('payment_received_date'), ['class' => 'form-control receipt-th-datepicker', 'autocomplete' => 'off']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('ยอดเงินรับจริง') }}</label>
                            {{ Form::number('actual_received_amount', old('actual_received_amount'), ['class' => 'form-control', 'step' => '0.01', 'min' => '0', 'placeholder' => '0.00']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Fee') }}</label>
                            {{ Form::number('fee', old('fee'), ['class' => 'form-control', 'step' => '0.01', 'placeholder' => '0.00']) }}
                            <div class="form-text">{{ __('Fee auto calculated hint') }}</div>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">{{ __('VAT') }}</label>
                            <div class="border rounded p-3 bg-light">
                                <div class="form-check form-check-inline">
                                    {{ Form::radio('vat_included', '1', true, ['class' => 'form-check-input', 'id' => 'rc_vat_yes']) }}
                                    <label class="form-check-label" for="rc_vat_yes">{{ __('With VAT') }}</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    {{ Form::radio('vat_included', '0', false, ['class' => 'form-check-input', 'id' => 'rc_vat_no']) }}
                                    <label class="form-check-label" for="rc_vat_no">{{ __('Without VAT') }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5>{{ __('Receipt Items') }}</h5>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary group-add">
                            <i class="ti ti-plus"></i> {{ __('Add Group') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning deduction-add">
                            <i class="ti ti-minus"></i> {{ __('เพิ่มรายการหัก') }}
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="groups-container">
                        <div class="receipt-group normal-group border rounded p-3 mb-3" data-group-idx="0">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong>{{ __('Group') }} 1</strong>
                                <button type="button" class="btn btn-sm btn-outline-danger group-remove"><i class="ti ti-trash"></i></button>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">{{ __('อ้างอิงใบแจ้งหนี้') }}</label>
                                {!! Form::select('groups[0][invoice_new_id]', $invoices, null, ['class' => 'form-control form-select group-invoice-select', 'data-group-field' => 'invoice_new_id']) !!}
                            </div>
                            <div class="mb-2">
                                <label class="form-label">{{ __('Group Description') }} <span class="text-danger">*</span></label>
                                {{ Form::text('groups[0][description]', null, ['class' => 'form-control', 'data-group-field' => 'description', 'placeholder' => 'เช่น ค่าใช้บริการรักษาความปลอดภัยประจำเดือน ก.พ.69']) }}
                            </div>
                            <div class="mb-2">
                                <label class="form-label">{{ __('Notes') }}</label>
                                {{ Form::text('groups[0][notes]', null, ['class' => 'form-control', 'data-group-field' => 'notes', 'placeholder' => 'เช่น ปฏิบัติงาน วันที่ 1-28 ก.พ.69']) }}
                            </div>
                            <div class="children-container">
                                <div class="child-row row g-2 mb-2 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                        <select class="form-control form-select child-guard-type-select mb-1">
                                            @foreach($guardTypes as $id => $name)
                                                <option value="{{ $id }}" data-name="{{ $id !== '' ? $name : '' }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
                                        {{ Form::text('groups[0][children][0][description]', null, ['class' => 'form-control child-desc', 'data-child-field' => 'description', 'placeholder' => 'เช่น 1.1 หัวหน้าชุดพนักงานรักษาความปลอดภัย หรือเลือกจากประเภทด้านบน']) }}
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Qty') }}</label>
                                        {{ Form::number('groups[0][children][0][quantity]', 1, ['class' => 'form-control child-qty', 'step' => '0.01', 'min' => '0.01', 'data-child-field' => 'quantity']) }}
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Unit Price') }}</label>
                                        {{ Form::number('groups[0][children][0][unit_price]', 0, ['data-money-input' => '', 'class' => 'form-control child-price', 'step' => '0.01', 'min' => '0', 'data-child-field' => 'unit_price']) }}
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Amount') }}</label>
                                        {{ Form::text('groups[0][children][0][amount]', '0.00', ['data-money-input' => '', 'class' => 'form-control child-amount', 'readonly', 'data-child-field' => 'amount']) }}
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="btn btn-sm btn-outline-danger child-remove"><i class="ti ti-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary child-add">
                                <i class="ti ti-plus"></i> {{ __('Add Item') }}
                            </button>
                        </div>
                        <!-- Template for deduction group (hidden, disabled to prevent form submit) -->
                        <div class="receipt-group deduction-group deduction-group-tpl d-none border rounded p-3 mb-3 border-warning">
                            <input type="hidden" value="1" data-group-field="is_deduction" disabled>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="deduction-label text-warning">{{ __('รายการหัก') }} 1</strong>
                                <button type="button" class="btn btn-sm btn-outline-danger deduction-remove"><i class="ti ti-trash"></i></button>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">{{ __('หักค่าอะไร') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" data-group-field="description" placeholder="{{ __('เช่น หัก ณ ที่จ่าย 3%') }}" disabled>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">{{ __('Notes') }}</label>
                                <input type="text" class="form-control" data-group-field="notes" disabled>
                            </div>
                            <div class="children-container">
                                <div class="child-row row g-2 mb-2 align-items-end">
                                    <input type="hidden" class="deduction-child-desc" data-child-field="description" value="" disabled>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Qty') }}</label>
                                        <input type="number" class="form-control deduction-qty" step="0.01" min="0.01" value="1" data-child-field="quantity" disabled>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Unit Price') }}</label>
                                        <input data-money-input type="number" class="form-control deduction-price" step="0.01" min="0" value="0" data-child-field="unit_price" disabled>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Amount') }}</label>
                                        <input data-money-input type="text" class="form-control deduction-amount" value="0.00" readonly data-child-field="amount" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <a href="{{ route('receipt.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary']) }}
            </div>
            {{ Form::close() }}
        </div>
    </div>
@endsection
