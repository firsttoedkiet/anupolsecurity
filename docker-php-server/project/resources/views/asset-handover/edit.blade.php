@extends('layouts.app')
@section('page-title')
    {{ __('Edit') }} — {{ __('หนังสือส่งมอบทรัพย์สิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-handover.index') }}">{{ __('หนังสือส่งมอบทรัพย์สิน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($assetHandover->id); @endphp
    {{ Form::model($assetHandover, ['route' => ['asset-handover.update', $encId], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Edit') }} — {{ __('หนังสือส่งมอบทรัพย์สิน') }}</h5></div>
                <div class="card-body">
                    @include('asset-handover.partials.form-fields')
                </div>
                <div class="card-footer">
                    <a href="{{ route('asset-handover.show', $encId) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Update'), ['class' => 'btn btn-primary']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
