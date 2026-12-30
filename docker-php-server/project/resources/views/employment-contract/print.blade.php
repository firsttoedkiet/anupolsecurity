@extends('layouts.app')

@section('page-title')
    {{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }} — {{ $contract->contract_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('security-employment-contract.index') }}">{{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
    @include('marketing.partials.print-style')
    @include('employment-contract.partials.print-document-inner')
@endsection
