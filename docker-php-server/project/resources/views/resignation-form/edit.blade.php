@extends('layouts.app')

@section('page-title')
    {{ __('แก้ไขใบลาออก') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('resignation-form.index') }}">{{ __('ใบลาออก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('แก้ไขใบลาออก') }} — {{ $form->form_no }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($form, ['route' => ['resignation-form.update', encrypt($form->id)], 'method' => 'PUT', 'id' => 'resignation-update-form']) }}
                        @include('resignation-form.partials.form-fields', ['omitApprovalFields' => true])
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                            <a href="{{ route('resignation-form.show', encrypt($form->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    {{ Form::close() }}
                </div>
            </div>

            @if (Gate::check('edit resignation form'))
            <div class="card mt-3 border">
                <div class="card-header py-2">
                    <h6 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h6>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องที่ต้องการ แล้วกดบันทึกลายเซ็น — ข้อมูลวันที่/ฝ่ายต่างๆ อยู่ใต้แต่ละช่อง ใช้ปุ่มบันทึกด้านบนเพื่อบันทึกข้อมูลใบ') }}</p>
                    {{ Form::open(['method' => 'POST', 'route' => ['resignation-form.signatures', encrypt($form->id)], 'id' => 'resignation-form-sig-form']) }}
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-4">
                            <label class="form-label small">{{ __('ผู้ขอลาออก') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'applicant', 'existingPath' => $form->applicant_signature])
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <label class="form-label small">{{ __('ฝ่ายปฏิบัติการ (ลงชื่อ)') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'operations_staff', 'existingPath' => $form->operations_staff_signature])
                            <div class="mt-2 pt-2 border-top">
                                @include('resignation-form.partials.form-fields-approval', ['section' => 'operations_staff', 'formId' => 'resignation-update-form'])
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <label class="form-label small">{{ __('หน.ศูนย์ประสานงานฯ/ผจก.ฝ่ายปฏิบัติการ') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'operations_manager', 'existingPath' => $form->operations_manager_signature])
                            <div class="mt-2 pt-2 border-top">
                                @include('resignation-form.partials.form-fields-approval', ['section' => 'operations_manager', 'formId' => 'resignation-update-form'])
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-12">
                            <label class="form-label small">{{ __('ผช./ผจก.ฝ่ายทรัพยากรมนุษย์') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'hr', 'existingPath' => $form->hr_signature])
                            <div class="mt-2 pt-2 border-top">
                                @include('resignation-form.partials.form-fields-approval', ['section' => 'hr', 'formId' => 'resignation-update-form'])
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-6">
                            <label class="form-label small">{{ __('ฝ่ายการเงิน') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'finance', 'existingPath' => $form->finance_signature])
                            <div class="mt-2 pt-2 border-top">
                                @include('resignation-form.partials.form-fields-approval', ['section' => 'finance', 'formId' => 'resignation-update-form'])
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-6">
                            <label class="form-label small">{{ __('กรรมการผู้จัดการ/ผู้รับมอบอำนาจ') }}</label>
                            @include('partials.signature-pad-inline', ['roleKey' => 'managing_director', 'existingPath' => $form->managing_director_signature])
                            <div class="mt-2 pt-2 border-top">
                                @include('resignation-form.partials.form-fields-approval', ['section' => 'md', 'formId' => 'resignation-update-form'])
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        {{ Form::submit(__('บันทึกลายเซ็น'), ['class' => 'btn btn-primary btn-sm']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
            @endif
        </div>
    </div>
@endsection
