@extends('layouts.app')
@section('page-title')
    {{ __('สำรองเบิกเงินทั่วไป') }} - {{ __('Create') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('reserve-money.index') }}">{{ __('เบิกเงินสำรองจ่าย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สำรองเบิกเงินทั่วไป') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'reserve-money.store', 'method' => 'POST', 'files' => true]) }}
    <input type="hidden" name="type" value="general">
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('สำรองเบิกเงินทั่วไป') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        @include('reserve-money.partials.requester-user-field', ['reserveRequesters' => $reserveRequesters ?? []])
                        <div class="col-md-6">
                            {{ Form::label('reserve_date', __('วันที่'), ['class' => 'form-label']) }}
                            {{ Form::date('reserve_date', old('reserve_date', date('Y-m-d')), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            {{ Form::label('transfer_account', __('โอนเงินเข้าบัญชี'), ['class' => 'form-label']) }}
                            {!! Form::select('transfer_account', $banks ?? [], old('transfer_account'), ['class' => 'form-control form-select']) !!}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('account_number', __('เลขที่บัญชี'), ['class' => 'form-label']) }}
                            {{ Form::text('account_number', old('account_number'), ['class' => 'form-control bank-account-input', 'placeholder' => 'เช่น 123-4567890', 'maxlength' => 12, 'inputmode' => 'numeric', 'pattern' => '[0-9\-]*']) }}
                            <small class="text-muted">{{ __('10 digits') }}</small>
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('ตารางรายการ') }}</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm" id="items-table">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">{{ __('ลำดับ') }}</th>
                                    <th style="width: 130px;">{{ __('วันที่สำรองจ่าย') }}</th>
                                    <th>{{ __('รายการ') }}</th>
                                    <th style="width: 120px;">{{ __('จำนวนเงิน') }}</th>
                                    <th>{{ __('หมายเหตุ') }}</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody class="items-tbody">
                                @php $rows = old('item_name', ['']); @endphp
                                @foreach ($rows as $idx => $v)
                                <tr class="item-row">
                                    <td class="item-no">{{ $idx + 1 }}</td>
                                    <td><input type="date" name="item_date[]" value="{{ old('item_date.'.$idx) }}" class="form-control form-control-sm"></td>
                                    <td><input type="text" name="item_name[]" value="{{ old('item_name.'.$idx, $v) }}" class="form-control form-control-sm"></td>
                                    <td><input data-money-input type="number" name="item_amount[]" value="{{ old('item_amount.'.$idx, 0) }}" class="form-control form-control-sm" min="0" step="0.01"></td>
                                    <td><input type="text" name="item_notes[]" value="{{ old('item_notes.'.$idx) }}" class="form-control form-control-sm"></td>
                                    <td><button type="button" class="btn btn-outline-danger btn-sm item-remove"><i class="ti ti-trash"></i></button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-secondary btn-sm item-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
                    </div>

                    <div class="mb-4">
                        {{ Form::label('attachments', __('แนบหลักฐาน/ใบเสร็จ'), ['class' => 'form-label']) }}
                        <input type="file" name="attachments[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple>
                        <small class="text-muted">{{ __('รองรับ PDF, JPG, PNG สูงสุด 5MB ต่อไฟล์ แนบได้หลายไฟล์') }}</small>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('reserve-money.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection

@push('script-page')
<script>
$(function() {
    $(document).on('input', '.bank-account-input', function() {
        var v = $(this).val().replace(/\D/g, '');
        if (v.length > 3) v = v.substr(0, 3) + '-' + v.substr(3);
        if (v.length > 11) v = v.substr(0, 11);
        $(this).val(v);
    });
    var tbody = $('.items-tbody');
    function renumber() {
        tbody.find('.item-row').each(function(i) {
            $(this).find('.item-no').text(i + 1);
        });
    }
    $(document).on('click', '.item-add', function() {
        var row = tbody.find('.item-row').first().clone();
        row.find('input').val('');
        row.appendTo(tbody);
        renumber();
    });
    $(document).on('click', '.item-remove', function() {
        if (tbody.find('.item-row').length > 1) {
            $(this).closest('.item-row').remove();
            renumber();
        }
    });
});
</script>
@endpush
