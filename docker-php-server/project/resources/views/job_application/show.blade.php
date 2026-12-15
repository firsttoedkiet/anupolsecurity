@extends('layouts.app')

@section('page-title')
    {{ __('Job Application Detail') }}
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
            <a href="#">{{ __('Detail') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $formatPhone = function ($phone) {
            if (!$phone) {
                return '-';
            }
            $phone = preg_replace('/\D/', '', $phone);
            if (strlen($phone) == 10) {
                return preg_replace('/(\d{3})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }
            if (strlen($phone) == 9) {
                return preg_replace('/(\d{2})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }
            return $phone;
        };
    @endphp
    <!-- ส่วนหัวบริษัท -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card bg-white">
                <div class="card-body p-4">
                    @include('job_application.partials.application-letterhead')
                </div>
            </div>
        </div>
    </div>

    <!-- Section 1: ข้อมูลตำแหน่งงาน -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5>{{ __('Application Details') }} - {{ $application->application_number }}</h5>
                        </div>
                        <div class="col-auto">
                            @can('edit job application')
                                <a href="{{ route('job-application.edit', $application->id) }}"
                                    class="btn btn-sm btn-secondary">
                                    <i class="ti ti-edit me-1"></i> {{ __('Edit') }}
                                </a>
                            @endcan
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <h5 class="mb-3 text-primary">1. {{ __('Job Position Information') }}</h5>
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Application Number') }}</label>
                            <p class="mb-0 fw-bold">{{ $application->application_number }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Application Date') }}</label>
                            <p class="mb-0">
                                {{ $application->application_date ? dateFormatWithEra($application->application_date) : '-' }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Position') }}</label>
                            <p class="mb-0 fw-bold">
                                {{ $guardTypes[$application->position] ?? ($application->position ?? '-') }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Expected Salary') }}</label>
                            <p class="mb-0">
                                {{ $application->expected_salary ? number_format($application->expected_salary, 2) . ' ' . __('THB/Month') : '-' }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Available Start Date') }}</label>
                            <p class="mb-0">
                                {{ $application->available_start_date ? dateFormatWithEra($application->available_start_date) : '-' }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Status') }}</label>
                            <p class="mb-0">
                                @php
                                    $statusClass = [
                                        'pending' => 'badge bg-warning',
                                        'reviewing' => 'badge bg-info',
                                        'interview' => 'badge bg-primary',
                                        'accepted' => 'badge bg-success',
                                        'rejected' => 'badge bg-danger',
                                    ];
                                @endphp
                                <span class="{{ $statusClass[$application->status] ?? 'badge bg-secondary' }}">
                                    {{ \App\Models\JobApplication::getStatusOptions()[$application->status] ?? $application->status }}
                                </span>
                            </p>
                        </div>
                        <div class="col-md-12 mb-2 mt-2">
                            <h6 class="text-muted">{{ __('Preferred Work Location') }}</h6>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('District') }}</label>
                            <p class="mb-0">{{ $application->preferred_location_district ?? '-' }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Province') }}</label>
                            <p class="mb-0">{{ $application->preferred_location_province ?? '-' }}</p>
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
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('First Name') }}</label>
                            <p class="mb-0 fw-bold">
                                {{ $application->first_name ?? ($application->applicant_name ?? '-') }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Last Name') }}</label>
                            <p class="mb-0 fw-bold">{{ $application->last_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Nickname') }}</label>
                            <p class="mb-0">{{ $application->nickname ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Age') }}</label>
                            <p class="mb-0">{{ $application->age ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Date of Birth') }}</label>
                            <p class="mb-0">
                                {{ $application->date_of_birth ? dateFormatWithEra($application->date_of_birth) : '-' }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Gender') }}</label>
                            <p class="mb-0">
                                {{ $application->gender ? \App\Models\JobApplication::getGenderOptions()[$application->gender] : '-' }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Nationality') }}</label>
                            <p class="mb-0">{{ $application->nationality ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Religion') }}</label>
                            <p class="mb-0">{{ $application->religion ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('ID Card Number') }}</label>
                            <p class="mb-0">{{ $application->id_card_number ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('ID Card Issued Place') }}</label>
                            <p class="mb-0">{{ $application->id_card_issued_place ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('Photo') }}</label>
                            <div class="mt-1">
                                @if ($application->photo)
                                    <a href="{{ Storage::url($application->photo) }}" target="_blank"
                                        onclick="event.preventDefault(); openPhotoPreview('{{ Storage::url($application->photo) }}');">
                                        <i class="ti ti-eye me-1 f-15"></i>{{ __('View Photo') }}
                                    </a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('ID Card Issued Date') }}</label>
                            <p class="mb-0">
                                {{ $application->id_card_issued_date ? dateFormatWithEra($application->id_card_issued_date) : '-' }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('ID Card Expiry Date') }}</label>
                            <p class="mb-0">
                                {{ $application->id_card_expiry_date ? dateFormatWithEra($application->id_card_expiry_date) : '-' }}
                            </p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Email') }}</label>
                            <p class="mb-0">{{ $application->email }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Phone Number') }}</label>
                            <p class="mb-0">{{ $formatPhone($application->phone_number) }}</p>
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
                        <div class="col-md-2 mb-3">
                            <label class="form-label text-muted">{{ __('House Number') }}</label>
                            <p class="mb-0">{{ $application->registered_house_number ?? '-' }}</p>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label text-muted">{{ __('Moo') }}</label>
                            <p class="mb-0">{{ $application->registered_moo ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('Road/Soi') }}</label>
                            <p class="mb-0">{{ $application->registered_road ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('Subdistrict') }}</label>
                            <p class="mb-0">{{ $application->registered_subdistrict ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('District') }}</label>
                            <p class="mb-0">{{ $application->registered_district ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Province') }}</label>
                            <p class="mb-0">{{ $application->registered_province ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Country') }}</label>
                            <p class="mb-0">{{ $application->registered_country ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Zip Code') }}</label>
                            <p class="mb-0">{{ $application->registered_zip_code ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label text-muted">{{ __('Phone Number') }}</label>
                            <p class="mb-0">{{ $formatPhone($application->registered_phone) }}</p>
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
                    <h6 class="mb-3 text-muted">{{ __('Father') }}</h6>
                    <div class="row mb-3">
                        <div class="col-md-3 mb-2">
                            <label class="form-label text-muted small">{{ __('First Name') }}</label>
                            <p class="mb-0">{{ $application->father_first_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label text-muted small">{{ __('Last Name') }}</label>
                            <p class="mb-0">{{ $application->father_last_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label text-muted small">{{ __('Address') }}</label>
                            <p class="mb-0">{{ $application->father_address ?? '-' }}</p>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label text-muted small">{{ __('Phone') }}</label>
                            <p class="mb-0">{{ $formatPhone($application->father_phone) }}</p>
                        </div>
                    </div>

                    <h6 class="mb-3 text-muted">{{ __('Mother') }}</h6>
                    <div class="row mb-3">
                        <div class="col-md-3 mb-2">
                            <label class="form-label text-muted small">{{ __('First Name') }}</label>
                            <p class="mb-0">{{ $application->mother_first_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label text-muted small">{{ __('Last Name') }}</label>
                            <p class="mb-0">{{ $application->mother_last_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label text-muted small">{{ __('Address') }}</label>
                            <p class="mb-0">{{ $application->mother_address ?? '-' }}</p>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label text-muted small">{{ __('Phone') }}</label>
                            <p class="mb-0">{{ $formatPhone($application->mother_phone) }}</p>
                        </div>
                    </div>

                    @if ($application->spouse_first_name || $application->spouse_last_name)
                        <h6 class="mb-3 text-muted">{{ __('Spouse') }}</h6>
                        <div class="row">
                            <div class="col-md-2 mb-2">
                                <label class="form-label text-muted small">{{ __('Title') }}</label>
                                <p class="mb-0">
                                    {{ $application->spouse_title ? \App\Models\JobApplication::getSpouseTitleOptions()[$application->spouse_title] ?? $application->spouse_title : '-' }}
                                </p>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label text-muted small">{{ __('First Name') }}</label>
                                <p class="mb-0">{{ $application->spouse_first_name ?? '-' }}</p>
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="form-label text-muted small">{{ __('Last Name') }}</label>
                                <p class="mb-0">{{ $application->spouse_last_name ?? '-' }}</p>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label text-muted small">{{ __('Address') }}</label>
                                <p class="mb-0">{{ $application->spouse_address ?? '-' }}</p>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="form-label text-muted small">{{ __('Phone') }}</label>
                                <p class="mb-0">{{ $formatPhone($application->spouse_phone) }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Section 5: บุคคลติดต่อกรณีฉุกเฉิน & Section 6: สถานภาพส่วนบุคคล -->
    <div class="row mt-3">
        <!-- Section 5 -->
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h5>5. {{ __('Emergency Contact (Non-family)') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('First Name') }}</label>
                            <p class="mb-0 fw-bold">{{ $application->emergency_contact_first_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Last Name') }}</label>
                            <p class="mb-0 fw-bold">{{ $application->emergency_contact_last_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label text-muted">{{ __('Address') }}</label>
                            <p class="mb-0">{{ $application->emergency_contact_address ?? '-' }}</p>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label text-muted">{{ __('Phone') }}</label>
                            <p class="mb-0">{{ $formatPhone($application->emergency_contact_phone) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 6 -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5>6. {{ __('Personal Status') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Marital Status') }}</label>
                            <p class="mb-0">
                                @if ($application->marital_status)
                                    @if ($application->marital_status == 'other' && $application->marital_status_other)
                                        {{ $application->marital_status_other }}
                                    @else
                                        {{ \App\Models\JobApplication::getMaritalStatusOptions()[$application->marital_status] ?? $application->marital_status }}
                                    @endif
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Military Status') }}</label>
                            <p class="mb-0">
                                @if ($application->military_status)
                                    {{ \App\Models\JobApplication::getMilitaryStatusOptions()[$application->military_status] ?? $application->military_status }}
                                    @if ($application->military_status == 'not_completed' && $application->military_reason)
                                        <br><small class="text-muted">{{ $application->military_reason }}</small>
                                    @endif
                                @else
                                    -
                                @endif
                            </p>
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
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('Highest Education Level') }}</label>
                            <p class="mb-0">
                                {{ $application->education_level ? \App\Models\JobApplication::getEducationLevelOptions()[$application->education_level] : '-' }}
                            </p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('Institution') }}</label>
                            <p class="mb-0">{{ $application->education_institution ?? '-' }}</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label text-muted">{{ __('Graduation Year (B.E.)') }}</label>
                            <p class="mb-0">{{ $application->education_graduation_year ?? '-' }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('District') }}</label>
                            <p class="mb-0">{{ $application->education_district ?? '-' }}</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Province') }}</label>
                            <p class="mb-0">{{ $application->education_province ?? '-' }}</p>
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
                    <h5>8. {{ __('Work Experience') }}</h5>
                </div>
                <div class="card-body">
                    @if (
                        $application->work_experiences &&
                            is_array($application->work_experiences) &&
                            count($application->work_experiences) > 0)
                        @foreach ($application->work_experiences as $index => $experience)
                            <div class="border p-3 mb-3 rounded bg-light">
                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <label class="form-label text-muted small">{{ __('Company Name') }}</label>
                                        <p class="mb-0 fw-bold">{{ $experience['company_name'] ?? '-' }}</p>
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <label class="form-label text-muted small">{{ __('Position') }}</label>
                                        <p class="mb-0">{{ $experience['position'] ?? '-' }}</p>
                                    </div>
                                    <div class="col-md-5 mb-2">
                                        <label
                                            class="form-label text-muted small">{{ __('Duration (Year/Month/Day)') }}</label>
                                        <p class="mb-0">{{ $experience['duration'] ?? '-' }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-muted">-</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Section 9: การเดินทางและใบอนุญาต & Section 10: สุขภาพและพฤติกรรม -->
    <div class="row mt-3">
        <!-- Section 9 -->
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h5>9. {{ __('Transportation and License') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Vehicle Type') }}</label>
                            <p class="mb-0">
                                @if ($application->vehicle_type)
                                    @if ($application->vehicle_type == 'other' && $application->vehicle_type_other)
                                        {{ $application->vehicle_type_other }}
                                    @else
                                        {{ \App\Models\JobApplication::getVehicleTypeOptions()[$application->vehicle_type] ?? $application->vehicle_type }}
                                    @endif
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Driving License Type') }}</label>
                            <p class="mb-0">
                                @if ($application->driving_license_type)
                                    @if ($application->driving_license_type == 'other' && $application->driving_license_type_other)
                                        {{ $application->driving_license_type_other }}
                                    @else
                                        {{ \App\Models\JobApplication::getDrivingLicenseTypeOptions()[$application->driving_license_type] ?? $application->driving_license_type }}
                                    @endif
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 10 -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5>10. {{ __('Health and Behavior') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Chronic Disease') }}</label>
                            <p class="mb-0">
                                @if ($application->chronic_disease)
                                    {{ \App\Models\JobApplication::getChronicDiseaseOptions()[$application->chronic_disease] ?? $application->chronic_disease }}
                                    @if ($application->chronic_disease == 'yes' && $application->chronic_disease_detail)
                                        <br><small class="text-muted"
                                            style="white-space: pre-line;">{{ $application->chronic_disease_detail }}</small>
                                    @endif
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Drug Use') }}</label>
                            <p class="mb-0">
                                @if ($application->drug_use)
                                    {{ \App\Models\JobApplication::getDrugUseOptions()[$application->drug_use] ?? $application->drug_use }}
                                    @if ($application->drug_use == 'yes' && $application->drug_use_detail)
                                        <br><small class="text-muted"
                                            style="white-space: pre-line;">{{ $application->drug_use_detail }}</small>
                                    @endif
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Alcohol Consumption') }}</label>
                            <p class="mb-0">
                                {{ $application->alcohol_consumption ? \App\Models\JobApplication::getAlcoholConsumptionOptions()[$application->alcohol_consumption] ?? $application->alcohol_consumption : '-' }}
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Smoking') }}</label>
                            <p class="mb-0">
                                @if ($application->smoking)
                                    {{ \App\Models\JobApplication::getSmokingOptions()[$application->smoking] ?? $application->smoking }}
                                    @if ($application->smoking == 'yes' && $application->smoking_detail)
                                        <br><small class="text-muted">{{ $application->smoking_detail }}</small>
                                    @endif
                                @else
                                    -
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 11: ประวัติอาชญากรรม & Section 12: ประกันสังคม -->
    <div class="row mt-3">
        <!-- Section 11 -->
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <h5>11. {{ __('Criminal Record') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label text-muted">{{ __('Have you ever been convicted?') }}</label>
                            <p class="mb-0 fw-bold">
                                {{ $application->criminal_record ? \App\Models\JobApplication::getCriminalRecordOptions()[$application->criminal_record] ?? $application->criminal_record : '-' }}
                            </p>
                        </div>
                        @if ($application->criminal_record == 'yes' && $application->criminal_details)
                            <div class="col-md-12 mb-3">
                                <label class="form-label text-muted">{{ __('Case Details and Result') }}</label>
                                <p class="mb-0" style="white-space: pre-line;">
                                    {{ $application->criminal_details }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 12 -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5>12. {{ __('Social Security') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label
                                class="form-label text-muted"><strong>{{ __('Have Social Security?') }}</strong></label>
                            <p class="mb-0">
                                {{ $application->social_security ? \App\Models\JobApplication::getSocialSecurityOptions()[$application->social_security] ?? $application->social_security : '-' }}
                            </p>
                        </div>

                        @if ($application->social_security == 'yes')
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">{{ __('Hospital (with social security)') }}</label>
                                <p class="mb-0">{{ $application->social_security_hospital ?? '-' }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">{{ __('Expiry Date') }}</label>
                                <p class="mb-0">
                                    {{ $application->social_security_expiry_date ? dateFormatWithEra($application->social_security_expiry_date) : '-' }}
                                </p>
                            </div>
                        @elseif($application->social_security == 'no')
                            <div class="col-md-12 mb-2">
                                <label
                                    class="form-label text-muted"><strong>{{ __('Preferred Hospitals (without social security)') }}</strong></label>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">{{ __('Hospital 1') }}</label>
                                <p class="mb-0">{{ $application->social_security_hospital_1 ?? '-' }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">{{ __('Hospital 2') }}</label>
                                <p class="mb-0">{{ $application->social_security_hospital_2 ?? '-' }}</p>
                            </div>
                        @endif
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
                    <h5>13. {{ __('Application Channel') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted">{{ __('Channel') }}</label>
                            <p class="mb-0 fw-bold">
                                {{ $application->application_channel ? \App\Models\JobApplication::getApplicationChannelOptions()[$application->application_channel] ?? $application->application_channel : '-' }}
                            </p>
                        </div>
                        @if ($application->application_channel == 'other' && $application->application_channel_other)
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted">{{ __('Other (Specify)') }}</label>
                                <p class="mb-0">{{ $application->application_channel_other }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 14: เอกสารแนบอื่นๆ -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>14. {{ __('Other Documents') }}</h5>
                </div>
                <div class="card-body">
                    @if (
                        !empty($application->other_documents) &&
                            is_array($application->other_documents) &&
                            count($application->other_documents) > 0)
                        <div class="list-group">
                            @foreach ($application->other_documents as $doc)
                                <a href="{{ Storage::url($doc['path']) }}" target="_blank"
                                    class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between align-items-center">
                                        <h6 class="mb-1"><i
                                                class="ti ti-file me-2"></i>{{ $doc['name'] ?? 'Document' }}</h6>
                                        <small class="text-muted">{{ __('Click to view') }}</small>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted">-</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 text-center mb-3 mb-md-0">
                            <p class="small text-muted mb-1">{{ __('ผู้รับสมัคร') }}</p>
                            @if ($application->sign_recruiter && \Illuminate\Support\Facades\Storage::disk('public')->exists($application->sign_recruiter))
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($application->sign_recruiter) }}" alt="" class="img-fluid border rounded bg-white p-1" style="max-height: 96px; object-fit: contain;">
                            @else
                                <p class="text-muted mb-0">—</p>
                            @endif
                        </div>
                        <div class="col-md-6 text-center">
                            <p class="small text-muted mb-1">{{ __('ผู้สมัคร') }}</p>
                            @if ($application->sign_applicant && \Illuminate\Support\Facades\Storage::disk('public')->exists($application->sign_applicant))
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($application->sign_applicant) }}" alt="" class="img-fluid border rounded bg-white p-1" style="max-height: 96px; object-fit: contain;">
                            @else
                                <p class="text-muted mb-0">—</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Back Button -->
    <div class="row mt-3">
        <div class="col-12 text-end">
            <a href="{{ route('job-application.index') }}" class="btn btn-secondary">
                <i class="ti ti-arrow-left me-1"></i>{{ __('Back') }}
            </a>
        </div>
        <div class="col-12">
            <br>
        </div>
    </div>

    <script>
        // Open photo preview in modal
        function openPhotoPreview(imgSrc) {
            if (imgSrc) {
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
                                <img src="${imgSrc}" alt="Photo Preview" class="img-fluid">
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
                const bsModal = new bootstrap.Modal(modal);
                bsModal.show();
                modal.addEventListener('hidden.bs.modal', function() {
                    document.body.removeChild(modal);
                });
            }
        }
    </script>
@endsection
