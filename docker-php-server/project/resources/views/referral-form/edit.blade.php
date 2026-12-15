@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('แก้ไขใบส่งตัวพนักงาน') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('referral-form.index') }}">{{ __('ใบส่งตัวพนักงาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('แก้ไขใบส่งตัวพนักงาน') }} — {{ $form->document_no }}</h5>
                </div>
                <div class="card-body">
                    @if ($form->attachments->isEmpty() && trim((string) ($form->attachment_description ?? '')) !== '')
                        <div class="alert alert-warning small" role="alert">
                            {{ __('มีข้อความสิ่งที่ส่งมาด้วยแบบเดิมในระบบ โปรดคัดลอกไปกรอกเป็นแถวชื่อรายการ / จำนวน / หน่วยด้านล่าง แล้วบันทึก') }}
                        </div>
                    @endif
                    {{ Form::model($form, ['route' => ['referral-form.update', encrypt($form->id)], 'method' => 'PUT']) }}
                        @include('referral-form.partials.form-fields', ['defaultEmployees' => $defaultEmployees, 'defaultAttachments' => $defaultAttachments, 'defaultContacts' => $defaultContacts, 'clientOptions' => $clientOptions, 'employeeUserOptions' => $employeeUserOptions, 'contactUserOptions' => $contactUserOptions])
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                            <a href="{{ route('referral-form.show', encrypt($form->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
