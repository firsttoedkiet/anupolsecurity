@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@include('invoice-new.partials.th-buddhist-datepicker')

@section('page-title')
    {{ __('ใบวางบิล / แจ้งหนี้') }} - {{ __('Edit') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('ใบวางบิล / แจ้งหนี้') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit') }}</li>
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
function updateGroupLabels() {
    $('.invoice-group.normal-group:not(.deduction-group-tpl)').each(function(i) {
        $(this).find('.group-label').text('{{ __("Group") }} ' + (i + 1));
    });
    $('.invoice-group.deduction-group:not(.deduction-group-tpl)').each(function(i) {
        $(this).find('.deduction-label').text('{{ __("รายการหัก") }} ' + (i + 1));
    });
}
$(document).on('click', '.group-add', function() {
    var gIdx = $('.invoice-group:not(.deduction-group-tpl):not(.normal-group-tpl)').length;
    var tpl = ($('.invoice-group.normal-group').length ? $('.invoice-group.normal-group').first() : $('.normal-group-tpl')).clone();
    if (tpl.hasClass('normal-group-tpl')) {
        tpl.removeClass('normal-group-tpl d-none');
        tpl.find('input, select, textarea').prop('disabled', false);
    }
    tpl.find('input, textarea').val('');
    tpl.find('.child-guard-type-select').val('');
    tpl.find('.child-row').not(':first').remove();
    tpl.find('.child-qty').val('1');
    tpl.find('.child-price').val('0');
    tpl.find('.child-amount').val('0.00');
    tpl.removeAttr('data-group-idx');
    reindexGroup(tpl, gIdx);
    $('#groups-container').append(tpl);
    updateGroupLabels();
});
$(document).on('click', '.deduction-add', function() {
    var gIdx = $('.invoice-group:not(.deduction-group-tpl):not(.normal-group-tpl)').length;
    var tpl = $('.deduction-group-tpl').clone().removeClass('deduction-group-tpl d-none');
    tpl.find('input, select, textarea').prop('disabled', false);
    tpl.removeAttr('data-group-idx');
    reindexGroup(tpl, gIdx);
    $('#groups-container').append(tpl);
    updateGroupLabels();
});
$(document).on('click', '.group-remove, .deduction-remove', function() {
    var $container = $(this).closest('.invoice-group');
    var $groups = $('.invoice-group:not(.deduction-group-tpl):not(.normal-group-tpl)');
    if ($groups.length > 1) {
        $container.remove();
        $('#groups-container .invoice-group:not(.deduction-group-tpl):not(.normal-group-tpl)').each(function(gIdx) { reindexGroup($(this), gIdx); });
        updateGroupLabels();
    }
});
$(document).on('click', '.child-add', function() {
    var $group = $(this).closest('.invoice-group');
    var gIdx = $('.invoice-group').index($group);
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
    var $group = $(this).closest('.invoice-group');
    if ($group.find('.child-row').length > 1) {
        $(this).closest('.child-row').remove();
        var gIdx = $('.invoice-group').index($group);
        $group.find('.child-row').each(function(cIdx) { setChildNames($(this), gIdx, cIdx); });
    }
});
$(document).on('input', '.child-qty, .child-price', function() {
    var row = $(this).closest('.child-row');
    var qty = parseFloat(row.find('.child-qty').val()) || 0;
    var price = parseFloat(row.find('.child-price').val()) || 0;
    row.find('.child-amount').val((qty * price).toFixed(2));
});
var invMainSitesUrl = {!! json_encode(route('invoice-new.main-site-locations')) !!};
var invMainSitePh = {!! json_encode(__('เลือกไซต์ (ถ้ามี)')) !!};
function invClientSelect2() {
    var $c = $('#invoice_new_client_id');
    if (!$c.length || !$.fn.select2) {
        return;
    }
    if ($c.hasClass('select2-hidden-accessible')) {
        $c.select2('destroy');
    }
    var ph = $c.data('placeholder') || '';
    $c.select2({
        width: '100%',
        dropdownParent: $c.closest('#invoice-new-form'),
        allowClear: !!ph,
        placeholder: ph ? { id: '', text: ph } : undefined,
    });
}
function invMainSiteSelect2() {
    var $ss = $('#invoice_main_site_select');
    if (!$ss.length || !$.fn.select2) {
        return;
    }
    var ph = $ss.attr('data-placeholder') || invMainSitePh;
    if ($ss.hasClass('select2-hidden-accessible')) {
        $ss.select2('destroy');
    }
    $ss.select2({
        width: '100%',
        dropdownParent: $ss.closest('form'),
        allowClear: true,
        placeholder: {
            id: '',
            text: ph
        }
    });
}
function invClearMainSite() {
    $('#invoice_client_location_id').val('');
    $('#invoice_main_site_select').empty().append($('<option></option>').val('').text(invMainSitePh));
    invMainSiteSelect2();
    $('#invoice_main_site_select').val('').trigger('change');
}
function invRefreshMainSites(clientId, after) {
    if (!clientId) {
        invClearMainSite();
        if (typeof after === 'function') after();
        return;
    }
    $.get(invMainSitesUrl, { client_id: clientId }, function(res) {
        var $sel = $('#invoice_main_site_select');
        $sel.empty().append($('<option></option>').val('').text(invMainSitePh));
        (res.sites || []).forEach(function(s) {
            $sel.append($('<option></option>').val(String(s.location_id)).text(s.label));
        });
        invMainSiteSelect2();
        if (typeof after === 'function') after();
    });
}
$(document).on('change', '#invoice_main_site_select', function() {
    $('#invoice_client_location_id').val($(this).val() || '');
});
$(document).on('change', 'select[name="client_id"]', function() {
    var id = $(this).val();
    if (!id) {
        invClearMainSite();
        return;
    }
    $.get('{{ route("invoice-new.client-details") }}', { client_id: id }, function(res) {
        $('input[name="customer_name"]').val(res.name);
        $('textarea[name="customer_address"]').val(res.address);
        $('input[name="customer_tax_id"]').val(res.tax_id);
    });
    invRefreshMainSites(id);
});
$(function() {
    invClientSelect2();
    if (typeof window.invoiceNewInitThBuddhistDatepickers === 'function') {
        window.invoiceNewInitThBuddhistDatepickers();
    }
    var cid = $('select[name="client_id"]').val();
    if (cid) {
        invRefreshMainSites(cid, function() {
            var lid = $('#invoice_client_location_id').val();
            if (lid) {
                $('#invoice_main_site_select').val(String(lid)).trigger('change');
            }
        });
    } else {
        invMainSiteSelect2();
    }
});
$(document).on('submit', '#invoice-new-form', function(e) {
    var $form = $(this);
    if ($form.data('invoice-reindex-done')) return;
    e.preventDefault();
    $form.find('.invoice-group:not(.deduction-group-tpl):not(.normal-group-tpl)').each(function(gIdx) { reindexGroup($(this), gIdx); });
    $form.find('.deduction-group:not(.deduction-group-tpl)').each(function() {
        var groupDesc = $(this).find('[data-group-field="description"]').val() || '';
        $(this).find('.deduction-child-desc, [data-child-field="description"]').val(groupDesc);
    });
    $form.data('invoice-reindex-done', true);
    $form[0].submit();
});
$(document).on('input', '.deduction-qty, .deduction-price', function() {
    var row = $(this).closest('.child-row');
    var qty = parseFloat(row.find('.deduction-qty').val()) || 0;
    var price = parseFloat(row.find('.deduction-price').val()) || 0;
    row.find('.deduction-amount').val((qty * price).toFixed(2));
});
</script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            {{ Form::model($invoice, ['route' => ['invoice-new.update', encrypt($invoice->id)], 'method' => 'put', 'id' => 'invoice-new-form']) }}
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ข้อมูลลูกค้า') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @include('invoice-new.partials.form-copy-from', ['copyFromExcludeId' => $invoice->id])
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Client') }}</label>
                            {!! Form::select('client_id', $clients, $invoice->client_id, ['class' => 'form-control form-select', 'id' => 'invoice_new_client_id', 'data-placeholder' => __('Select client')]) !!}
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Customer Name') }} <span class="text-danger">*</span></label>
                            {{ Form::text('customer_name', $invoice->customer_name ?? $invoice->getDisplayCustomerName(), ['class' => 'form-control', 'required']) }}
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="invoice_main_site_select">{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}</label>
                            {{ Form::hidden('client_location_id', old('client_location_id', $invoice->client_location_id), ['id' => 'invoice_client_location_id']) }}
                            <select id="invoice_main_site_select" class="form-control form-select basic-select hidesearch" data-placeholder="{{ __('เลือกไซต์ (ถ้ามี)') }}">
                                <option value="">{{ __('เลือกไซต์ (ถ้ามี)') }}</option>
                            </select>
                            <small class="text-muted">{{ __('เช่นเดียวกับคอลัมน์ Site Name ในลูกค้า > รายละเอียดไซต์') }}</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('Address') }}</label>
                            {{ Form::textarea('customer_address', $invoice->customer_address ?? $invoice->getDisplayCustomerAddress(), ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('Tax ID') }}</label>
                            {{ Form::text('customer_tax_id', $invoice->customer_tax_id ?? $invoice->getDisplayCustomerTaxId(), ['class' => 'form-control']) }}
                            <small class="text-muted">{{ __('บันทึกใบวางบิลแล้ว ที่อยู่และเลขภาษีจะอัปเดตในข้อมูลลูกค้า และใบเสร็จที่เชื่อมจะอัปเดตตาม') }}</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Invoice Date') }} <span class="text-danger">*</span></label>
                            {{ Form::text('invoice_date', old('invoice_date', $invoice->invoice_date?->format('Y-m-d')), ['class' => 'form-control invoice-th-datepicker', 'id' => 'invoice_new_invoice_date', 'required', 'autocomplete' => 'off']) }}
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Receipt date') }}</label>
                            {{ Form::text('receipt_date', old('receipt_date', optional($invoice->receipt_date)->format('Y-m-d')), ['class' => 'form-control invoice-th-datepicker', 'id' => 'invoice_new_receipt_date', 'autocomplete' => 'off']) }}
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Book No') }}</label>
                            {{ Form::text('book_no', $invoice->book_no ?? '001', ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">{{ __('Ref No') }}</label>
                            {{ Form::text('ref_no', $invoice->ref_no, array_filter([
                                'class' => 'form-control' . (canEditRefNo() ? '' : ' bg-light'),
                                'readonly' => canEditRefNo() ? null : true,
                            ])) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('สถานะ') }}</label>
                            {!! Form::select('status', \App\Models\InvoiceNew::$statuses, $invoice->status ?? 'pending', ['class' => 'form-control form-select']) !!}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Period start date') }}</label>
                            {{ Form::text('period_start_date', old('period_start_date', optional($invoice->period_start_date)->format('Y-m-d')), ['class' => 'form-control invoice-th-datepicker', 'id' => 'invoice_new_period_start_date', 'autocomplete' => 'off']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Period end date') }}</label>
                            {{ Form::text('period_end_date', old('period_end_date', optional($invoice->period_end_date)->format('Y-m-d')), ['class' => 'form-control invoice-th-datepicker', 'id' => 'invoice_new_period_end_date', 'autocomplete' => 'off']) }}
                        </div>
                        @php $invVatOn = (bool) ($invoice->vat_included ?? true); @endphp
                        <div class="col-md-12">
                            <label class="form-label">{{ __('VAT') }}</label>
                            <div class="border rounded p-3 bg-light">
                                <div class="form-check form-check-inline">
                                    {{ Form::radio('vat_included', '1', $invVatOn, ['class' => 'form-check-input', 'id' => 'inv_vat_yes']) }}
                                    <label class="form-check-label" for="inv_vat_yes">{{ __('With VAT') }}</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    {{ Form::radio('vat_included', '0', !$invVatOn, ['class' => 'form-check-input', 'id' => 'inv_vat_no']) }}
                                    <label class="form-check-label" for="inv_vat_no">{{ __('Without VAT') }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="mb-0">{{ __('Invoice Items') }}</h5>
                        <small id="inv-contract-items-hint" class="text-muted d-none"></small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary d-none" id="inv-fill-all-contract-items">
                            <i class="ti ti-file-invoice"></i> {{ __('เติมรายการจากสัญญา') }}
                        </button>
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
                        @forelse ($invoice->items as $gIdx => $group)
                            @if($group->is_deduction ?? false)
                            <div class="invoice-group deduction-group border rounded p-3 mb-3 border-warning" data-group-idx="{{ $gIdx }}">
                                {{ Form::hidden("groups[{$gIdx}][is_deduction]", 1, ['data-group-field' => 'is_deduction']) }}
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="deduction-label text-warning">{{ __('รายการหัก') }} {{ $gIdx + 1 }}</strong>
                                    <button type="button" class="btn btn-sm btn-outline-danger deduction-remove"><i class="ti ti-trash"></i></button>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">{{ __('หักค่าอะไร') }} <span class="text-danger">*</span></label>
                                    {{ Form::text("groups[{$gIdx}][description]", $group->description, ['class' => 'form-control', 'data-group-field' => 'description']) }}
                                </div>
                                @include('invoice-new.partials.group-notes-fields', [
                                    'namePrefix' => "groups[{$gIdx}]",
                                    'notesValue' => $group->notes,
                                    'notesExtraValue' => $group->notes_extra ?? null,
                                ])
                                <div class="children-container">
                                    @foreach ($group->children as $cIdx => $child)
                                    <div class="child-row row g-2 mb-2 align-items-end">
                                        {{ Form::hidden("groups[{$gIdx}][children][{$cIdx}][description]", $group->description ?? $child->description, ['class' => 'deduction-child-desc', 'data-child-field' => 'description']) }}
                                        <div class="col-md-2">
                                            <label class="form-label">{{ __('Qty') }}</label>
                                            {{ Form::number("groups[{$gIdx}][children][{$cIdx}][quantity]", $child->quantity, ['class' => 'form-control deduction-qty', 'step' => '0.01', 'min' => '0.01', 'data-child-field' => 'quantity']) }}
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">{{ __('Unit Price') }}</label>
                                            {{ Form::number("groups[{$gIdx}][children][{$cIdx}][unit_price]", $child->unit_price, ['class' => 'form-control deduction-price', 'step' => '0.01', 'min' => '0', 'data-child-field' => 'unit_price']) }}
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">{{ __('Amount') }}</label>
                                            {{ Form::text("groups[{$gIdx}][children][{$cIdx}][amount]", number_format($child->amount, 2), ['class' => 'form-control deduction-amount', 'readonly', 'data-child-field' => 'amount']) }}
                                        </div>
                                    </div>
                                    @endforeach
                                    @if ($group->children->isEmpty())
                                    <div class="child-row row g-2 mb-2 align-items-end">
                                        {{ Form::hidden("groups[{$gIdx}][children][0][description]", $group->description ?? '', ['class' => 'deduction-child-desc', 'data-child-field' => 'description']) }}
                                        <div class="col-md-2">
                                            <label class="form-label">{{ __('Qty') }}</label>
                                            {{ Form::number("groups[{$gIdx}][children][0][quantity]", 1, ['class' => 'form-control deduction-qty', 'step' => '0.01', 'min' => '0.01', 'data-child-field' => 'quantity']) }}
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">{{ __('Unit Price') }}</label>
                                            {{ Form::number("groups[{$gIdx}][children][0][unit_price]", 0, ['class' => 'form-control deduction-price', 'step' => '0.01', 'min' => '0', 'data-child-field' => 'unit_price']) }}
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">{{ __('Amount') }}</label>
                                            {{ Form::text("groups[{$gIdx}][children][0][amount]", '0.00', ['class' => 'form-control deduction-amount', 'readonly', 'data-child-field' => 'amount']) }}
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            @else
                            <div class="invoice-group normal-group border rounded p-3 mb-3" data-group-idx="{{ $gIdx }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="group-label">{{ __('Group') }} {{ $gIdx + 1 }}</strong>
                                    <button type="button" class="btn btn-sm btn-outline-danger group-remove"><i class="ti ti-trash"></i></button>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">{{ __('Group Description') }} <span class="text-danger">*</span></label>
                                    {{ Form::text("groups[{$gIdx}][description]", $group->description, ['class' => 'form-control', 'data-group-field' => 'description']) }}
                                </div>
                                @include('invoice-new.partials.group-notes-fields', [
                                    'namePrefix' => "groups[{$gIdx}]",
                                    'notesValue' => $group->notes,
                                    'notesExtraValue' => $group->notes_extra ?? null,
                                ])
                                <div class="children-container">
                                    @foreach ($group->children as $cIdx => $child)
                                        <div class="child-row row g-2 mb-2 align-items-end">
                                            <div class="col-md-5">
                                                <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                                <select class="form-control form-select child-guard-type-select mb-1">
                                                    @foreach($guardTypes as $id => $name)
                                                        <option value="{{ $id }}" data-name="{{ $id !== '' ? $name : '' }}">{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                                {{ Form::text("groups[{$gIdx}][children][{$cIdx}][description]", $child->description, ['class' => 'form-control child-desc', 'data-child-field' => 'description', 'placeholder' => 'เช่น 1.1 หัวหน้าชุดพนักงานรักษาความปลอดภัย หรือเลือกจากประเภทด้านบน']) }}
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">{{ __('Qty') }}</label>
                                                {{ Form::number("groups[{$gIdx}][children][{$cIdx}][quantity]", $child->quantity, ['class' => 'form-control child-qty', 'step' => '0.01', 'min' => '0.01', 'data-child-field' => 'quantity']) }}
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">{{ __('Unit Price') }}</label>
                                                {{ Form::number("groups[{$gIdx}][children][{$cIdx}][unit_price]", $child->unit_price, ['class' => 'form-control child-price', 'step' => '0.01', 'min' => '0', 'data-child-field' => 'unit_price']) }}
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">{{ __('Amount') }}</label>
                                                {{ Form::text("groups[{$gIdx}][children][{$cIdx}][amount]", number_format($child->amount, 2), ['class' => 'form-control child-amount', 'readonly', 'data-child-field' => 'amount']) }}
                                            </div>
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-sm btn-outline-danger child-remove"><i class="ti ti-trash"></i></button>
                                            </div>
                                        </div>
                                    @endforeach
                                    @if ($group->children->isEmpty())
                                        <div class="child-row row g-2 mb-2 align-items-end">
                                            <div class="col-md-5">
                                                <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                                <select class="form-control form-select child-guard-type-select mb-1">
                                                    @foreach($guardTypes as $id => $name)
                                                        <option value="{{ $id }}" data-name="{{ $id !== '' ? $name : '' }}">{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                                {{ Form::text("groups[{$gIdx}][children][0][description]", null, ['class' => 'form-control child-desc', 'data-child-field' => 'description', 'placeholder' => 'เช่น 1.1 หัวหน้าชุดพนักงานรักษาความปลอดภัย หรือเลือกจากประเภทด้านบน']) }}
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">{{ __('Qty') }}</label>
                                                {{ Form::number("groups[{$gIdx}][children][0][quantity]", 1, ['class' => 'form-control child-qty', 'step' => '0.01', 'min' => '0.01', 'data-child-field' => 'quantity']) }}
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">{{ __('Unit Price') }}</label>
                                                {{ Form::number("groups[{$gIdx}][children][0][unit_price]", 0, ['class' => 'form-control child-price', 'step' => '0.01', 'min' => '0', 'data-child-field' => 'unit_price']) }}
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">{{ __('Amount') }}</label>
                                                {{ Form::text("groups[{$gIdx}][children][0][amount]", '0.00', ['class' => 'form-control child-amount', 'readonly', 'data-child-field' => 'amount']) }}
                                            </div>
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-sm btn-outline-danger child-remove"><i class="ti ti-trash"></i></button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary child-add">
                                    <i class="ti ti-plus"></i> {{ __('Add Item') }}
                                </button>
                            </div>
                            @endif
                        @empty
                            <div class="invoice-group normal-group border rounded p-3 mb-3" data-group-idx="0">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong class="group-label">{{ __('Group') }} 1</strong>
                                    <button type="button" class="btn btn-sm btn-outline-danger group-remove"><i class="ti ti-trash"></i></button>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">{{ __('Group Description') }} <span class="text-danger">*</span></label>
                                    {{ Form::text('groups[0][description]', null, ['class' => 'form-control', 'data-group-field' => 'description']) }}
                                </div>
                                @include('invoice-new.partials.group-notes-fields', ['namePrefix' => 'groups[0]'])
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
                                            {{ Form::number('groups[0][children][0][unit_price]', 0, ['class' => 'form-control child-price', 'step' => '0.01', 'min' => '0', 'data-child-field' => 'unit_price']) }}
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">{{ __('Amount') }}</label>
                                            {{ Form::text('groups[0][children][0][amount]', '0.00', ['class' => 'form-control child-amount', 'readonly', 'data-child-field' => 'amount']) }}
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
                        @endforelse
                        <!-- Template for normal group (hidden, disabled to prevent form submit) -->
                        <div class="invoice-group normal-group normal-group-tpl d-none border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="group-label">{{ __('Group') }} 1</strong>
                                <button type="button" class="btn btn-sm btn-outline-danger group-remove"><i class="ti ti-trash"></i></button>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">{{ __('Group Description') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" data-group-field="description" disabled>
                            </div>
                            @include('invoice-new.partials.group-notes-fields', ['disabled' => true])
                            <div class="children-container">
                                <div class="child-row row g-2 mb-2 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label">{{ __('Description') }} <span class="text-danger">*</span></label>
                                        <select class="form-control form-select child-guard-type-select mb-1" disabled>
                                            @foreach($guardTypes as $id => $name)
                                                <option value="{{ $id }}" data-name="{{ $id !== '' ? $name : '' }}">{{ $name }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" class="form-control child-desc" data-child-field="description" disabled>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Qty') }}</label>
                                        <input type="number" class="form-control child-qty" step="0.01" min="0.01" value="1" data-child-field="quantity" disabled>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Unit Price') }}</label>
                                        <input type="number" class="form-control child-price" step="0.01" min="0" value="0" data-child-field="unit_price" disabled>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Amount') }}</label>
                                        <input type="text" class="form-control child-amount" value="0.00" readonly data-child-field="amount" disabled>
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
                        <div class="invoice-group deduction-group deduction-group-tpl d-none border rounded p-3 mb-3 border-warning">
                            <input type="hidden" value="1" data-group-field="is_deduction" disabled>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <strong class="deduction-label text-warning">{{ __('รายการหัก') }} 1</strong>
                                <button type="button" class="btn btn-sm btn-outline-danger deduction-remove"><i class="ti ti-trash"></i></button>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">{{ __('หักค่าอะไร') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" data-group-field="description" placeholder="{{ __('เช่น หัก ณ ที่จ่าย 3%') }}" disabled>
                            </div>
                            @include('invoice-new.partials.group-notes-fields', ['disabled' => true])
                            <div class="children-container">
                                <div class="child-row row g-2 mb-2 align-items-end">
                                    <input type="hidden" class="deduction-child-desc" data-child-field="description" value="" disabled>
                                    <div class="col-md-2">
                                        <label class="form-label">{{ __('Qty') }}</label>
                                        <input type="number" class="form-control deduction-qty" step="0.01" min="0.01" value="1" data-child-field="quantity" disabled>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Unit Price') }}</label>
                                        <input type="number" class="form-control deduction-price" step="0.01" min="0" value="0" data-child-field="unit_price" disabled>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Amount') }}</label>
                                        <input type="text" class="form-control deduction-amount" value="0.00" readonly data-child-field="amount" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @include('invoice-new.partials.form-totals-summary')
            @include('invoice-new.partials.form-contract-items')

            <div class="mb-3 d-flex justify-content-end gap-2">
                <a href="{{ route('invoice-new.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                <a href="{{ route('invoice-new.print', encrypt($invoice->id)) }}" class="btn btn-outline-secondary" target="_blank">{{ __('View') }}</a>
                {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary']) }}
            </div>
            {{ Form::close() }}

            @can('edit invoice-new')
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('ลายเซ็นในเอกสาร (4 ช่อง)') }}</h5>
                    </div>
                    <div class="card-body">
                        {{ Form::open(['route' => ['invoice-new.signatures', encrypt($invoice->id)], 'method' => 'POST', 'id' => 'invoice-new-sig-form']) }}
                        <p class="text-muted small mb-3">{{ __('ลงลายเซ็นได้ครบ 4 ช่องตามเอกสาร หรือเฉพาะช่องที่ต้องการ') }}</p>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">{{ __('1. ผู้รับนัดชำระเงิน') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'payment_appointment_receiver', 'existingPath' => $invoice->sign_payment_appointment_receiver])
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">{{ __('2. ผู้รับวางบิล') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'invoice_receiver', 'existingPath' => $invoice->sign_invoice_receiver])
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">{{ __('3. ผู้วางบิล') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'invoice_submitter', 'existingPath' => $invoice->sign_invoice_submitter])
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">{{ __('4. ผู้มีอำนาจลงนาม') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'authorized_signatory', 'existingPath' => $invoice->sign_authorized_signatory])
                        </div>
                        <div class="mt-2">
                            {{ Form::submit(__('บันทึกลายเซ็น'), ['class' => 'btn btn-primary btn-sm']) }}
                        </div>
                        {{ Form::close() }}
                    </div>
                </div>
            @endcan
        </div>
    </div>
@endsection
