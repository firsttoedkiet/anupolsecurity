@extends('layouts.app')
@section('page-title')
    {{ __('ลายเซ็นของฉัน') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('ลายเซ็นของฉัน') }}</li>
@endsection
@section('content')
    <div class="mkt-page">
        <div class="row">
            <div class="col-lg-7">
                <div class="card mkt-card">
                    <div class="card-header">
                        <h5 class="mb-1 fw-bold"><i class="ti ti-writing-sign me-1 text-primary"></i> {{ __('ลายเซ็นของฉัน') }}</h5>
                        <div class="small text-muted">{{ __('เมื่อคุณส่งหรืออนุมัติเอกสาร เช่น ใบเสนอราคา สัญญา ใบขอซื้อ ใบสั่งซื้อ และใบเบิก ระบบจะใส่ลายเซ็นนี้ให้อัตโนมัติ มีเพียงคุณที่แก้หรือลบได้') }}</div>
                    </div>
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                        @endif

                        @if ($preview)
                            <div class="mb-4">
                                <div class="form-label fw-semibold">{{ __('ลายเซ็นปัจจุบัน') }}</div>
                                <img src="{{ $preview }}" alt="{{ __('ลายเซ็นปัจจุบัน') }}" class="border rounded bg-white p-2 d-block mb-2" style="max-height: 110px; max-width: 100%;">
                                <form method="POST" action="{{ route('profile.signature.destroy') }}">
                                    @csrf
                                    @method('DELETE')
                                    <a href="#" class="btn btn-sm btn-outline-danger confirm_dialog"
                                        data-dialog-title="{{ __('ลบลายเซ็นของคุณใช่หรือไม่') }}"
                                        data-dialog-text="{{ __('เอกสารที่อนุมัติไปแล้วจะไม่เปลี่ยน') }}">
                                        <i class="ti ti-trash me-1"></i>{{ __('ลบลายเซ็น') }}
                                    </a>
                                </form>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('profile.signature.update') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <div class="form-label fw-semibold">{{ __('วาดลายเซ็นใหม่') }}</div>
                                @include('partials.signature-pad-inline', ['roleKey' => 'mine', 'existingPath' => null])
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold" for="signature_file">{{ __('หรือเลือกไฟล์ PNG พื้นหลังโปร่งใส (ไม่เกิน 512 KB)') }}</label>
                                <input type="file" class="form-control" id="signature_file" name="signature_file" accept="image/png">
                            </div>
                            <button type="submit" class="btn btn-success"><i class="ti ti-device-floppy me-1"></i>{{ __('บันทึก') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
