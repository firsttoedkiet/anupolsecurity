@extends('layouts.app')

@section('page-title')
    {{ __('Create') }} — {{ __('ลูกค้าขอใบเสนอราคา') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('website-quote-request.index') }}">{{ __('ลูกค้าขอใบเสนอราคา') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'website-quote-request.store', 'method' => 'POST']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Create') }} — {{ __('ลูกค้าขอใบเสนอราคา') }}</h5>
                </div>
                <div class="card-body">
                    @include('website-quote-requests.partials._form', ['quoteRequest' => null])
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
