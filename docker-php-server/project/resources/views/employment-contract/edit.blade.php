@extends('layouts.app')
@include('partials.flatpickr-dmy-form-assets')
@section('page-title')
    {{ __('แก้ไขสัญญาว่าจ้างรักษาความปลอดภัย') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('security-employment-contract.index') }}">{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('แก้ไข') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($contract, ['route' => ['security-employment-contract.update', encrypt($contract->id)], 'method' => 'put', 'id' => 'security-employment-contract-form']) }}
    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="ti ti-edit me-1"></i> {{ __('แก้ไขสัญญา') }}</h5>
                    <span class="badge bg-{{ $contract->status === 'published' ? 'success' : 'secondary' }}">
                        {{ $contract->status === 'published' ? __('เผยแพร่') : __('ร่าง') }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border mb-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="ti ti-info-circle text-primary"></i>
                            <span>{{ __('เลขที่สัญญา') }}: <strong>{{ $contract->contract_no }}</strong></span>
                        </div>
                        @if (!empty($contract->quotation_id))
                            <span class="badge bg-light-primary text-primary border">
                                <i class="ti ti-file-invoice me-1"></i>{{ __('ดึงข้อมูลจากใบเสนอราคา') }}: {{ optional($contract->quotation)->quotation_prefix_id ?: ('#' . $contract->quotation_id) }} ({{ __('แก้ไขรายละเอียดได้ทั้งหมด') }})
                            </span>
                        @endif
                    </div>
                    @include('employment-contract.form')
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3 sticky-top" style="top: 80px; z-index: 10;">
                <div class="card-header"><h5 class="mb-0"><i class="ti ti-settings me-1"></i> {{ __('ตั้งค่าและบันทึก') }}</h5></div>
                <div class="card-body">
                    <div class="form-group mb-3">
                        {{ Form::label('liability_cap_amount', __('วงเงินรับผิดสูงสุด ข้อ 3.7 (บาท)'), ['class' => 'form-label']) }}
                        {{ Form::number('liability_cap_amount', null, ['class' => 'form-control', 'step' => '0.01', 'min' => 0]) }}
                    </div>
                    <div class="form-group mb-3">
                        @if ($contract->canBePublished())
                        {{ Form::label('status', __('สถานะ'), ['class' => 'form-label']) }}
                        {{ Form::select('status', ['draft' => __('ร่าง'), 'published' => __('เผยแพร่')], null, ['class' => 'form-control form-select', 'required' => true]) }}
                        @can('create invoice-new')
                            <small class="text-muted d-block mt-1">{{ __('ระบบจะสร้างใบวางบิล / แจ้งหนี้ (invoice-new) อัตโนมัติเมื่อบันทึกเป็นสถานะเผยแพร่เท่านั้น (ถ้ายังไม่มีใบที่ผูกกับสัญญานี้)') }}</small>
                        @endcan
                        @else
                        <div class="form-label">{{ __('สถานะ') }}</div>
                        <input type="hidden" name="status" value="draft">
                        <div><span class="badge bg-secondary">{{ __('ร่าง') }}</span></div>
                        <small class="text-muted d-block mt-1">{{ __('สัญญาจะเผยแพร่เองเมื่อผู้บริหารอนุมัติและบันทึกว่าลูกค้าลงนามแล้ว') }}</small>
                        @endif
                    </div>
                    <div class="form-group mb-3">
                        {{ Form::label('invoice_note', __('เงื่อนไขเพิ่มเติม / หมายเหตุสัญญาและใบวางบิล (ถ้ามี)'), ['class' => 'form-label']) }}
                        {{ Form::textarea('invoice_note', old('invoice_note', $contract->invoice_note), ['class' => 'form-control', 'rows' => 3, 'maxlength' => 2000, 'placeholder' => __('ระบุเงื่อนไขการให้บริการหรือหมายเหตุเพิ่มเติม (จะแสดงบนใบวางบิลที่สร้างอัตโนมัติด้วย)')]) }}
                        <small class="text-muted">{{ __('ไม่เกิน 2,000 ตัวอักษร') }}</small>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('security-employment-contract.show', encrypt($contract->id)) }}" class="btn btn-outline-secondary">
                        <i class="ti ti-x me-1"></i>{{ __('ยกเลิก') }}
                    </a>
                    <button type="submit" class="btn btn-success flex-fill">
                        <i class="ti ti-device-floppy me-1"></i>{{ __('บันทึก') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @include('employment-contract.partials.equipment-items')
    <div class="card mt-2 mb-3">
        <div class="card-body d-flex justify-content-end align-items-center gap-2 py-3">
            <a href="{{ route('security-employment-contract.show', encrypt($contract->id)) }}" class="btn btn-outline-secondary">
                <i class="ti ti-x me-1"></i>{{ __('ยกเลิก') }}
            </a>
            <button type="submit" class="btn btn-success px-4">
                <i class="ti ti-device-floppy me-1"></i>{{ __('บันทึก') }}
            </button>
        </div>
    </div>
    {{ Form::close() }}
@endsection
