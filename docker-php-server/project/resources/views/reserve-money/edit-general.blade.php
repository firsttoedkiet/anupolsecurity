@extends('layouts.app')
@section('page-title')
    {{ __('สำรองเบิกเงินทั่วไป') }} - {{ __('Edit') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('reserve-money.index') }}">{{ __('เบิกเงินสำรองจ่าย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สำรองเบิกเงินทั่วไป') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($record, ['route' => ['reserve-money.update', encrypt($record->id)], 'method' => 'PUT', 'files' => true]) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('สำรองเบิกเงินทั่วไป') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        @include('reserve-money.partials.requester-user-field', [
                            'reserveRequesters' => $reserveRequesters ?? [],
                            'selectedRequesterUserId' => $record->requester_user_id,
                        ])
                        <div class="col-md-6">
                            {{ Form::label('reserve_date', __('วันที่'), ['class' => 'form-label']) }}
                            {{ Form::date('reserve_date', $record->reserve_date?->format('Y-m-d'), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            {{ Form::label('transfer_account', __('โอนเงินเข้าบัญชี'), ['class' => 'form-label']) }}
                            {!! Form::select('transfer_account', $banks ?? [], $record->transfer_account, ['class' => 'form-control form-select']) !!}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('account_number', __('เลขที่บัญชี'), ['class' => 'form-label']) }}
                            {{ Form::text('account_number', $record->account_number ? formatBankAccountNumber($record->account_number) : '', ['class' => 'form-control bank-account-input', 'placeholder' => 'เช่น 123-4567890', 'maxlength' => 12, 'inputmode' => 'numeric', 'pattern' => '[0-9\-]*']) }}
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
                                @forelse ($record->items as $idx => $item)
                                <tr class="item-row">
                                    <td class="item-no">{{ $idx + 1 }}</td>
                                    <td><input type="date" name="item_date[]" value="{{ $item->item_date?->format('Y-m-d') }}" class="form-control form-control-sm"></td>
                                    <td><input type="text" name="item_name[]" value="{{ $item->item_name }}" class="form-control form-control-sm"></td>
                                    <td><input data-money-input type="number" name="item_amount[]" value="{{ $item->amount }}" class="form-control form-control-sm" min="0" step="0.01"></td>
                                    <td><input type="text" name="item_notes[]" value="{{ $item->notes }}" class="form-control form-control-sm"></td>
                                    <td><button type="button" class="btn btn-outline-danger btn-sm item-remove"><i class="ti ti-trash"></i></button></td>
                                </tr>
                                @empty
                                <tr class="item-row">
                                    <td class="item-no">1</td>
                                    <td><input type="date" name="item_date[]" class="form-control form-control-sm"></td>
                                    <td><input type="text" name="item_name[]" class="form-control form-control-sm"></td>
                                    <td><input data-money-input type="number" name="item_amount[]" value="0" class="form-control form-control-sm" min="0" step="0.01"></td>
                                    <td><input type="text" name="item_notes[]" class="form-control form-control-sm"></td>
                                    <td><button type="button" class="btn btn-outline-danger btn-sm item-remove"><i class="ti ti-trash"></i></button></td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-secondary btn-sm item-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
                    </div>

                    <div class="mb-4">
                        {{ Form::label('attachments', __('แนบหลักฐาน/ใบเสร็จ'), ['class' => 'form-label']) }}
                        @if (!empty($record->attachments))
                        <div class="mb-2">
                            @foreach ($record->attachments as $idx => $att)
                            <div class="d-inline-flex align-items-center me-2 mb-1 p-2 border rounded">
                                <a href="{{ Storage::url('upload/reserve-money/' . $att) }}" target="_blank" class="me-2 small">{{ __('ดูไฟล์') }} {{ $idx + 1 }}</a>
                                <label class="mb-0 small">
                                    <input type="checkbox" name="remove_attachment[]" value="{{ $idx }}"> {{ __('ลบ') }}
                                </label>
                            </div>
                            @endforeach
                        </div>
                        @endif
                        <input type="file" name="attachments[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple>
                        <small class="text-muted">{{ __('รองรับ PDF, JPG, PNG สูงสุด 5MB ต่อไฟล์ แนบได้หลายไฟล์') }}</small>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('reserve-money.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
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
