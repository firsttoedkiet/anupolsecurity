@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('สร้างใบส่งตัวพนักงาน') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('referral-form.index') }}">{{ __('ใบส่งตัวพนักงาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('สร้างใบส่งตัวพนักงาน') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'referral-form.store', 'method' => 'POST']) }}
                        @include('referral-form.partials.form-fields', ['defaultEmployees' => $defaultEmployees, 'defaultAttachments' => $defaultAttachments, 'defaultContacts' => $defaultContacts, 'clientOptions' => $clientOptions, 'employeeUserOptions' => $employeeUserOptions, 'contactUserOptions' => $contactUserOptions])
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                            <a href="{{ route('referral-form.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
