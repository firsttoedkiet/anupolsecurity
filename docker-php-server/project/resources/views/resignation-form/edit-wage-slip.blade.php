@extends('layouts.app')

@section('page-title')
    {{ __('แก้ไขใบนัดรับเงินค่าแรงงวดสุดท้าย') }} — {{ $form->form_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('resignation-form.index') }}">{{ __('ใบลาออก') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('resignation-form.show', encrypt($form->id)) }}">{{ $form->form_no }}</a></li>
        <li class="breadcrumb-item active">{{ __('แก้ไขใบนัดรับเงิน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('แก้ไขใบนัดรับเงินค่าแรงงวดสุดท้าย') }}</h5>
                    <p class="text-muted small mb-0 mt-1">{{ __('เชื่อมกับใบลาออก') }}: {{ $form->form_no }} — {{ $form->full_name }}</p>
                </div>
                <div class="card-body">
                    {{ Form::model($form, ['route' => ['resignation-form.update-wage-slip', encrypt($form->id)], 'method' => 'PUT']) }}
                        <div class="row">
                            @include('resignation-form.partials.form-fields-wage-slip', ['form' => $form, 'formId' => null, 'compact' => false])
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                            <a href="{{ route('resignation-form.show', encrypt($form->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    {{ Form::close() }}

                    @if (Gate::check('edit resignation form'))
                        <hr class="my-4">
                        <h6 class="mb-3">{{ __('ลายเซ็นผู้นัด') }}</h6>
                        <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องด้านล่าง แล้วกดบันทึกลายเซ็น') }}</p>
                        {{ Form::open(['method' => 'POST', 'route' => ['resignation-form.signatures', encrypt($form->id)]]) }}
                            @include('partials.signature-pad-inline', [
                                'roleKey' => 'appointment_officer',
                                'existingPath' => $form->appointment_officer_signature,
                            ])
                            <div class="mt-3">
                                {{ Form::submit(__('บันทึกลายเซ็น'), ['class' => 'btn btn-primary btn-sm']) }}
                            </div>
                        {{ Form::close() }}
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
