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
<script>
    $(document).on('click', '.print', function() {
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    @include('marketing.partials.print-style')
    @include('employment-contract.partials.print-document-inner')
@endsection
