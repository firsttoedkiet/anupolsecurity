@extends('layouts.app')

@section('page-title')
    {{ __('สร้างใบตกลงอัตราค่าจ้าง') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.wage-rates.index') }}">{{ __('ใบตกลงอัตราค่าจ้าง') }}</a></li>
    <li class="breadcrumb-item active">{{ __('สร้างใหม่') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ __('ข้อมูลใบตกลงอัตราค่าจ้าง') }}</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('marketing.wage-rates.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="client_id">{{ __('ลูกค้า') }}</label>
                        <select name="client_id" id="client_id" class="form-control basic-select">
                            <option value="">-- {{ __('เลือกลูกค้า') }} --</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" {{ (string) old('client_id', $prefill['client_id'] ?? '') === (string) $client->id ? 'selected' : '' }}>
                                    {{ optional($client->users)->name ?? (__('Client') . ' #' . $client->id) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="client_location_id">{{ __('หน่วยงาน') }}</label>
                        <select name="client_location_id" id="client_location_id" class="form-control basic-select">
                            <option value="">-- {{ __('เลือกหน่วยงาน') }} --</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" {{ (string) old('client_location_id', $prefill['client_location_id'] ?? '') === (string) $loc->id ? 'selected' : '' }}>
                                    {{ $loc->site_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="quotation_id">{{ __('ใบเสนอราคาอ้างอิง') }}</label>
                        <select name="quotation_id" id="quotation_id" class="form-control basic-select">
                            <option value="">-- {{ __('ไม่ระบุ') }} --</option>
                            @foreach ($quotations as $qt)
                                <option value="{{ $qt->id }}" {{ (string) old('quotation_id', $prefill['quotation_id'] ?? '') === (string) $qt->id ? 'selected' : '' }}>
                                    {{ $qt->quotation_prefix_id }} — {{ $qt->customer_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="site_survey_info_id">{{ __('ใบสำรวจหน้างาน') }}</label>
                        <select name="site_survey_info_id" id="site_survey_info_id" class="form-control basic-select">
                            <option value="">-- {{ __('ไม่ระบุ') }} --</option>
                            @foreach ($surveys as $sv)
                                <option value="{{ $sv->id }}" {{ (string) old('site_survey_info_id', $prefill['site_survey_info_id'] ?? '') === (string) $sv->id ? 'selected' : '' }}>
                                    #{{ $sv->id }} — {{ $sv->site_name ?? $sv->company_name ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="security_employment_contract_id">{{ __('สัญญาว่าจ้าง') }}</label>
                        <select name="security_employment_contract_id" id="security_employment_contract_id" class="form-control basic-select">
                            <option value="">-- {{ __('ยังไม่มีสัญญา (ร่างก่อนทำสัญญา)') }} --</option>
                            @foreach ($contracts as $c)
                                <option value="{{ $c->id }}" {{ (string) old('security_employment_contract_id', $prefill['security_employment_contract_id'] ?? '') === (string) $c->id ? 'selected' : '' }}>
                                    {{ $c->contract_no }} — {{ $c->employer_company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="headcount">{{ __('จำนวนกำลังพล (คน)') }} <span class="text-danger">*</span></label>
                        <input type="number" name="headcount" id="headcount" min="1" value="{{ old('headcount', 1) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="monthly_rate_per_guard">{{ __('อัตราต่อคน/เดือน (บาท)') }} <span class="text-danger">*</span></label>
                        <input data-money-input type="number" name="monthly_rate_per_guard" id="monthly_rate_per_guard" step="0.01" min="0" value="{{ old('monthly_rate_per_guard', 0) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="shift_info">{{ __('ข้อมูลผลัดงาน') }}</label>
                        <input type="text" name="shift_info" id="shift_info" value="{{ old('shift_info') }}" class="form-control" placeholder="{{ __('เช่น กลางวัน 12 ชม. / กลางคืน 12 ชม.') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="effective_date">{{ __('วันที่มีผลบังคับใช้') }}</label>
                        <input type="date" name="effective_date" id="effective_date" value="{{ old('effective_date') }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="notes">{{ __('หมายเหตุ') }}</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                    <a href="{{ route('marketing.wage-rates.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
