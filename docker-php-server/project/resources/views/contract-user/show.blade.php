@extends('layouts.app')
@section('page-title')
    {{ __('หนังสือสัญญาจ้างพนักงาน') }} - {{ $contractUser->contract_number ?? optional($contractUser->user)->name }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract-user.index') }}">{{ __('หนังสือสัญญาจ้างพนักงาน') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Show') }}</li>
@endsection

@push('script-page')
    <style>
        @media print {
            .signed-attachment-section { display: none !important; }
        }
    </style>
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
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('contract-user.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('contract-user.edit', encrypt($contractUser->id)) }}"
                                class="avtar avtar-s btn-link-secondary" data-bs-toggle="tooltip"
                                data-bs-original-title="{{ __('Edit') }}">
                                <i class="ph-duotone ph-pencil-simple f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                        @if($contractUser->signed_attachment)
                            <li class="list-inline-item align-bottom me-2">
                                <a href="{{ asset('storage/' . $contractUser->signed_attachment) }}" target="_blank"
                                    class="avtar avtar-s btn-link-secondary" data-bs-toggle="tooltip"
                                    data-bs-original-title="{{ __('View signed contract') }}">
                                    <i class="ph-duotone ph-file f-22"></i>
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
        @if($contractUser->signed_attachment)
            <div class="col-sm-12 d-print-none signed-attachment-section">
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="mb-2">{{ __('Signed Contract Attachment') }}</h6>
                        <a href="{{ asset('storage/' . $contractUser->signed_attachment) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-file"></i> {{ __('View attached document') }}
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-sm-12" id="document-print">
            @include('contract-user.partials.contract-print-body', [
                'contractUser' => $contractUser,
                'contractSetting' => $contractSetting ?? null,
                'pdfMode' => false,
                'employeeSignaturePath' => $employeeSignaturePath ?? null,
            ])
        </div>
    </div>
@endsection
