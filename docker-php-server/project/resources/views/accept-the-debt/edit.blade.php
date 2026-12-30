@extends('layouts.app')
@php
use Collective\Html\FormFacade as Form;
@endphp
@section('page-title')
    {{ __('แก้ไขหนังสือยอมรับสภาพหนี้') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('accept-the-debt.index') }}">{{ __('รับสภาพหนี้') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($record, ['route' => ['accept-the-debt.update', encrypt($record->id)], 'method' => 'PUT', 'id' => 'accept-the-debt-form']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('หนังสือยินยอมรับสภาพหนี้') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="form-group col-md-4">
                            {{ Form::label('document_date', __('วันที่เอกสาร'), ['class' => 'form-label']) }}
                            {{ Form::text('document_date', old('document_date', $record->document_date?->format('Y-m-d')), ['class' => 'form-control', 'id' => 'document_date', 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('document_no', __('เลขที่เอกสาร'), ['class' => 'form-label']) }}
                            {{ Form::text('document_no', old('document_no', $record->document_no), ['class' => 'form-control']) }}
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('ข้อมูลพนักงาน') }}</h6>
                    <div class="row mb-3">
                        <div class="form-group col-md-12">
                            {{ Form::label('guard_id', __('เลือกเจ้าหน้าที่'), ['class' => 'form-label']) }}
                            <select id="guard_id" name="guard_id" class="form-control form-select" required="required">
                                <option value="">{{ __('เลือกเจ้าหน้าที่') }}</option>
                                @foreach (collect($guards ?? [])->filter(fn ($g) => data_get($g, 'id') !== null) as $g)
                                    @php
                                        $gid = data_get($g, 'id');
                                    @endphp
                                    <option value="{{ $gid }}" data-encrypted="{{ encrypt($gid) }}" {{ old('guard_id', $record->guard_id) == $gid ? 'selected' : '' }}>{{ data_get($g, 'name') }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="form-group col-md-4">
                            {{ Form::label('debtor_name', __('ชื่อผู้รับสภาพหนี้'), ['class' => 'form-label']) }}
                            {{ Form::text('debtor_name', old('debtor_name', $record->debtor_name), ['class' => 'form-control', 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('employee_code', __('รหัสพนักงาน'), ['class' => 'form-label']) }}
                            {{ Form::text('employee_code', old('employee_code', $record->employee_code), ['class' => 'form-control', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('start_date', __('วันเริ่มงาน'), ['class' => 'form-label']) }}
                            {{ Form::text('start_date', old('start_date', $record->start_date?->format('Y-m-d')), ['class' => 'form-control', 'id' => 'start_date', 'readonly' => 'readonly']) }}
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="form-group col-md-6">
                            {{ Form::label('department', __('ประจำหน่วยงาน'), ['class' => 'form-label']) }}
                            {{ Form::text('department', old('department', $record->department), ['class' => 'form-control', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('company_name', __('บริษัท'), ['class' => 'form-label']) }}
                            {{ Form::text('company_name', old('company_name', $record->company_name), ['class' => 'form-control', 'readonly' => 'readonly']) }}
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('รายละเอียดหนี้') }}</h6>
                    <div class="row mb-3">
                        <div class="form-group col-md-12">
                            {{ Form::label('description', __('ยินยอมรับสภาพหนี้ความเสียหายที่เกิดขึ้น เรื่อง'), ['class' => 'form-label']) }}
                            {{ Form::textarea('description', old('description', $record->description), ['class' => 'form-control', 'rows' => 2]) }}
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="form-group col-md-4">
                            {{ Form::label('incident_date', __('เหตุเกิดเมื่อวันที่'), ['class' => 'form-label']) }}
                            {{ Form::text('incident_date', old('incident_date', $record->incident_date?->format('Y-m-d')), ['class' => 'form-control', 'id' => 'incident_date', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-4">
                            {{ Form::label('amount', __('ค่าเสียหายที่ต้องรับผิดชอบเป็นเงิน'), ['class' => 'form-label']) }}
                            {{ Form::number('amount', old('amount', $record->amount), ['data-money-input' => '', 'class' => 'form-control', 'id' => 'amount', 'required' => 'required', 'min' => 0, 'step' => '0.01']) }}
                            <small class="text-muted" id="amount_text">{{ __('Amount in Words') }}: <span id="amount_words">{{ bahtText($record->amount ?? 0) }}</span></small>
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('ตารางผ่อนชำระ') }}</h6>
                    <p class="small text-muted mb-2">{{ __('หลังจากการสอบสวนแล้ว ข้าพเจ้ายินยอมให้หักเงินค่าแรงเป็นงวดๆ ดังนี้') }}</p>
                    <div class="table-responsive mb-4" id="installments-table-wrapper">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th class="text-center align-middle" style="width: 40px;">{{ __('ลำดับ') }}</th>
                                    <th class="text-center align-middle" style="width: 150px;">{{ __('ค่าแรงงวดวันที่') }}</th>
                                    <th class="text-center align-middle">{{ __('จำนวนเงิน') }} (บาท)</th>
                                    <th style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody class="installments-tbody">
                                @php
                                    $installments = old('installments', $record->installments->map(fn($i) => [
                                        'installment_date' => $i->installment_date?->format('Y-m-d'),
                                        'amount' => $i->amount,
                                    ])->toArray());
                                    if (empty($installments)) {
                                        $installments = [['installment_date' => '', 'amount' => '']];
                                    }
                                @endphp
                                @foreach ($installments as $idx => $row)
                                <tr class="installment-row">
                                    <td class="text-center align-middle installment-no">{{ $idx + 1 }}</td>
                                    <td><input type="text" name="installments[{{ $idx }}][installment_date]" value="{{ $row['installment_date'] ?? '' }}" class="form-control form-control-sm installment-date" readonly></td>
                                    <td><input data-money-input type="number" name="installments[{{ $idx }}][amount]" value="{{ $row['amount'] ?? '' }}" class="form-control form-control-sm" min="0" step="0.01" placeholder="0.00"></td>
                                    <td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm installment-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-secondary btn-sm installment-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
                    </div>

                    <h6 class="mb-2 mt-4 text-primary"><i class="ti ti-writing-sign me-1"></i> {{ __('ลายเซ็นในเอกสาร') }}</h6>
                    <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องด้านล่าง ระบบจะตั้งสถานะเป็นเสร็จสิ้นเมื่อมีลายเซ็นอย่างน้อยหนึ่งช่อง (แสดงในหน้าพิมพ์)') }}</p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">{{ __('ผู้ให้ความยินยอม') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'debtor', 'existingPath' => $record->debtor_signature])
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('พยาน/ผู้เขียน') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'witness_writer', 'existingPath' => $record->witness_writer_signature])
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">{{ __('พยาน') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'witness', 'existingPath' => $record->witness_signature])
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('accept-the-debt.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection

@push('css-page')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
<script>
$(function() {
    flatpickr('#document_date', { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
    flatpickr('#start_date', { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
    flatpickr('#incident_date', { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });

    function bahtText(n) {
        if (!n || isNaN(n)) return '';
        n = Math.floor(parseFloat(n));
        var th = ['','หนึ่ง','สอง','สาม','สี่','ห้า','หก','เจ็ด','แปด','เก้า'];
        var u = ['','สิบ','ร้อย','พัน','หมื่น','แสน'];
        function conv(s) {
            var r = '';
            for (var i = 0; i < s.length; i++) {
                var d = parseInt(s[i]);
                if (d === 0) continue;
                var un = u[s.length - i - 1];
                if (d === 1 && un === 'สิบ') r += 'สิบ';
                else if (d === 2 && un === 'สิบ') r += 'ยี่สิบ';
                else if (d === 1 && un === '' && s.length > 1 && parseInt(s.substr(0,s.length-1)) > 0) r += 'เอ็ด';
                else r += th[d] + un;
            }
            return r;
        }
        var res = '';
        if (n >= 1000000) {
            res += conv(String(Math.floor(n/1000000))) + 'ล้าน';
            n = n % 1000000;
        }
        if (n > 0) res += conv(String(n).padStart(6,'0'));
        return (res || 'ศูนย์') + 'บาทถ้วน';
    }
    function updateAmountWords() {
        var n = parseFloat($('#amount').val()) || 0;
        $('#amount_words').text(n > 0 ? bahtText(n) : '-');
    }
    $('#amount').on('input', updateAmountWords);
    updateAmountWords();

    function updateInstallmentNumbers() {
        $('.installment-row').each(function(i) {
            $(this).find('.installment-no').text(i + 1);
            $(this).find('input').each(function() {
                var name = $(this).attr('name');
                if (name && name.match(/installments\[\d+\]/)) {
                    $(this).attr('name', name.replace(/installments\[\d+\]/, 'installments[' + i + ']'));
                }
            });
        });
    }

    function addInstallmentRow() {
        var idx = $('.installment-row').length;
        var $row = $('<tr class="installment-row"><td class="text-center align-middle installment-no">' + (idx + 1) + '</td><td><input type="text" name="installments[' + idx + '][installment_date]" class="form-control form-control-sm installment-date" readonly></td><td><input data-money-input type="number" name="installments[' + idx + '][amount]" class="form-control form-control-sm" min="0" step="0.01" placeholder="0.00"></td><td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm installment-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button></td></tr>');
        $('.installments-tbody').append($row);
        $row.find('.installment-date').flatpickr({ dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
        updateInstallmentNumbers();
    }

    $('.installment-add').on('click', addInstallmentRow);
    $('#installments-table-wrapper').on('click', '.installment-remove', function() {
        if ($('.installment-row').length > 1) {
            $(this).closest('.installment-row').remove();
            updateInstallmentNumbers();
        }
    });

    $('.installments-tbody .installment-date').each(function() {
        if (!$(this).data('flatpickr')) {
            flatpickr(this, { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
        }
    });

    $('#guard_id').on('change', function() {
        var opt = $(this).find('option:selected');
        var encId = opt.data('encrypted');
        if (!encId) {
            $('#debtor_name').val('');
            $('#employee_code').val('');
            $('#start_date').val('');
            $('#department').val('');
            $('#company_name').val('');
            return;
        }
        $.get('{{ route("accept-the-debt.guard-details", ["guardId" => "PLACEHOLDER"]) }}'.replace('PLACEHOLDER', encodeURIComponent(encId)))
            .done(function(data) {
                $('#debtor_name').val(data.debtor_name || '');
                $('#employee_code').val(data.employee_code || '');
                $('#start_date').val(data.start_date || '');
                $('#department').val(data.department || '');
                $('#company_name').val(data.company_name || '');
            })
            .fail(function() {
                alert('{{ __("ไม่สามารถโหลดข้อมูลเจ้าหน้าที่ได้") }}');
            });
    });
});
</script>
@endpush
