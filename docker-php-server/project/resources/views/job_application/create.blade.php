@extends('layouts.app')

@section('page-title')
    {{ __('Create Job Application') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('job-application.index') }}">{{ __('Job Application') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Create') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'job-application.store', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}

    <!-- Section 1: ข้อมูลตำแหน่งงาน -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>1. {{ __('Job Position Information') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('application_number', __('Application Number'), ['class' => 'form-label']) }}
                                {{ Form::text('application_number', $applicationNumber, ['class' => 'form-control', 'readonly' => 'readonly']) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('application_date', __('Application Date'), ['class' => 'form-label']) }}<span
                                    class="text-danger">*</span>
                                {{ Form::date('application_date', date('Y-m-d'), ['class' => 'form-control', 'required' => 'required']) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('position', __('Position'), ['class' => 'form-label']) }}<span
                                    class="text-danger">*</span>
                                {!! Form::select('position', $guardTypes, null, [
                                    'class' => 'form-control basic-select hidesearch',
                                    'required' => 'required',
                                    'placeholder' => __('Select Position'),
                                ]) !!}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('expected_salary', __('Expected Salary (THB/Month)'), ['class' => 'form-label']) }}
                                {{ Form::number('expected_salary', null, ['class' => 'form-control', 'step' => '0.01', 'placeholder' => __('Enter expected salary')]) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('available_start_date', __('Available Start Date'), ['class' => 'form-label']) }}
                                {{ Form::date('available_start_date', null, ['class' => 'form-control']) }}
                            </div>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">{{ __('Preferred Work Location') }}</label>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('preferred_location_district', __('District'), ['class' => 'form-label']) }}
                                {{ Form::select('preferred_location_district', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select District'), 'data-selected' => old('preferred_location_district')]) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('preferred_location_province', __('Province'), ['class' => 'form-label']) }}
                                {{ Form::select('preferred_location_province', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select Province'), 'data-selected' => old('preferred_location_province')]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 2: ข้อมูลส่วนตัวผู้สมัคร -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>2. {{ __('Personal Information') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('first_name', __('First Name'), ['class' => 'form-label']) }}<span
                                    class="text-danger">*</span>
                                {{ Form::text('first_name', null, ['class' => 'form-control', 'required' => 'required', 'placeholder' => __('Enter first name')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('last_name', __('Last Name'), ['class' => 'form-label']) }}<span
                                    class="text-danger">*</span>
                                {{ Form::text('last_name', null, ['class' => 'form-control', 'required' => 'required', 'placeholder' => __('Enter last name')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('nickname', __('Nickname'), ['class' => 'form-label']) }}
                                {{ Form::text('nickname', null, ['class' => 'form-control', 'placeholder' => __('Enter nickname')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('age', __('Age'), ['class' => 'form-label']) }}
                                {{ Form::number('age', null, ['class' => 'form-control', 'min' => 1, 'max' => 120, 'placeholder' => __('Enter age')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('date_of_birth', __('Date of Birth'), ['class' => 'form-label']) }}
                                {{ Form::date('date_of_birth', null, ['class' => 'form-control']) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('gender', __('Gender'), ['class' => 'form-label']) }}
                                {{ Form::select('gender', $gender, null, ['class' => 'form-control', 'placeholder' => __('Select Gender')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('nationality', __('Nationality'), ['class' => 'form-label']) }}
                                {{ Form::text('nationality', null, ['class' => 'form-control', 'placeholder' => __('Enter nationality')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('religion', __('Religion'), ['class' => 'form-label']) }}
                                {{ Form::text('religion', null, ['class' => 'form-control', 'placeholder' => __('Enter religion')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('id_card_number', __('ID Card Number'), ['class' => 'form-label']) }}
                                {{ Form::text('id_card_number', null, ['class' => 'form-control', 'placeholder' => __('Enter ID card number')]) }}
                                @include('job_application.rehire')
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('id_card_issued_place', __('ID Card Issued Place'), ['class' => 'form-label']) }}
                                {{ Form::select('id_card_issued_place', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select District'), 'data-selected' => old('id_card_issued_place')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('id_card_issued_date', __('ID Card Issued Date'), ['class' => 'form-label']) }}
                                {{ Form::date('id_card_issued_date', null, ['class' => 'form-control']) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('id_card_expiry_date', __('ID Card Expiry Date'), ['class' => 'form-label']) }}
                                {{ Form::date('id_card_expiry_date', null, ['class' => 'form-control']) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('photo', __('Photo (1½ inch)'), ['class' => 'form-label']) }}
                                <a href="#" id="photo_preview_link"
                                    onclick="event.preventDefault(); openPhotoPreview();" style="display: none;">
                                    <i class="ti ti-eye ms-2 f-15"></i>
                                </a>
                                {{ Form::file('photo', ['class' => 'form-control', 'accept' => 'image/*', 'id' => 'photo_input']) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('email', __('Email'), ['class' => 'form-label']) }}<span
                                    class="text-danger">*</span>
                                {{ Form::email('email', null, ['class' => 'form-control', 'required' => 'required', 'placeholder' => __('Enter email')]) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}<span
                                    class="text-danger">*</span>
                                {{ Form::text('phone_number', null, ['class' => 'form-control', 'required' => 'required', 'placeholder' => __('Enter phone number')]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: ที่อยู่ตามทะเบียนบ้าน -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>3. {{ __('Registered Address') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_house_number', __('House Number'), ['class' => 'form-label']) }}
                                {{ Form::text('registered_house_number', null, ['class' => 'form-control', 'placeholder' => __('Enter house number')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_moo', __('Moo'), ['class' => 'form-label']) }}
                                {{ Form::text('registered_moo', null, ['class' => 'form-control', 'placeholder' => __('Enter moo')]) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('registered_road', __('Road/Soi'), ['class' => 'form-label']) }}
                                {{ Form::text('registered_road', null, ['class' => 'form-control', 'placeholder' => __('Enter road/soi')]) }}
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_subdistrict', __('Subdistrict'), ['class' => 'form-label']) }}
                                {{ Form::select('registered_subdistrict', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select SubDistrict'), 'data-selected' => old('registered_subdistrict')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_district', __('District'), ['class' => 'form-label']) }}
                                {{ Form::select('registered_district', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select District'), 'data-selected' => old('registered_district')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_province', __('Province'), ['class' => 'form-label']) }}
                                {{ Form::select('registered_province', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select Province'), 'data-selected' => old('registered_province')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_country', __('Country'), ['class' => 'form-label']) }}
                                {{ Form::text('registered_country', null, ['class' => 'form-control', 'placeholder' => __('Enter country')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_zip_code', __('Zip Code / Search Address'), ['class' => 'form-label']) }}
                                <div class="position-relative">
                                    {{ Form::text('registered_zip_code', null, ['class' => 'form-control', 'placeholder' => __('Enter Zip Code or Search Address...'), 'autocomplete' => 'off', 'id' => 'registered_zip_code']) }}
                                    <div id="registered_address_results"
                                        class="list-group position-absolute w-100 shadow-sm"
                                        style="z-index: 1000; max-height: 200px; overflow-y: auto; display: none;"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('registered_phone', __('Phone Number'), ['class' => 'form-label']) }}
                                {{ Form::text('registered_phone', null, ['class' => 'form-control', 'placeholder' => __('Enter phone number')]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 4: ข้อมูลครอบครัว -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>4. {{ __('Family Information') }}</h5>
                </div>
                <div class="card-body">
                    <h6 class="mb-3">{{ __('Father') }}</h6>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('father_first_name', __('First Name'), ['class' => 'form-label']) }}
                                {{ Form::text('father_first_name', null, ['class' => 'form-control', 'placeholder' => __('Enter first name')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('father_last_name', __('Last Name'), ['class' => 'form-label']) }}
                                {{ Form::text('father_last_name', null, ['class' => 'form-control', 'placeholder' => __('Enter last name')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('father_address', __('Address'), ['class' => 'form-label']) }}
                                {{ Form::text('father_address', null, ['class' => 'form-control input-open-address-modal', 'placeholder' => __('Click to specify address'), 'readonly' => 'readonly', 'id' => 'father_address', 'data-address-label' => __('Father')]) }}
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                {{ Form::label('father_phone', __('Phone'), ['class' => 'form-label']) }}
                                {{ Form::text('father_phone', null, ['class' => 'form-control', 'placeholder' => __('Enter phone')]) }}
                            </div>
                        </div>
                    </div>

                    <h6 class="mb-3 mt-3">{{ __('Mother') }}</h6>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('mother_first_name', __('First Name'), ['class' => 'form-label']) }}
                                {{ Form::text('mother_first_name', null, ['class' => 'form-control', 'placeholder' => __('Enter first name')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('mother_last_name', __('Last Name'), ['class' => 'form-label']) }}
                                {{ Form::text('mother_last_name', null, ['class' => 'form-control', 'placeholder' => __('Enter last name')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('mother_address', __('Address'), ['class' => 'form-label']) }}
                                {{ Form::text('mother_address', null, ['class' => 'form-control input-open-address-modal', 'placeholder' => __('Click to specify address'), 'readonly' => 'readonly', 'id' => 'mother_address', 'data-address-label' => __('Mother')]) }}
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                {{ Form::label('mother_phone', __('Phone'), ['class' => 'form-label']) }}
                                {{ Form::text('mother_phone', null, ['class' => 'form-control', 'placeholder' => __('Enter phone')]) }}
                            </div>
                        </div>
                    </div>

                    <h6 class="mb-3 mt-3">{{ __('Spouse (if any)') }}</h6>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                {{ Form::label('spouse_title', __('Title'), ['class' => 'form-label']) }}
                                {{ Form::select('spouse_title', $spouseTitle, null, ['class' => 'form-control', 'placeholder' => __('Select Title')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('spouse_first_name', __('First Name'), ['class' => 'form-label']) }}
                                {{ Form::text('spouse_first_name', null, ['class' => 'form-control', 'placeholder' => __('Enter first name')]) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('spouse_last_name', __('Last Name'), ['class' => 'form-label']) }}
                                {{ Form::text('spouse_last_name', null, ['class' => 'form-control', 'placeholder' => __('Enter last name')]) }}
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                {{ Form::label('spouse_address', __('Address'), ['class' => 'form-label']) }}
                                {{ Form::text('spouse_address', null, ['class' => 'form-control input-open-address-modal', 'placeholder' => __('Click to specify address'), 'readonly' => 'readonly', 'id' => 'spouse_address', 'data-address-label' => __('Spouse (if any)')]) }}
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                {{ Form::label('spouse_phone', __('Phone'), ['class' => 'form-label']) }}
                                {{ Form::text('spouse_phone', null, ['class' => 'form-control', 'placeholder' => __('Enter phone')]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 5: บุคคลติดต่อกรณีฉุกเฉิน -->
    <div class="row mt-3">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h5>5. {{ __('Emergency Contact (Non-family)') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('emergency_contact_first_name', __('First Name'), ['class' => 'form-label']) }}
                                {{ Form::text('emergency_contact_first_name', null, ['class' => 'form-control', 'placeholder' => __('Enter first name')]) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('emergency_contact_last_name', __('Last Name'), ['class' => 'form-label']) }}
                                {{ Form::text('emergency_contact_last_name', null, ['class' => 'form-control', 'placeholder' => __('Enter last name')]) }}
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                {{ Form::label('emergency_contact_address', __('Address'), ['class' => 'form-label']) }}
                                {{ Form::text('emergency_contact_address', null, ['class' => 'form-control input-open-address-modal', 'placeholder' => __('Click to specify address'), 'readonly' => 'readonly', 'id' => 'emergency_contact_address', 'data-address-label' => __('Emergency Contact (Non-family)')]) }}
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                {{ Form::label('emergency_contact_phone', __('Phone'), ['class' => 'form-label']) }}
                                {{ Form::text('emergency_contact_phone', null, ['class' => 'form-control', 'placeholder' => __('Enter phone')]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 6: สถานภาพส่วนบุคคล -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5>6. {{ __('Personal Status') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- สถานภาพสมรส -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Marital Status') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('marital_status', 'single', false, ['class' => 'form-check-input', 'id' => 'marital_single']) }}
                                    {{ Form::label('marital_single', __('Single'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('marital_status', 'married', false, ['class' => 'form-check-input', 'id' => 'marital_married']) }}
                                    {{ Form::label('marital_married', __('Married'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('marital_status', 'divorced', false, ['class' => 'form-check-input', 'id' => 'marital_divorced']) }}
                                    {{ Form::label('marital_divorced', __('Divorced'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('marital_status', 'other', false, ['class' => 'form-check-input', 'id' => 'marital_other']) }}
                                    {{ Form::label('marital_other', __('Other'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="marital_status_other_group" style="display: none;">
                                    {{ Form::text('marital_status_other', null, ['class' => 'form-control', 'placeholder' => __('Specify other marital status')]) }}
                                </div>
                            </div>
                        </div>

                        <!-- สถานภาพทางทหาร -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Military Status') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('military_status', 'completed', false, ['class' => 'form-check-input', 'id' => 'military_completed']) }}
                                    {{ Form::label('military_completed', __('Completed'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('military_status', 'not_completed', false, ['class' => 'form-check-input', 'id' => 'military_not_completed']) }}
                                    {{ Form::label('military_not_completed', __('Not Completed'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="military_reason_group" style="display: none;">
                                    {{ Form::text('military_reason', null, ['class' => 'form-control', 'placeholder' => __('Specify reason for not completed')]) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 7: ประวัติการศึกษา -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>7. {{ __('Education History') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('education_level', __('Highest Education Level'), ['class' => 'form-label']) }}
                                {{ Form::select('education_level', $educationLevel, null, ['class' => 'form-control', 'placeholder' => __('Select Education Level')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('education_institution', __('Institution'), ['class' => 'form-label']) }}
                                {{ Form::text('education_institution', null, ['class' => 'form-control', 'placeholder' => __('Enter institution name')]) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('education_graduation_year', __('Graduation Year (B.E.)'), ['class' => 'form-label']) }}
                                {{ Form::text('education_graduation_year', null, ['class' => 'form-control', 'placeholder' => __('Enter year')]) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('education_district', __('District'), ['class' => 'form-label']) }}
                                {{ Form::select('education_district', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select District'), 'data-selected' => old('education_district')]) }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('education_province', __('Province'), ['class' => 'form-label']) }}
                                {{ Form::select('education_province', [], null, ['class' => 'form-control basic-select', 'placeholder' => __('Select Province'), 'data-selected' => old('education_province')]) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 8: ประสบการณ์ทำงาน -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>8. {{ __('Work Experience') }} ({{ __('At least 1-3 entries') }})</h5>
                </div>
                <div class="card-body">
                    <div id="work_experiences_container">
                        <div class="work_experience_entry mb-3 border p-3">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        {{ Form::label('work_experiences[0][company_name]', __('Company Name'), ['class' => 'form-label']) }}
                                        {{ Form::text('work_experiences[0][company_name]', null, ['class' => 'form-control', 'placeholder' => __('Enter company name')]) }}
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        {{ Form::label('work_experiences[0][position]', __('Position'), ['class' => 'form-label']) }}
                                        {{ Form::text('work_experiences[0][position]', null, ['class' => 'form-control', 'placeholder' => __('Enter position')]) }}
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        {{ Form::label('work_experiences[0][duration]', __('Duration (Year/Month/Day)'), ['class' => 'form-label']) }}
                                        {{ Form::text('work_experiences[0][duration]', null, ['class' => 'form-control', 'placeholder' => __('e.g., 2 years 3 months')]) }}
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label class="form-label">&nbsp;</label>
                                        <button type="button" class="btn btn-danger btn-sm w-100 remove_experience"
                                            style="display: none;">{{ __('Remove') }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm"
                        id="add_experience">{{ __('Add Experience') }}</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 9: การเดินทางและใบอนุญาต -->
    <div class="row mt-3">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card h-100">
                <div class="card-header">
                    <h5>9. {{ __('Transportation and License') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- ประจำปีใช้รถประเภท -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Vehicle Type') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('vehicle_type', 'none', false, ['class' => 'form-check-input', 'id' => 'vehicle_none']) }}
                                    {{ Form::label('vehicle_none', __('None'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('vehicle_type', 'motorcycle', false, ['class' => 'form-check-input', 'id' => 'vehicle_motorcycle']) }}
                                    {{ Form::label('vehicle_motorcycle', __('Motorcycle'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('vehicle_type', 'car', false, ['class' => 'form-check-input', 'id' => 'vehicle_car']) }}
                                    {{ Form::label('vehicle_car', __('Car'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('vehicle_type', 'other', false, ['class' => 'form-check-input', 'id' => 'vehicle_other']) }}
                                    {{ Form::label('vehicle_other', __('Other'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="vehicle_type_other_group" style="display: none;">
                                    {{ Form::text('vehicle_type_other', null, ['class' => 'form-control', 'placeholder' => __('Specify vehicle type')]) }}
                                </div>
                            </div>
                        </div>

                        <!-- มีใบขับขี่รถยนต์ -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Driving License Type') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('driving_license_type', 'none', false, ['class' => 'form-check-input', 'id' => 'license_none']) }}
                                    {{ Form::label('license_none', __('None'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('driving_license_type', 'motorcycle', false, ['class' => 'form-check-input', 'id' => 'license_motorcycle']) }}
                                    {{ Form::label('license_motorcycle', __('Motorcycle'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('driving_license_type', 'car', false, ['class' => 'form-check-input', 'id' => 'license_car']) }}
                                    {{ Form::label('license_car', __('Car'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('driving_license_type', 'other', false, ['class' => 'form-check-input', 'id' => 'license_other']) }}
                                    {{ Form::label('license_other', __('Other'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="driving_license_type_other_group"
                                    style="display: none;">
                                    {{ Form::text('driving_license_type_other', null, ['class' => 'form-control', 'placeholder' => __('Specify license type')]) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 10: สุขภาพและพฤติกรรม -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5>10. {{ __('Health and Behavior') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- โรคประจำตัว -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Chronic Disease') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('chronic_disease', 'no', false, ['class' => 'form-check-input', 'id' => 'disease_no']) }}
                                    {{ Form::label('disease_no', __('No'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('chronic_disease', 'yes', false, ['class' => 'form-check-input', 'id' => 'disease_yes']) }}
                                    {{ Form::label('disease_yes', __('Yes'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="chronic_disease_detail_group" style="display: none;">
                                    {{ Form::textarea('chronic_disease_detail', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Specify disease')]) }}
                                </div>
                            </div>
                        </div>

                        <!-- ยาเสพติด -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Drug Use') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('drug_use', 'no', false, ['class' => 'form-check-input', 'id' => 'drug_no']) }}
                                    {{ Form::label('drug_no', __('Not Addicted'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('drug_use', 'yes', false, ['class' => 'form-check-input', 'id' => 'drug_yes']) }}
                                    {{ Form::label('drug_yes', __('Addicted'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="drug_use_detail_group" style="display: none;">
                                    {{ Form::textarea('drug_use_detail', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Specify type')]) }}
                                </div>
                            </div>
                        </div>

                        <!-- การดื่มสุรา -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Alcohol Consumption') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('alcohol_consumption', 'none', false, ['class' => 'form-check-input', 'id' => 'alcohol_none']) }}
                                    {{ Form::label('alcohol_none', __('None'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('alcohol_consumption', 'daily', false, ['class' => 'form-check-input', 'id' => 'alcohol_daily']) }}
                                    {{ Form::label('alcohol_daily', __('Daily'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('alcohol_consumption', 'sometimes', false, ['class' => 'form-check-input', 'id' => 'alcohol_sometimes']) }}
                                    {{ Form::label('alcohol_sometimes', __('Sometimes'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('alcohol_consumption', 'social', false, ['class' => 'form-check-input', 'id' => 'alcohol_social']) }}
                                    {{ Form::label('alcohol_social', __('Social'), ['class' => 'form-check-label']) }}
                                </div>
                            </div>
                        </div>

                        <!-- การสูบบุหรี่ -->
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">{{ __('Smoking') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('smoking', 'no', false, ['class' => 'form-check-input', 'id' => 'smoking_no']) }}
                                    {{ Form::label('smoking_no', __('No'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('smoking', 'yes', false, ['class' => 'form-check-input', 'id' => 'smoking_yes']) }}
                                    {{ Form::label('smoking_yes', __('Yes'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="smoking_detail_group" style="display: none;">
                                    {{ Form::text('smoking_detail', null, ['class' => 'form-control', 'placeholder' => __('Specify frequency (e.g., 1 pack/day, 2 packs/day)')]) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 11: ประวัติอาชญากรรม -->
    <div class="row mt-3">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card h-100">
                <div class="card-header">
                    <h5>11. {{ __('Criminal Record') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">{{ __('Have you ever been convicted?') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('criminal_record', 'no', false, ['class' => 'form-check-input', 'id' => 'criminal_no']) }}
                                    {{ Form::label('criminal_no', __('No'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('criminal_record', 'yes', false, ['class' => 'form-check-input', 'id' => 'criminal_yes']) }}
                                    {{ Form::label('criminal_yes', __('Yes'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="criminal_details_group" style="display: none;">
                                    {{ Form::label('criminal_details', __('Case Details and Result'), ['class' => 'form-label']) }}
                                    {{ Form::textarea('criminal_details', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Specify case and result')]) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 12: ประกันสังคม -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5>12. {{ __('Social Security') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <div class="form-group">
                                <label class="form-label">{{ __('Have Social Security?') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('social_security', 'yes', false, ['class' => 'form-check-input', 'id' => 'social_yes']) }}
                                    {{ Form::label('social_yes', __('Yes'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('social_security', 'no', false, ['class' => 'form-check-input', 'id' => 'social_no']) }}
                                    {{ Form::label('social_no', __('No'), ['class' => 'form-check-label']) }}
                                </div>
                            </div>
                        </div>

                        <!-- กรณี: มีประกันสังคม -->
                        <div id="social_security_yes_group" style="display: none;">
                            <div class="col-md-6">
                                <div class="form-group">
                                    {{ Form::label('social_security_hospital', __('Hospital (with social security)'), ['class' => 'form-label']) }}
                                    {{ Form::text('social_security_hospital', null, ['class' => 'form-control', 'placeholder' => __('Enter hospital name')]) }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    {{ Form::label('social_security_expiry_date', __('Expiry Date'), ['class' => 'form-label']) }}
                                    {{ Form::date('social_security_expiry_date', null, ['class' => 'form-control']) }}
                                </div>
                            </div>
                        </div>

                        <!-- กรณี: ไม่มีประกันสังคม -->
                        <div id="social_security_no_group" style="display: none;">
                            <div class="col-md-12 mb-2">
                                <label
                                    class="form-label">{{ __('Preferred Hospitals (without social security)') }}</label>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    {{ Form::label('social_security_hospital_1', __('Hospital 1'), ['class' => 'form-label']) }}
                                    {{ Form::text('social_security_hospital_1', null, ['class' => 'form-control', 'placeholder' => __('Enter hospital 1 name')]) }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    {{ Form::label('social_security_hospital_2', __('Hospital 2'), ['class' => 'form-label']) }}
                                    {{ Form::text('social_security_hospital_2', null, ['class' => 'form-control', 'placeholder' => __('Enter hospital 2 name')]) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 13: ช่องทางการรับสมัคร -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>13. {{ __('I learned about the recruitment through this channel') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">{{ __('Channel') }}</label>
                                <div class="form-check">
                                    {{ Form::radio('application_channel', 'online', false, ['class' => 'form-check-input', 'id' => 'channel_online']) }}
                                    {{ Form::label('channel_online', __('Online'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('application_channel', 'walk_in', false, ['class' => 'form-check-input', 'id' => 'channel_walk_in']) }}
                                    {{ Form::label('channel_walk_in', __('Walk In'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('application_channel', 'referral', false, ['class' => 'form-check-input', 'id' => 'channel_referral']) }}
                                    {{ Form::label('channel_referral', __('Referral'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('application_channel', 'job_posting', false, ['class' => 'form-check-input', 'id' => 'channel_job_posting']) }}
                                    {{ Form::label('channel_job_posting', __('Job Posting'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-check">
                                    {{ Form::radio('application_channel', 'other', false, ['class' => 'form-check-input', 'id' => 'channel_other']) }}
                                    {{ Form::label('channel_other', __('Other'), ['class' => 'form-check-label']) }}
                                </div>
                                <div class="form-group mt-2" id="application_channel_other_group" style="display: none;">
                                    {{ Form::text('application_channel_other', null, ['class' => 'form-control', 'placeholder' => __('Enter other channel')]) }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 14: {{ __('Attach other relevant files') }} -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>14. {{ __('Attach other relevant files') }}</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-secondary" role="alert">
                        <small>{{ __('Note: You can attach multiple files (e.g., Resume, Transcript, Certificates). Allowed formats: PDF, JPG, PNG.') }}</small>
                    </div>
                    <div class="form-group">
                        {{ Form::label('other_documents', __('Select Files'), ['class' => 'form-label']) }}

                        <div id="drop-zone" class="p-5 border border-dashed rounded text-center position-relative"
                            style="border: 2px dashed #dee2e6; cursor: pointer; transition: all 0.3s ease;">
                            <input type="file" name="other_documents[]" id="file-input"
                                class="position-absolute top-0 start-0 w-100 h-100 opacity-0" multiple
                                accept=".pdf,.jpg,.jpeg,.png" style="cursor: pointer;">
                            <div class="dz-message">
                                <i class="ti ti-cloud-upload display-4 text-muted mb-3"></i>
                                <h5 class="text-muted">{{ __('Drag and drop files here or click to upload') }}</h5>
                                <p class="text-muted small mb-0">{{ __('Allowed formats: PDF, JPG, PNG.') }}</p>
                            </div>
                        </div>

                        <!-- File Preview Area -->
                        <div id="file-preview-list" class="mt-3 list-group"></div>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const dropZone = document.getElementById('drop-zone');
                            const fileInput = document.getElementById('file-input');
                            const previewList = document.getElementById('file-preview-list');
                            const dataTransfer = new DataTransfer();

                            // Highlighting drop zone
                            ['dragenter', 'dragover'].forEach(eventName => {
                                dropZone.addEventListener(eventName, highlight, false);
                            });
                            ['dragleave', 'drop'].forEach(eventName => {
                                dropZone.addEventListener(eventName, unhighlight, false);
                            });

                            function highlight(e) {
                                dropZone.classList.add('bg-light');
                                dropZone.style.borderColor = '#6fd943';
                            }

                            function unhighlight(e) {
                                dropZone.classList.remove('bg-light');
                                dropZone.style.borderColor = '#dee2e6';
                            }

                            // Handle file selection
                            fileInput.addEventListener('change', function() {
                                const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
                                const allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

                                // Add new files to the DataTransfer object
                                Array.from(this.files).forEach(file => {
                                    // Validate file type
                                    const fileExtension = file.name.split('.').pop().toLowerCase();
                                    if (!allowedTypes.includes(file.type) && !allowedExtensions.includes(
                                            fileExtension)) {
                                        alert(
                                            `File "${file.name}" is not supported. Allowed formats: PDF, JPG, PNG.`
                                        );
                                        return;
                                    }

                                    // Optional: Check for duplicates based on name and size
                                    let exists = Array.from(dataTransfer.files).some(f => f.name === file.name && f
                                        .size === file.size);
                                    if (!exists) {
                                        dataTransfer.items.add(file);
                                    }
                                });

                                // Update the input's files property to match DataTransfer
                                this.files = dataTransfer.files;

                                updatePreview();
                            });

                            window.removeFile = function(index) {
                                dataTransfer.items.remove(index);
                                fileInput.files = dataTransfer.files;
                                updatePreview();
                            }

                            function updatePreview() {
                                previewList.innerHTML = '';
                                if (dataTransfer.files.length > 0) {
                                    Array.from(dataTransfer.files).forEach((file, index) => {
                                        const fileSize = (file.size / 1024).toFixed(2) + ' KB';

                                        const item = document.createElement('div');
                                        item.className =
                                            'list-group-item d-flex justify-content-between align-items-center animate__animated animate__fadeIn';
                                        item.innerHTML = `
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">
                                                    <i class="ti ti-file-text fs-3 text-primary"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 text-truncate" style="max-width: 300px;">${file.name}</h6>
                                                    <small class="text-muted">${fileSize}</small>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-circle p-1" onclick="removeFile(${index})" style="width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">
                                                <i class="ti ti-x"></i>
                                            </button>
                                        `;
                                        previewList.appendChild(item);
                                    });
                                }
                            }
                        });
                    </script>
                </div>
            </div>
        </div>
    </div>

    <!-- Submit Buttons -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="float-end">
                <a href="{{ route('job-application.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                {{ Form::submit(__('Create'), ['class' => 'btn btn-primary']) }}
            </div>
        </div>
        <div class="col-12">
            <br>
        </div>
    </div>

    <!-- Modal: ระบุที่อยู่ (ใช้ร่วมกับ บิดา/มารดา/คู่สมรส/บุคคลติดต่อฉุกเฉิน) -->
    <div class="modal fade" id="structuredAddressModal" tabindex="-1" aria-labelledby="structuredAddressModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="structuredAddressModalLabel">{{ __('Specify address') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">{{ __('House Number') }} / {{ __('Address (part)') }}</label>
                        <input type="text" class="form-control" id="structured_modal_house_number" placeholder="{{ __('Enter house number or address part') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Search') }} {{ __('Subdistrict') }}/{{ __('District') }}/{{ __('Province') }} {{ __('or') }} {{ __('Zip Code') }}</label>
                        <div class="position-relative">
                            <input type="text" class="form-control" id="structured_modal_zip_search" placeholder="{{ __('Enter Zip Code or Search Address...') }}" autocomplete="off">
                            <div id="structured_modal_address_results" class="list-group position-absolute w-100 shadow-sm" style="z-index: 1050; max-height: 200px; overflow-y: auto; display: none;"></div>
                        </div>
                    </div>
                    <div id="structured_modal_selected_display" class="small text-muted mb-0" style="display: none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-link text-muted" id="structured_modal_clear">{{ __('Clear address') }}</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary" id="structured_modal_ok">{{ __('OK') }}</button>
                </div>
            </div>
        </div>
    </div>

    {{ Form::close() }}

    <script>
        // Show/hide military reason
        document.querySelectorAll('input[name="military_status"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const reasonGroup = document.getElementById('military_reason_group');
                if (this.value === 'not_completed') {
                    reasonGroup.style.display = 'block';
                } else {
                    reasonGroup.style.display = 'none';
                }
            });
        });

        // Show/hide marital status other
        document.querySelectorAll('input[name="marital_status"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const otherGroup = document.getElementById('marital_status_other_group');
                if (this.value === 'other') {
                    otherGroup.style.display = 'block';
                } else {
                    otherGroup.style.display = 'none';
                }
            });
        });

        // Show/hide vehicle type other
        document.querySelectorAll('input[name="vehicle_type"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const otherGroup = document.getElementById('vehicle_type_other_group');
                if (this.value === 'other') {
                    otherGroup.style.display = 'block';
                } else {
                    otherGroup.style.display = 'none';
                }
            });
        });

        // Show/hide driving license type other
        document.querySelectorAll('input[name="driving_license_type"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const otherGroup = document.getElementById('driving_license_type_other_group');
                if (this.value === 'other') {
                    otherGroup.style.display = 'block';
                } else {
                    otherGroup.style.display = 'none';
                }
            });
        });

        // Show/hide chronic disease detail
        document.querySelectorAll('input[name="chronic_disease"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const detailGroup = document.getElementById('chronic_disease_detail_group');
                if (this.value === 'yes') {
                    detailGroup.style.display = 'block';
                } else {
                    detailGroup.style.display = 'none';
                }
            });
        });

        // Show/hide drug use detail
        document.querySelectorAll('input[name="drug_use"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const detailGroup = document.getElementById('drug_use_detail_group');
                if (this.value === 'yes') {
                    detailGroup.style.display = 'block';
                } else {
                    detailGroup.style.display = 'none';
                }
            });
        });

        // Show/hide smoking detail
        document.querySelectorAll('input[name="smoking"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const detailGroup = document.getElementById('smoking_detail_group');
                if (this.value === 'yes') {
                    detailGroup.style.display = 'block';
                } else {
                    detailGroup.style.display = 'none';
                }
            });
        });

        // Show/hide criminal details
        document.querySelectorAll('input[name="criminal_record"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const detailsGroup = document.getElementById('criminal_details_group');
                if (this.value === 'yes') {
                    detailsGroup.style.display = 'block';
                } else {
                    detailsGroup.style.display = 'none';
                }
            });
        });

        // Show/hide social security fields
        document.querySelectorAll('input[name="social_security"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const yesGroup = document.getElementById('social_security_yes_group');
                const noGroup = document.getElementById('social_security_no_group');
                if (this.value === 'yes') {
                    yesGroup.style.display = 'block';
                    noGroup.style.display = 'none';
                } else if (this.value === 'no') {
                    yesGroup.style.display = 'none';
                    noGroup.style.display = 'block';
                } else {
                    yesGroup.style.display = 'none';
                    noGroup.style.display = 'none';
                }
            });
        });

        // Show/hide application channel other
        document.querySelectorAll('input[name="application_channel"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                const otherGroup = document.getElementById('application_channel_other_group');
                if (this.value === 'other') {
                    otherGroup.style.display = 'block';
                } else {
                    otherGroup.style.display = 'none';
                }
            });
        });

        // Add/Remove work experience entries
        let experienceCount = 1;
        document.getElementById('add_experience')?.addEventListener('click', function() {
            const container = document.getElementById('work_experiences_container');
            const newEntry = document.querySelector('.work_experience_entry').cloneNode(true);
            newEntry.innerHTML = newEntry.innerHTML.replace(/\[0\]/g, '[' + experienceCount + ']');
            newEntry.querySelector('.remove_experience').style.display = 'block';

            // Clear all input values in the cloned entry
            newEntry.querySelectorAll('input[type="text"]').forEach(function(input) {
                input.value = '';
            });

            container.appendChild(newEntry);
            experienceCount++;
        });

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove_experience')) {
                e.target.closest('.work_experience_entry').remove();
            }
        });

        // Initialize social security fields on page load
        const socialSecurityRadio = document.querySelector('input[name="social_security"]:checked');
        if (socialSecurityRadio) {
            socialSecurityRadio.dispatchEvent(new Event('change'));
        }

        // Test Data Auto-Fill Helper (สำหรับทดสอบเท่านั้น)
        // เปิด Console (F12) แล้วพิมพ์: fillTestData()
        window.fillTestData = function() {
            // Helper function to safely set value
            function setValue(selector, value) {
                const el = document.querySelector(selector);
                if (el) {
                    el.value = value;
                    return true;
                }
                return false;
            }

            // Helper function to safely check radio
            function checkRadio(name, value) {
                const el = document.querySelector(`input[value="${value}"][name="${name}"]`);
                if (el) {
                    el.checked = true;
                    el.dispatchEvent(new Event('change'));
                    return true;
                }
                return false;
            }

            let filled = 0;

            // Section 1: ข้อมูลตำแหน่งงาน
            if (setValue('input[name="position"]', 'เจ้าหน้าที่รักษาความปลอดภัย')) filled++;
            if (setValue('input[name="expected_salary"]', '25000')) filled++;
            if (setValue('input[name="available_start_date"]', '2026-02-01')) filled++;
            if (setValue('input[name="preferred_location_district"]', 'เขตบางนา')) filled++;
            if (setValue('input[name="preferred_location_province"]', 'กรุงเทพมหานคร')) filled++;

            // Section 2: ข้อมูลส่วนตัว
            if (setValue('input[name="first_name"]', 'สมชาย')) filled++;
            if (setValue('input[name="last_name"]', 'ใจดี')) filled++;
            if (setValue('input[name="nickname"]', 'ชาย')) filled++;
            if (setValue('input[name="age"]', '28')) filled++;
            if (setValue('input[name="email"]', 'test@example.com')) filled++;
            if (setValue('input[name="phone_number"]', '0812345678')) filled++;
            if (setValue('input[name="date_of_birth"]', '1998-01-15')) filled++;
            if (setValue('input[name="nationality"]', 'ไทย')) filled++;
            if (setValue('input[name="religion"]', 'พุทธ')) filled++;
            if (setValue('input[name="id_card_number"]', '1234567890123')) filled++;
            if (setValue('input[name="id_card_issued_place"]', 'อำเภอเมือง')) filled++;
            if (setValue('input[name="id_card_issued_date"]', '2016-01-15')) filled++;
            if (setValue('input[name="id_card_expiry_date"]', '2026-01-15')) filled++;
            if (setValue('input[name="address"]', '123/45 ถนนสุขุมวิท')) filled++;
            if (setValue('input[name="city"]', 'กรุงเทพมหานคร')) filled++;
            if (setValue('input[name="zip_code"]', '10110')) filled++;

            // Radio buttons
            checkRadio('gender', 'male');
            checkRadio('marital_status', 'single');
            checkRadio('military_status', 'completed');
            checkRadio('vehicle_type', 'none');
            checkRadio('driving_license_type', 'none');
            checkRadio('chronic_disease', 'no');
            checkRadio('drug_use', 'no');
            checkRadio('alcohol_consumption', 'none');
            checkRadio('smoking', 'no');
            checkRadio('criminal_record', 'no');
            checkRadio('social_security', 'no');
            checkRadio('application_channel', 'online');

            // Section 3: ที่อยู่ตามทะเบียนบ้าน
            if (setValue('input[name="registered_house_number"]', '123')) filled++;
            if (setValue('input[name="registered_moo"]', '5')) filled++;
            if (setValue('input[name="registered_road"]', 'ถนนสุขุมวิท')) filled++;
            if (setValue('input[name="registered_subdistrict"]', 'แขวงบางนา')) filled++;
            if (setValue('input[name="registered_district"]', 'เขตบางนา')) filled++;
            if (setValue('input[name="registered_province"]', 'กรุงเทพมหานคร')) filled++;
            if (setValue('input[name="registered_phone"]', '021234567')) filled++;

            // Section 4: ข้อมูลบิดา
            if (setValue('input[name="father_first_name"]', 'สมศักดิ์')) filled++;
            if (setValue('input[name="father_last_name"]', 'ใจดี')) filled++;
            if (setValue('input[name="father_address"]', '123/45 ถนนสุขุมวิท')) filled++;
            if (setValue('input[name="father_phone"]', '0811111111')) filled++;

            // Section 4: ข้อมูลมารดา
            if (setValue('input[name="mother_first_name"]', 'สมหญิง')) filled++;
            if (setValue('input[name="mother_last_name"]', 'ใจดี')) filled++;
            if (setValue('input[name="mother_address"]', '123/45 ถนนสุขุมวิท')) filled++;
            if (setValue('input[name="mother_phone"]', '0822222222')) filled++;

            // Section 5: บุคคลติดต่อกรณีฉุกเฉิน
            if (setValue('input[name="emergency_contact_first_name"]', 'สมปอง')) filled++;
            if (setValue('input[name="emergency_contact_last_name"]', 'เพื่อนดี')) filled++;
            if (setValue('input[name="emergency_contact_address"]', '456/78 ถนนพหลโยธิน')) filled++;
            if (setValue('input[name="emergency_contact_phone"]', '0833333333')) filled++;

            // Section 7: ประวัติการศึกษา
            checkRadio('education_level', 'bachelor');
            if (setValue('input[name="education_institution"]', 'มหาวิทยาลัยธรรมศาสตร์')) filled++;
            if (setValue('input[name="education_graduation_year"]', '2020')) filled++;
            if (setValue('input[name="education_district"]', 'อำเภอเมือง')) filled++;
            if (setValue('input[name="education_province"]', 'กรุงเทพมหานคร')) filled++;

            // Work Experience
            if (setValue('input[name="work_experiences[0][company_name]"]', 'บริษัทรักษาความปลอดภัย จำกัด')) filled++;
            if (setValue('input[name="work_experiences[0][position]"]', 'เจ้าหน้าที่รักษาความปลอดภัย')) filled++;
            if (setValue('input[name="work_experiences[0][duration]"]', '2 ปี 3 เดือน')) filled++;

            alert(`✅ กรอกข้อมูลทดสอบเรียบร้อยแล้ว! (${filled} ฟิลด์)`);
        };

        // Photo preview functionality
        let photoPreviewSrc = null;
        const photoInput = document.getElementById('photo_input');
        const photoPreviewLink = document.getElementById('photo_preview_link');

        if (photoInput) {
            photoInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        photoPreviewSrc = e.target.result;
                        if (photoPreviewLink) {
                            photoPreviewLink.style.display = 'inline';
                        }
                    };
                    reader.readAsDataURL(file);
                } else {
                    if (photoPreviewLink) {
                        photoPreviewLink.style.display = 'none';
                    }
                    photoPreviewSrc = null;
                }
            });
        }

        // Open photo preview in modal
        function openPhotoPreview(imgSrc = null) {
            const src = imgSrc || photoPreviewSrc;
            if (src) {
                const modal = document.createElement('div');
                modal.className = 'modal fade';
                modal.innerHTML = `
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">{{ __('Photo Preview') }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body text-center">
                                <img src="${src}" alt="Photo Preview" class="img-fluid">
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
                new bootstrap.Modal(modal).show();
                modal.addEventListener('hidden.bs.modal', function() {
                    modal.remove();
                });
            }
        }

        // Phone Number Formatting and Email Validation
        document.addEventListener('DOMContentLoaded', function() {
            // Phone Number Formatting
            const phoneInputs = document.querySelectorAll('input[name*="phone"]');

            function formatPhoneNumber(input) {
                let value = input.value.replace(/\D/g, ''); // Remove all non-numeric characters
                if (value.length > 10) value = value.substring(0, 10); // Limit to 10 digits

                let formattedValue = '';
                if (value.length > 6) {
                    formattedValue = value.slice(0, 3) + '-' + value.slice(3, 6) + '-' + value.slice(6);
                } else if (value.length > 3) {
                    formattedValue = value.slice(0, 3) + '-' + value.slice(3);
                } else {
                    formattedValue = value;
                }
                input.value = formattedValue;
            }

            phoneInputs.forEach(input => {
                // Format on initial load if value exists
                if (input.value) formatPhoneNumber(input);

                input.addEventListener('input', function(e) {
                    formatPhoneNumber(this);
                });
            });

            // Email Validation
            const emailInput = document.querySelector('input[name="email"]');
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const email = this.value;
                    const emailPattern = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/;
                    if (email && !emailPattern.test(email)) {
                        /* 
                           Using SweetAlert2 if available, otherwise fallback to alert.
                           The project seems to use Swal (SweetAlert) based on index.blade.php 
                        */
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: '{{ __('Invalid Email Format') }}',
                                text: '{{ __('Please enter a valid email address.') }}',
                            });
                        } else {
                            alert('{{ __('Invalid Email Format') }}');
                        }
                        this.value = ''; // Clear invalid input
                        // setTimeout(() => this.focus(), 100); // Focus back
                    }
                });
            }
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', async function() {
            let thaiProvinceData = [];
            let suppressAddressEvents = false;

            function normalizeThaiAddressData(raw) {
                if (!Array.isArray(raw)) {
                    return [];
                }
                const th = (o) => (o && o.name_th) ? o.name_th : (o && o.name && o.name.th) ? o.name.th : '';
                return raw.map(function(p) {
                    return {
                        name_th: th(p),
                        districts: (p.districts || []).map(function(d) {
                            return {
                                name_th: th(d),
                                sub_districts: (d.sub_districts || []).map(function(s) {
                                    return {
                                        name_th: th(s),
                                        zip_code: s.zip_code != null ? s.zip_code : (s.zipcode != null ? s.zipcode : ''),
                                    };
                                }),
                            };
                        }),
                    };
                });
            }

            const thaiAddressUrls = [
                @json(route('thai-address.data')),
                'https://raw.githubusercontent.com/kongvut/thai-province-data/refs/heads/master/api/latest/province_with_district_and_sub_district.json',
            ];

            try {
                for (const url of thaiAddressUrls) {
                    try {
                        const response = await fetch(url, {
                            credentials: 'same-origin',
                        });
                        if (!response.ok) {
                            continue;
                        }
                        const data = await response.json();
                        if (Array.isArray(data) && data.length > 0) {
                            thaiProvinceData = normalizeThaiAddressData(data);
                            break;
                        }
                    } catch (fetchErr) {
                        console.warn('Thai address fetch failed:', url, fetchErr);
                    }
                }

                if (!thaiProvinceData.length) {
                    throw new Error('No province data available');
                }

                suppressAddressEvents = true;
                initializeThaiAddressSelects();
                suppressAddressEvents = false;

                // Structured Address Modal (บิดา/มารดา/คู่สมรส/บุคคลติดต่อฉุกเฉิน)
                initStructuredAddressModal();

            } catch (error) {
                console.error('Error fetching Thai province data:', error);
            }

            function initStructuredAddressModal() {
                let structuredModalSelection = null;
                let currentAddressTarget = null;
                let structuredAddressList = [];

                if (thaiProvinceData && thaiProvinceData.length > 0) {
                    thaiProvinceData.forEach(p => {
                        p.districts.forEach(d => {
                            d.sub_districts.forEach(s => {
                                structuredAddressList.push({
                                    label: `${s.name_th} > ${d.name_th} > ${p.name_th} (${s.zip_code})`,
                                    subdistrict: s.name_th,
                                    district: d.name_th,
                                    province: p.name_th,
                                    zipcode: s.zip_code
                                });
                            });
                        });
                    });
                }

                const modalEl = document.getElementById('structuredAddressModal');
                const modalTitleEl = document.getElementById('structuredAddressModalLabel');
                const houseNumberInput = document.getElementById('structured_modal_house_number');
                const searchInput = document.getElementById('structured_modal_zip_search');
                const resultsDiv = document.getElementById('structured_modal_address_results');
                const selectedDisplay = document.getElementById('structured_modal_selected_display');
                const btnClear = document.getElementById('structured_modal_clear');
                const btnOk = document.getElementById('structured_modal_ok');

                if (!modalEl) return;

                function openModal(targetInput, label) {
                    currentAddressTarget = targetInput;
                    structuredModalSelection = null;
                    selectedDisplay.style.display = 'none';
                    selectedDisplay.textContent = '';
                    houseNumberInput.value = '';
                    searchInput.value = '';
                    resultsDiv.style.display = 'none';
                    if (modalTitleEl && label) {
                        modalTitleEl.textContent = label + ' - {{ __("Specify address") }}';
                    }
                    if (typeof bootstrap !== 'undefined') {
                        new bootstrap.Modal(modalEl).show();
                    } else if (typeof $ !== 'undefined' && $.fn.modal) {
                        $(modalEl).modal('show');
                    }
                }

                document.querySelectorAll('.input-open-address-modal').forEach(function(inputEl) {
                    inputEl.addEventListener('click', function() {
                        const label = this.getAttribute('data-address-label') || '{{ __("Specify address") }}';
                        openModal(this, label);
                    });
                });

                searchInput.addEventListener('input', function() {
                    const query = this.value.trim().toLowerCase();
                    if (query.length < 2) {
                        resultsDiv.style.display = 'none';
                        return;
                    }
                    const filtered = structuredAddressList.filter(item =>
                        item.label.toLowerCase().includes(query) ||
                        (item.zipcode && item.zipcode.toString().includes(query))
                    );
                    const limited = filtered.slice(0, 20);
                    resultsDiv.innerHTML = '';
                    limited.forEach(item => {
                        const a = document.createElement('a');
                        a.href = 'javascript:void(0)';
                        a.className = 'list-group-item list-group-item-action';
                        a.textContent = item.label;
                        a.onclick = function(e) {
                            e.preventDefault();
                            structuredModalSelection = item;
                            selectedDisplay.textContent = item.label;
                            selectedDisplay.style.display = 'block';
                            resultsDiv.style.display = 'none';
                        };
                        resultsDiv.appendChild(a);
                    });
                    resultsDiv.style.display = limited.length ? 'block' : 'none';
                });

                document.addEventListener('click', function(e) {
                    if (resultsDiv && searchInput && !searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
                        resultsDiv.style.display = 'none';
                    }
                });

                btnOk.addEventListener('click', function() {
                    if (!currentAddressTarget) return;
                    const house = (houseNumberInput.value || '').trim();
                    if (!structuredModalSelection) {
                        if (house) currentAddressTarget.value = house;
                    } else {
                        const parts = [house, 'ต.' + structuredModalSelection.subdistrict, 'อ.' + structuredModalSelection.district, 'จ.' + structuredModalSelection.province, structuredModalSelection.zipcode].filter(Boolean);
                        currentAddressTarget.value = parts.join(' ');
                    }
                    if (typeof bootstrap !== 'undefined') {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    } else if (typeof $ !== 'undefined' && $.fn.modal) {
                        $(modalEl).modal('hide');
                    }
                });

                btnClear.addEventListener('click', function() {
                    if (currentAddressTarget) currentAddressTarget.value = '';
                    if (typeof bootstrap !== 'undefined') {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) inst.hide();
                    } else if (typeof $ !== 'undefined' && $.fn.modal) {
                        $(modalEl).modal('hide');
                    }
                });
            }

            function initializeThaiAddressSelects() {
                // Preferred Location
                setupAddressGroup({
                    provinceSelector: '[name="preferred_location_province"]',
                    districtSelector: '[name="preferred_location_district"]'
                });

                // Registered Address
                setupAddressGroup({
                    provinceSelector: '[name="registered_province"]',
                    districtSelector: '[name="registered_district"]',
                    subdistrictSelector: '[name="registered_subdistrict"]',
                    zipcodeSelector: '[name="registered_zip_code"]',
                    searchSelector: '#registered_zip_code'
                });

                // Education Location
                setupAddressGroup({
                    provinceSelector: '[name="education_province"]',
                    districtSelector: '[name="education_district"]'
                });

                // ID Card Issued Place
                setupIdCardIssuedPlace();
            }

            function setupIdCardIssuedPlace() {
                const select = document.querySelector('[name="id_card_issued_place"]');
                if (!select) return;

                let places = [];
                thaiProvinceData.forEach(p => {
                    p.districts.forEach(d => {
                        places.push({
                            name: `${d.name_th} / ${p.name_th}`
                        });
                    });
                });

                // Sort alphabetically
                places.sort((a, b) => a.name.localeCompare(b.name, 'th'));

                const populate = (select, items) => {
                    select.innerHTML = '<option value="">' + (select.getAttribute('placeholder') ||
                        '{{ __('Select...') }}') + '</option>';
                    items.forEach(item => {
                        const option = document.createElement('option');
                        option.value = item.name;
                        option.textContent = item.name;

                        const selected = select.getAttribute('data-selected');
                        if (selected && selected === item.name) {
                            option.selected = true;
                        }
                        select.appendChild(option);
                    });

                    if (typeof refreshBasicSelectElement === 'function') {
                        refreshBasicSelectElement(select);
                    } else if (typeof $ !== 'undefined') {
                        $(select).trigger('change');
                    }
                };

                populate(select, places);
            }

            function setupAddressGroup({
                provinceSelector,
                districtSelector,
                subdistrictSelector,
                zipcodeSelector,
                searchSelector
            }) {
                const provinceSelect = document.querySelector(provinceSelector);
                const districtSelect = document.querySelector(districtSelector);
                const subdistrictSelect = subdistrictSelector ? document.querySelector(subdistrictSelector) :
                    null;
                const zipcodeInput = zipcodeSelector ? document.querySelector(zipcodeSelector) : null;
                const searchInput = searchSelector ? document.querySelector(searchSelector) : null;

                if (!provinceSelect) return;

                // --- Autocomplete Logic ---
                if (searchInput) {
                    let thaiAddressList = [];
                    // Flatten Data for Searching
                    if (thaiProvinceData && thaiProvinceData.length > 0) {
                        thaiProvinceData.forEach(p => {
                            p.districts.forEach(d => {
                                d.sub_districts.forEach(s => {
                                    thaiAddressList.push({
                                        label: `${s.name_th} > ${d.name_th} > ${p.name_th} (${s.zip_code})`,
                                        subdistrict: s.name_th,
                                        district: d.name_th,
                                        province: p.name_th,
                                        zipcode: s.zip_code
                                    });
                                });
                            });
                        });
                    }

                    const resultsDiv = document.querySelector(searchSelector + '_results') || document
                        .getElementById('registered_address_results');

                    if (resultsDiv) {
                        searchInput.addEventListener('input', function() {
                            const query = this.value.trim().toLowerCase();
                            if (query.length < 2) {
                                resultsDiv.style.display = 'none';
                                return;
                            }

                            const filtered = thaiAddressList.filter(item =>
                                item.label.toLowerCase().includes(query) ||
                                (item.zipcode && item.zipcode.toString().includes(query))
                            );

                            // Limit results
                            const limited = filtered.slice(0, 20);

                            resultsDiv.innerHTML = '';
                            if (limited.length > 0) {
                                limited.forEach(item => {
                                    const div = document.createElement('a');
                                    div.href = 'javascript:void(0)';
                                    div.className = 'list-group-item list-group-item-action';
                                    div.textContent = item.label;
                                    div.onclick = (e) => {
                                        e.preventDefault();
                                        // Auto-fill Logic
                                        provinceSelect.value = item.province;
                                        // Trigger update to populate districts
                                        updateDistricts(item.province);

                                        if (districtSelect) {
                                            districtSelect.value = item.district;
                                            // Trigger update to populate subdistricts
                                            updateSubdistricts(item.province, item
                                                .district);
                                        }

                                        if (subdistrictSelect) {
                                            subdistrictSelect.value = item.subdistrict;
                                        }

                                        if (zipcodeInput) {
                                            zipcodeInput.value = item.zipcode;
                                        }

                                        resultsDiv.style.display = 'none';
                                        // Optional: Clear search or keep it? Let's keep for reference or clear if preferred.
                                        // searchInput.value = ''; 

                                        // Trigger changes for other listeners (if any jQuery listeners exist)
                                        if (typeof $ !== 'undefined') {
                                            $(provinceSelect).trigger(
                                                'change.select2'); // If Select2 is used
                                            $(districtSelect).trigger('change.select2');
                                        }
                                    };
                                    resultsDiv.appendChild(div);
                                });
                                resultsDiv.style.display = 'block';
                            } else {
                                resultsDiv.style.display = 'none';
                            }
                        });

                        // Hide results on click outside (blur)
                        document.addEventListener('click', function(e) {
                            if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
                                resultsDiv.style.display = 'none';
                            }
                        });
                    }
                }
                // --- End Autocomplete Logic ---

                const populate = (select, items, key, selectedValue) => {
                    select.innerHTML = '<option value="">' + (select.getAttribute('placeholder') ||
                        '{{ __('Select...') }}') + '</option>';
                    items.forEach(item => {
                        const val = item[key];
                        const option = document.createElement('option');
                        option.value = val;
                        option.textContent = val;
                        if (selectedValue && String(val) === String(selectedValue)) {
                            option.selected = true;
                        }
                        select.appendChild(option);
                    });

                    if (typeof refreshBasicSelectElement === 'function') {
                        refreshBasicSelectElement(select);
                    } else if (typeof $ !== 'undefined') {
                        $(select).trigger('change');
                    }
                };

                const updateDistricts = (pName, selectedDist = null) => {
                    // Always clear downstream first
                    if (subdistrictSelect) {
                        populate(subdistrictSelect, [], 'name_th');
                    }

                    if (!pName) {
                        if (districtSelect) populate(districtSelect, [], 'name_th');
                        return;
                    }

                    const province = thaiProvinceData.find(p => p.name_th === pName);
                    if (province && districtSelect) {
                        populate(districtSelect, province.districts, 'name_th', selectedDist);

                        // If selectedDist provided (Initial Load), chain to subdistrict
                        if (selectedDist && subdistrictSelect) {
                            updateSubdistricts(pName, selectedDist, subdistrictSelect.getAttribute(
                                'data-selected'));
                        }
                    } else if (districtSelect) {
                        populate(districtSelect, [], 'name_th');
                    }
                };

                const updateSubdistricts = (pName, dName, selectedSub = null) => {
                    if (!pName || !dName) {
                        if (subdistrictSelect) populate(subdistrictSelect, [], 'name_th');
                        return;
                    }

                    const province = thaiProvinceData.find(p => p.name_th === pName);
                    if (province) {
                        const district = province.districts.find(d => d.name_th === dName);
                        if (district && subdistrictSelect) {
                            populate(subdistrictSelect, district.sub_districts, 'name_th', selectedSub);

                            // Auto-fill zip if subdistrict selected (Initial Load or User Click)
                            if (selectedSub && zipcodeInput) {
                                const sub = district.sub_districts.find(s => s.name_th === selectedSub);
                                if (sub) zipcodeInput.value = sub.zip_code;
                            }
                        }
                    }
                };

                // Initial Populate: Province
                const selectedProvince = provinceSelect.getAttribute('data-selected');
                populate(provinceSelect, thaiProvinceData, 'name_th', selectedProvince);

                // Initial Load Logic (Manual Chain)
                if (selectedProvince) {
                    const selectedDistrict = districtSelect ? districtSelect.getAttribute('data-selected') :
                        null;
                    updateDistricts(selectedProvince, selectedDistrict);
                }

                // Event Listeners
                if (typeof $ !== 'undefined') {
                    // Use jQuery events to catch Select2 changes
                    $(provinceSelect).on('change', function() {
                        if (suppressAddressEvents) return;
                        updateDistricts($(this).val());
                        if (zipcodeInput) $(zipcodeInput).val('');
                    });

                    if (districtSelect) {
                        $(districtSelect).on('change', function() {
                            if (suppressAddressEvents) return;
                            const pName = $(provinceSelect).val();
                            const dName = $(this).val();
                            updateSubdistricts(pName, dName);
                            if (zipcodeInput) $(zipcodeInput).val('');
                        });
                    }

                    if (subdistrictSelect && zipcodeInput) {
                        $(subdistrictSelect).on('change', function() {
                            if (suppressAddressEvents) return;
                            const pName = $(provinceSelect).val();
                            const dName = $(districtSelect).val();
                            const sName = $(this).val();
                            const province = thaiProvinceData.find(p => p.name_th === pName);
                            if (province) {
                                const district = province.districts.find(d => d.name_th === dName);
                                if (district) {
                                    const sub = district.sub_districts.find(s => s.name_th === sName);
                                    if (sub) $(zipcodeInput).val(sub.zip_code);
                                }
                            }
                        });
                    }
                } else {
                    // Fallback to vanilla JS
                    provinceSelect.addEventListener('change', function() {
                        if (suppressAddressEvents) return;
                        updateDistricts(this.value);
                        if (zipcodeInput) zipcodeInput.value = '';
                    });

                    if (districtSelect) {
                        districtSelect.addEventListener('change', function() {
                            if (suppressAddressEvents) return;
                            const pName = provinceSelect.value;
                            const dName = this.value;
                            updateSubdistricts(pName, dName);
                            if (zipcodeInput) zipcodeInput.value = '';
                        });
                    }

                    if (subdistrictSelect && zipcodeInput) {
                        subdistrictSelect.addEventListener('change', function() {
                            if (suppressAddressEvents) return;
                            const pName = provinceSelect.value;
                            const dName = districtSelect.value;
                            const sName = this.value;
                            const province = thaiProvinceData.find(p => p.name_th === pName);
                            if (province) {
                                const district = province.districts.find(d => d.name_th === dName);
                                if (district) {
                                    const sub = district.sub_districts.find(s => s.name_th === sName);
                                    if (sub) zipcodeInput.value = sub.zip_code;
                                }
                            }
                        });
                    }
                }
            }
        });
    </script>
@endsection
