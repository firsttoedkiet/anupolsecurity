@extends('layouts.app')

@section('page-title')
    {{ __('Edit') }} — {{ __('ลูกค้าขอใบเสนอราคา') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('website-quote-request.index') }}">{{ __('ลูกค้าขอใบเสนอราคา') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }} #{{ $quoteRequest->id }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($quoteRequest, ['route' => ['website-quote-request.update', $quoteRequest->id], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('ลูกค้าขอใบเสนอราคา') }} #{{ $quoteRequest->id }}</h5>
                </div>
                <div class="card-body">
                    @include('website-quote-requests.partials._form', ['quoteRequest' => $quoteRequest])
                </div>
                <div class="card-footer d-flex justify-content-end align-items-center gap-2">
                    <a href="{{ route('website-quote-request.index') }}" class="btn btn-outline-secondary">
                        <i class="ti ti-x me-1"></i>{{ __('ยกเลิก') }}
                    </a>
                    <button type="submit" class="btn btn-success px-4">
                        <i class="ti ti-device-floppy me-1"></i>{{ __('บันทึก') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
