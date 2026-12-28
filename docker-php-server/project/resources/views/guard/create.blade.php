@extends('layouts.app')
@section('page-title')
    {{ __('Guard Create') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('guard.index') }}">{{ __('Guard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <a href="{{ route('guard.index') }}" class="btn btn-outline-secondary mb-3">
                <i class="ti ti-arrow-left me-1"></i> {{ __('Back') }}
            </a>
            {{ Form::open(['url' => 'guard', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}

            <div class="row g-3">
                {{-- ข้อมูลพื้นฐาน --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex align-items-center">
                            <i class="ph-duotone ph-user-circle f-24 me-2 text-primary"></i>
                            <h5 class="mb-0">{{ __('Basic Information') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('Name Prefix') }}</label>
                                    {!! Form::select('name_prefix', $namePrefixes ?? [], old('name_prefix'), ['class' => 'form-control form-select']) !!}
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('First Name') }} <span class="text-danger">*</span></label>
                                    {{ Form::text('first_name', old('first_name'), ['class' => 'form-control', 'placeholder' => __('First name'), 'required' => 'required']) }}
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('Middle Name') }}</label>
                                    {{ Form::text('middle_name', old('middle_name'), ['class' => 'form-control', 'placeholder' => __('Middle name')]) }}
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('Last Name') }} <span class="text-danger">*</span></label>
                                    {{ Form::text('last_name', old('last_name'), ['class' => 'form-control', 'placeholder' => __('Last name'), 'required' => 'required']) }}
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Email') }} <span class="text-danger">*</span></label>
                                    {{ Form::text('email', old('email'), ['class' => 'form-control', 'placeholder' => __('Enter email or phone number'), 'required' => 'required']) }}
                                    <small class="text-muted">{{ __('You may use an email address or a phone number (e.g. 0812345678 or +66812345678).') }}</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Phone Number') }} <span class="text-danger">*</span></label>
                                    {{ Form::text('phone_number', old('phone_number'), ['class' => 'form-control', 'placeholder' => __('Enter phone number'), 'required' => 'required']) }}
                                    <small class="text-muted">{{ __('Please enter the number with country code. e.g., +91XXXXXXXXXX') }}</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Profile') }}</label>
                                    {{ Form::file('profile', ['class' => 'form-control']) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Gender') }} <span class="text-danger">*</span></label>
                                    {!! Form::select('gender', $gender, old('gender'), ['class' => 'form-control form-select', 'required' => 'required']) !!}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Date of Birth') }}</label>
                                    {{ Form::date('dob', old('dob'), ['class' => 'form-control']) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Guard Type') }} <span class="text-danger">*</span></label>
                                    {!! Form::select('guard_type', $guardType, old('guard_type'), ['class' => 'form-control form-select', 'required' => 'required']) !!}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Height') }}</label>
                                    {{ Form::number('height', old('height'), ['class' => 'form-control', 'placeholder' => __('Enter height')]) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Weight') }}</label>
                                    {{ Form::number('weight', old('weight'), ['class' => 'form-control', 'placeholder' => __('Enter weight')]) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Language') }}</label>
                                    {!! Form::select('language', ['thai' => __('Thai'), 'english' => __('English')], old('language', 'thai'), ['class' => 'form-control form-select']) !!}
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        {{ Form::checkbox('is_active', 1, old('is_active', true), ['class' => 'form-check-input', 'id' => 'is_active']) }}
                                        {{ Form::label('is_active', __('Active'), ['class' => 'form-check-label']) }}
                                    </div>
                                    <small class="text-muted">{{ __('Inactive guards cannot log in to the system') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ข้อมูลเพิ่มเติม --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex align-items-center">
                            <i class="ph-duotone ph-identification-card f-24 me-2 text-primary"></i>
                            <h5 class="mb-0">{{ __('Additional Detail') }}</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('Join Date') }}</label>
                                    {{ Form::date('join_date', old('join_date'), ['class' => 'form-control']) }}
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('Pay Per Day') }}</label>
                                    {{ Form::number('pay_per_hour', old('pay_per_hour'), ['class' => 'form-control', 'placeholder' => __('Enter Pay Per Day'), 'step' => '0.01', 'min' => '0']) }}
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('OT Pay Per Day') }}</label>
                                    {{ Form::number('ot_pay_per_day', old('ot_pay_per_day'), ['class' => 'form-control', 'placeholder' => __('Enter OT Pay Per Day'), 'step' => '0.01', 'min' => '0']) }}
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('Guard Document') }}</label>
                                    {{ Form::file('document', ['class' => 'form-control']) }}
                                    <small class="text-muted">{{ __('Optional') }}</small>
                                </div>
                                <div class="col-12">
                                    <h6 class="text-muted mb-2">{{ __('Address') }}</h6>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">{{ __('House No.') }}</label>
                                    {{ Form::text('address_no', old('address_no'), ['class' => 'form-control', 'placeholder' => __('เลขที่')]) }}
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">{{ __('Moo') }}</label>
                                    {{ Form::text('address_moo', old('address_moo'), ['class' => 'form-control', 'placeholder' => __('หมู่ที่')]) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Soi') }}</label>
                                    {{ Form::text('address_soi', old('address_soi'), ['class' => 'form-control', 'placeholder' => __('ซอย')]) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Road') }}</label>
                                    {{ Form::text('address_road', old('address_road'), ['class' => 'form-control', 'placeholder' => __('ถนน')]) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Subdistrict') }}</label>
                                    {{ Form::text('subdistrict', old('subdistrict'), ['class' => 'form-control', 'placeholder' => __('ตำบล')]) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('District') }}</label>
                                    {{ Form::text('district', old('district'), ['class' => 'form-control', 'placeholder' => __('อำเภอ')]) }}
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Province') }} <span class="text-danger">*</span></label>
                                    {{ Form::text('province', old('province'), ['class' => 'form-control', 'placeholder' => __('จังหวัด'), 'required' => 'required', 'list' => 'thai-province-options']) }}
                                    @include('partials.thai-province-datalist')
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('Zip Code') }} <span class="text-danger">*</span></label>
                                    {{ Form::text('zip_code', old('zip_code'), ['class' => 'form-control', 'placeholder' => __('รหัสไปรษณีย์'), 'required' => 'required']) }}
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Country') }}</label>
                                    {{ Form::text('country', old('country', 'ไทย'), ['class' => 'form-control', 'placeholder' => __('ประเทศ')]) }}
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('Note') }}</label>
                                    {{ Form::textarea('notes', old('notes'), ['class' => 'form-control', 'placeholder' => __('Enter notes'), 'rows' => 2]) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ข้อมูลบัญชีธนาคาร --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex align-items-center">
                            <i class="ph-duotone ph-bank f-24 me-2 text-primary"></i>
                            <h5 class="mb-0">{{ __('Bank Account') }} <span class="text-muted fw-normal small">({{ __('Optional') }})</span></h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Bank Name') }}</label>
                                    {!! Form::select('bank_name', $banks ?? [], old('bank_name'), ['class' => 'form-control form-select']) !!}
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Bank Account Number') }}</label>
                                    {{ Form::text('bank_account_number', old('bank_account_number'), ['class' => 'form-control bank-account-input', 'placeholder' => 'เช่น 123-4567890', 'maxlength' => 12, 'inputmode' => 'numeric', 'pattern' => '[0-9\-]*']) }}
                                    <small class="text-muted">{{ __('10 digits') }} · {{ __('Optional') }}</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Bank Holder Name') }}</label>
                                    {{ Form::text('bank_account_holder', old('bank_account_holder'), ['class' => 'form-control', 'placeholder' => __('Enter bank holder name')]) }}
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Tax ID') }}</label>
                                    {{ Form::text('tax_id', old('tax_id'), ['class' => 'form-control tax-id-input', 'placeholder' => 'เช่น 1-2345-67890-12-3', 'maxlength' => 17, 'inputmode' => 'numeric', 'pattern' => '[0-9\-]*']) }}
                                    <small class="text-muted">{{ __('13 digits') }}</small>
                                </div>
                                <div class="col-12">
                                    <h6 class="text-muted mb-2">{{ __('Deductions') }}</h6>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch">
                                        {{ Form::checkbox('deduct_social_security', 1, old('deduct_social_security', false), ['class' => 'form-check-input', 'id' => 'deduct_social_security']) }}
                                        {{ Form::label('deduct_social_security', __('Deduct Social Security'), ['class' => 'form-check-label']) }}
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch">
                                        {{ Form::checkbox('deduct_withholding_tax', 1, old('deduct_withholding_tax', false), ['class' => 'form-check-input', 'id' => 'deduct_withholding_tax']) }}
                                        {{ Form::label('deduct_withholding_tax', __('Deduct Withholding Tax'), ['class' => 'form-check-label']) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- สัญญา --}}
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex align-items-center">
                            <i class="ph-duotone ph-file-text f-24 me-2 text-primary"></i>
                            <h5 class="mb-0">{{ __('Contract') }}</h5>
                        </div>
                        <div class="card-body">
                            {{ Form::textarea('contract', $contract, ['class' => 'form-control', 'placeholder' => __('Enter contract'), 'id' => 'contract_sec']) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body d-flex justify-content-end gap-2">
                    <a href="{{ route('guard.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary']) }}
                </div>
            </div>
            {{ Form::close() }}
        </div>
    </div>
@endsection

@push('script-page')
<script>
    ckediter('#contract_sec');
    $(document).on('input', '.bank-account-input', function() {
        var v = $(this).val().replace(/\D/g, '');
        if (v.length > 3) v = v.substr(0, 3) + '-' + v.substr(3);
        if (v.length > 11) v = v.substr(0, 11);
        $(this).val(v);
    });
    $(document).on('input', '.tax-id-input', function() {
        var v = $(this).val().replace(/\D/g, '');
        if (v.length > 13) v = v.substr(0, 13);
        if (v.length > 12) v = v.substr(0, 1) + '-' + v.substr(1, 4) + '-' + v.substr(5, 5) + '-' + v.substr(10, 2) + '-' + v.substr(12, 1);
        else if (v.length > 10) v = v.substr(0, 1) + '-' + v.substr(1, 4) + '-' + v.substr(5, 5) + '-' + v.substr(10);
        else if (v.length > 5) v = v.substr(0, 1) + '-' + v.substr(1, 4) + '-' + v.substr(5);
        else if (v.length > 1) v = v.substr(0, 1) + '-' + v.substr(1);
        $(this).val(v);
    });
</script>
@endpush
