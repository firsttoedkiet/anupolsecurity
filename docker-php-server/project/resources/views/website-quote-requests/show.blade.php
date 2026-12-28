@extends('layouts.app')

@section('page-title')
    {{ __('ลูกค้าขอใบเสนอราคา') }} #{{ $quoteRequest->id }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('website-quote-request.index') }}">{{ __('ลูกค้าขอใบเสนอราคา') }}</a></li>
        <li class="breadcrumb-item active">#{{ $quoteRequest->id }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('รายละเอียด') }} #{{ $quoteRequest->id }}</h5>
                        </div>
                        <div class="col-auto">
                            @can('edit website quote request')
                                <a href="{{ route('website-quote-request.edit', $quoteRequest->id) }}"
                                    class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            @endcan
                            <a href="{{ route('website-quote-request.index') }}"
                                class="btn btn-sm btn-light">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('หัวข้อ') }}</dt>
                        <dd class="col-sm-9">{{ $quoteRequest->subject }}</dd>
                        <dt class="col-sm-3">{{ __('ชื่อ-นามสกุล') }}</dt>
                        <dd class="col-sm-9">{{ $quoteRequest->name }}</dd>
                        <dt class="col-sm-3">{{ __('ชื่อหน่วยงาน') }}</dt>
                        <dd class="col-sm-9">{{ $quoteRequest->company_name }}</dd>
                        <dt class="col-sm-3">{{ __('เบอร์โทรศัพท์') }}</dt>
                        <dd class="col-sm-9">{{ $quoteRequest->phone }}</dd>
                        <dt class="col-sm-3">{{ __('ประเภทสถานที่') }}</dt>
                        <dd class="col-sm-9">{{ filled($quoteRequest->place_type) ? __($quoteRequest->place_type) : '-' }}</dd>
                        <dt class="col-sm-3">{{ __('IP') }}</dt>
                        <dd class="col-sm-9">{{ $quoteRequest->ip_address ?? '-' }}</dd>
                        <dt class="col-sm-3">{{ __('รายละเอียดเพิ่มเติม') }}</dt>
                        <dd class="col-sm-9">{!! nl2br(e($quoteRequest->message ?? '')) ?: '-' !!}</dd>
                        <dt class="col-sm-3">{{ __('สร้างเมื่อ') }}</dt>
                        <dd class="col-sm-9">{{ $quoteRequest->created_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                        <dt class="col-sm-3">{{ __('อัปเดตล่าสุด') }}</dt>
                        <dd class="col-sm-9">{{ $quoteRequest->updated_at?->format('d/m/Y H:i:s') ?? '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
