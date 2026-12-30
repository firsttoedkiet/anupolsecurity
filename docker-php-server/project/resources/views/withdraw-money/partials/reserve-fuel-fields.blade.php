@php use Collective\Html\FormFacade as Form; @endphp
<div class="alert alert-light border mb-3">
    <small class="text-muted d-block">{{ __('สำรองเบิกเงินค่าน้ำมัน — กรอกรายการและรูปไมล์ — เมื่ออนุมัติระบบบันทึกค่าใช้จ่ายตามวันที่รายการ') }}</small>
</div>
<div class="row mb-4">
    @include('reserve-money.partials.requester-user-field', [
        'reserveRequesters' => $reserveRequesters ?? [],
        'requesterSelectId' => 'reserve_requester_user_fuel',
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
<div class="table-responsive mb-4" style="overflow-x: auto;">
    <table class="table table-bordered table-sm" id="rm-fuel-items-table">
        <thead>
            <tr>
                <th style="width: 40px;">{{ __('ลำดับ') }}</th>
                <th style="width: 110px;">{{ __('วันที่สำรองจ่าย') }}</th>
                <th style="width: 120px;">{{ __('รายการ') }}</th>
                <th style="width: 100px;">{{ __('จำนวนเงิน') }}</th>
                <th style="width: 120px;">{{ __('รายการปฏิบัติงาน') }}</th>
                <th style="width: 100px;">{{ __('ตำบลต้นทาง') }}</th>
                <th style="width: 100px;">{{ __('ตำบลปลายทาง') }}</th>
                <th style="width: 80px;">{{ __('กม.') }}</th>
                <th style="width: 180px;">{{ __('รูปถ่ายไมล์ต้นทางและปลายทาง') }}</th>
                <th style="width: 50px;"></th>
            </tr>
        </thead>
        <tbody class="rm-fuel-items-tbody">
            <tr class="item-row">
                <td class="item-no">1</td>
                <td><input type="date" name="item_date[]" class="form-control form-control-sm" value="{{ old('item_date.0') }}"></td>
                <td><input type="text" name="item_name[]" class="form-control form-control-sm" value="{{ old('item_name.0') }}"></td>
                <td><input data-money-input type="number" name="item_amount[]" value="{{ old('item_amount.0', 0) }}" class="form-control form-control-sm" min="0" step="0.01"></td>
                <td><input type="text" name="item_work_task[]" class="form-control form-control-sm" value="{{ old('item_work_task.0') }}"></td>
                <td><input type="text" name="item_origin_district[]" class="form-control form-control-sm" value="{{ old('item_origin_district.0') }}"></td>
                <td><input type="text" name="item_destination_district[]" class="form-control form-control-sm" value="{{ old('item_destination_district.0') }}"></td>
                <td><input type="number" name="item_distance_km[]" class="form-control form-control-sm" min="0" step="0.01" placeholder="0" value="{{ old('item_distance_km.0') }}"></td>
                <td><input type="file" name="item_odometer_photo[0]" class="form-control form-control-sm" accept="image/*"></td>
                <td><button type="button" class="btn btn-outline-danger btn-sm rm-fuel-item-remove"><i class="ti ti-trash"></i></button></td>
            </tr>
        </tbody>
    </table>
    <button type="button" class="btn btn-secondary btn-sm rm-fuel-item-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
</div>
<div class="mb-4">
    {{ Form::label('attachments', __('แนบหลักฐาน/ใบเสร็จ'), ['class' => 'form-label']) }}
    <input type="file" name="attachments[]" class="form-control" accept=".pdf,.jpg,.jpeg,.png" multiple>
    <small class="text-muted">{{ __('รองรับ PDF, JPG, PNG สูงสุด 5MB ต่อไฟล์ แนบได้หลายไฟล์') }}</small>
</div>
