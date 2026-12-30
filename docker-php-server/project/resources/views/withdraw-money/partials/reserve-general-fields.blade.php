@php use Collective\Html\FormFacade as Form; @endphp
<div class="alert alert-light border mb-3">
    <small class="text-muted d-block">{{ __('สำรองเบิกเงินทั่วไป — กรอกรายการหลายแถว แนบหลักฐานได้ — เมื่ออนุมัติระบบบันทึกค่าใช้จ่ายตามวันที่รายการ') }}</small>
</div>
<div class="row mb-4">
    @include('reserve-money.partials.requester-user-field', [
        'reserveRequesters' => $reserveRequesters ?? [],
        'requesterSelectId' => 'reserve_requester_user_general',
    ])
    <div class="col-md-6">
        {{ Form::label('reserve_date', __('วันที่'), ['class' => 'form-label']) }}
        {{ Form::date('reserve_date', old('reserve_date', date('Y-m-d')), ['class' => 'form-control wm-reserve-field']) }}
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
    <table class="table table-bordered table-sm" id="rm-general-items-table">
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
        <tbody class="rm-general-items-tbody">
            @php $rows = old('item_name', ['']); @endphp
            @foreach ($rows as $idx => $v)
            <tr class="item-row">
                <td class="item-no">{{ $idx + 1 }}</td>
                <td><input type="date" name="item_date[]" value="{{ old('item_date.'.$idx) }}" class="form-control form-control-sm"></td>
                <td><input type="text" name="item_name[]" value="{{ old('item_name.'.$idx, $v) }}" class="form-control form-control-sm"></td>
                <td><input data-money-input type="number" name="item_amount[]" value="{{ old('item_amount.'.$idx, 0) }}" class="form-control form-control-sm" min="0" step="0.01"></td>
                <td><input type="text" name="item_notes[]" value="{{ old('item_notes.'.$idx) }}" class="form-control form-control-sm"></td>
                <td><button type="button" class="btn btn-outline-danger btn-sm rm-general-item-remove"><i class="ti ti-trash"></i></button></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <button type="button" class="btn btn-secondary btn-sm rm-general-item-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
</div>
<div class="mb-4">
    {{ Form::label('attachments', __('แนบหลักฐาน/ใบเสร็จ'), ['class' => 'form-label']) }}
    <input type="file" name="attachments[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple>
    <small class="text-muted">{{ __('รองรับ PDF, JPG, PNG สูงสุด 5MB ต่อไฟล์ แนบได้หลายไฟล์') }}</small>
</div>
