@extends('layouts.app')
@section('page-title')
    {{ __('Edit') }} — {{ __('หนังสือยืนยันการว่าจ้าง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('employment-confirmation.index') }}">{{ __('หนังสือยืนยันการว่าจ้าง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($employmentConfirmation->id); @endphp
    {{ Form::model($employmentConfirmation, ['route' => ['employment-confirmation.update', $encId], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Edit') }} — {{ __('หนังสือยืนยันการว่าจ้าง') }}</h5></div>
                <div class="card-body">
                    @include('employment-confirmation.partials.form-fields')
                </div>
                <div class="card-footer">
                    <a href="{{ route('employment-confirmation.show', $encId) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Update'), ['class' => 'btn btn-primary']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
