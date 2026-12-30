@extends('layouts.print-public')

@section('page-title')
    {{ __('สัญญาว่าจ้างรักษาความปลอดภัย') }} — {{ $contract->contract_no }}
@endsection

@section('breadcrumb')
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
    @include('employment-contract.partials.print-document-inner', ['publicPrint' => true])
@endsection
