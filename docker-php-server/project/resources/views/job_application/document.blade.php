{{-- cspell:ignore endsection --}}
@extends('layouts.app')

@section('page-title')
    {{ __('Job Application Document') }} - {{ $application->application_number }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('job-application.index') }}">{{ __('Job Application') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Document') }}</a>
        </li>
    </ul>
@endsection

@push('css-page')
    <style>
        @page { size: A4; margin: 12mm; }
        @media print {
            html, body { margin: 0 !important; padding: 0 !important; }
            #document-print .d-print-none { display: none !important; }
            #document-print .print-header { margin-bottom: 6px !important; padding-bottom: 6px !important; }
            #document-print .print-header > .col-auto:first-child img { max-height: 115px !important; width: auto; }
            #document-print .print-header > .col-auto.text-end img { max-height: 58px !important; width: auto; }
        }
    </style>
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
    @php
        $formatPhone = function ($phone) {
            if (!$phone) {
                return '-';
            }
            $phone = preg_replace('/\D/', '', $phone);
            if (strlen($phone) == 10) {
                return preg_replace('/(\d{3})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }
            if (strlen($phone) == 9) {
                return preg_replace('/(\d{2})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }
            return $phone;
        };
        $fatherAddr = \App\Support\StructuredAddressParser::parseForDocument($application->father_address ?? null);
        $motherAddr = \App\Support\StructuredAddressParser::parseForDocument($application->mother_address ?? null);
        $spouseAddr = \App\Support\StructuredAddressParser::parseForDocument($application->spouse_address ?? null);
        $emergencyAddr = \App\Support\StructuredAddressParser::parseForDocument($application->emergency_contact_address ?? null);
    @endphp
    <div class="row" id="document-print">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('job-application.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('job_application.partials.application-letterhead')
        </div>

        <div class="col-sm-12">
            @include('job_application.partials.application-document-body')
        </div>
    </div>
@endsection
