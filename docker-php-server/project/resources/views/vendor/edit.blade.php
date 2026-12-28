@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขข้อมูลผู้ขาย') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor.index') }}">{{ __('ข้อมูลผู้ขาย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('แก้ไข') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-xl-9">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('แก้ไขข้อมูลผู้ขาย: ') . $vendor->name }}</h5>
                </div>
                <form method="POST" action="{{ route('vendor.update', $vendor->id) }}">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="code" class="form-label">{{ __('รหัสผู้ขาย') }} <span class="text-danger">*</span></label>
                                <input type="text" id="code" name="code" value="{{ old('code', $vendor->code) }}" class="form-control @error('code') is-invalid @enderror" required maxlength="50">
                                @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-8">
                                <label for="name" class="form-label">{{ __('ชื่อผู้ขาย / บริษัท') }} <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" value="{{ old('name', $vendor->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="255">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="tax_id" class="form-label">{{ __('เลขประจำตัวผู้เสียภาษี') }}</label>
                                <input type="text" id="tax_id" name="tax_id" value="{{ old('tax_id', $vendor->tax_id) }}" class="form-control @error('tax_id') is-invalid @enderror" maxlength="20">
                                @error('tax_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="credit_terms" class="form-label">{{ __('เงื่อนไขเครดิต') }}</label>
                                <input type="text" id="credit_terms" name="credit_terms" value="{{ old('credit_terms', $vendor->credit_terms) }}" class="form-control @error('credit_terms') is-invalid @enderror" maxlength="100">
                                @error('credit_terms') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">{{ __('เบอร์โทรศัพท์') }}</label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone', $vendor->phone) }}" class="form-control @error('phone') is-invalid @enderror" maxlength="50">
                                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">{{ __('อีเมล') }}</label>
                                <input type="email" id="email" name="email" value="{{ old('email', $vendor->email) }}" class="form-control @error('email') is-invalid @enderror" maxlength="255">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">{{ __('ที่อยู่') }}</label>
                                <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $vendor->address) }}</textarea>
                                @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $vendor->is_active))>
                                    <label class="form-check-label" for="is_active">{{ __('เปิดใช้งานผู้ขายนี้') }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('vendor.show', $vendor->id) }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        <button type="submit" class="btn btn-secondary">{{ __('อัปเดต') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
