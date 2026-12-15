@extends('layouts.app')

@section('page-title')
    {{ __('เอกสารที่ 3 ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }} — {{ $form->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('referral-form.index') }}">{{ __('ใบส่งตัวพนักงาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('เอกสารที่ 3 ขออนุญาตนำพนักงานรักษาความปลอดภัยเข้าปฏิบัติงาน') }}</li>
    </ul>
@endsection

@push('css-page')
    @include('referral-form.partials.print-official-styles')
@endpush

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
    <div class="row" id="document-print">
        <div class="col-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3 d-flex justify-content-end gap-2">
                    <a href="{{ route('referral-form.show', encrypt($form->id)) }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                    <a href="javascript:void(0);" class="btn btn-secondary btn-sm print">{{ __('Print') }}</a>
                </div>
            </div>
            <div class="card bg-white border-0 shadow-none">
                <div class="card-body p-0 paper-form">
                    @include('referral-form.partials.print-permission-request-body')
                </div>
            </div>
        </div>
    </div>
@endsection
