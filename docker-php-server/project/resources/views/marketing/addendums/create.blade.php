@extends('layouts.app')

@section('page-title')
    {{ __('สร้างบันทึกแนบท้ายสัญญา') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.addendums.index') }}">{{ __('บันทึกแนบท้ายสัญญา') }}</a></li>
    <li class="breadcrumb-item active">{{ __('สร้างใหม่') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ __('รายละเอียดการปรับเพิ่ม/ลดกำลังพล') }}</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('marketing.addendums.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="security_employment_contract_id">{{ __('สัญญาว่าจ้าง') }} <span class="text-danger">*</span></label>
                        <select name="security_employment_contract_id" id="security_employment_contract_id" class="form-control basic-select" required>
                            <option value="">-- {{ __('เลือกสัญญา') }} --</option>
                            @foreach ($contracts as $c)
                                <option value="{{ $c->id }}" {{ (string) old('security_employment_contract_id', $selectedContractId ?? '') === (string) $c->id ? 'selected' : '' }}>
                                    {{ $c->contract_no }} — {{ $c->employer_company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="effective_date">{{ __('วันที่มีผลบังคับใช้') }} <span class="text-danger">*</span></label>
                        <input type="date" name="effective_date" id="effective_date" value="{{ old('effective_date', now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="headcount_delta">{{ __('จำนวนกำลังพลที่เพิ่ม/ลด') }} <span class="text-danger">*</span></label>
                        <input type="number" name="headcount_delta" id="headcount_delta" value="{{ old('headcount_delta', 1) }}" class="form-control" required>
                        <small class="text-muted">{{ __('ใส่ค่าบวก (+) เมื่อเพิ่ม หรือค่าลบ (-) เมื่อลด') }}</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="monthly_rate_delta">{{ __('ยอดเงินต่อเดือนที่เพิ่ม/ลด (บาท)') }} <span class="text-danger">*</span></label>
                        <input data-money-input type="number" name="monthly_rate_delta" id="monthly_rate_delta" step="0.01" value="{{ old('monthly_rate_delta', 0) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('โหมดคำนวณวางบิลค่าเริ่มต้น') }}</label>
                        <input type="text" class="form-control" value="{{ __(\Illuminate\Support\Str::headline($billingMode)) }}" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="reason">{{ __('เหตุผลการปรับ') }}</label>
                        <textarea name="reason" id="reason" rows="3" class="form-control">{{ old('reason') }}</textarea>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                    <a href="{{ route('marketing.addendums.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection
