@extends('layouts.app')
@section('page-title')
    {{ __('คำถามการตรวจติดตามคุณภาพภายใน') }} — {{ __('Print') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a
                href="{{ route('audit-checklist.index') }}">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.ac-print-trigger', function() {
            var fileName = 'audit-checklist-{{ $checklist->audit_date?->format('Y-m-d') ?? 'document' }}';
            var originalTitle = document.title;
            document.title = fileName;
            $('.ac-print-actions').addClass('d-none');
            var printContents = document.getElementById('ac-document-print').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            document.title = originalTitle;
            $('.ac-print-actions').removeClass('d-none');
            if (typeof feather !== 'undefined') {
                feather.replace();
            }
        });
    </script>
@endpush

@section('content')
    @php $encId = encrypt($checklist->id); @endphp
    <div id="ac-document-print">
        <div class="print-fit-ac">
            <div class="row">
                <div class="col-12 ac-print-actions d-print-none">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <ul class="list-inline mb-0 d-flex justify-content-end flex-wrap">
                                <li class="list-inline-item me-2">
                                    <a href="{{ route('audit-checklist.show', $encId) }}" class="avtar avtar-s btn-link-secondary"
                                        title="{{ __('Back') }}">
                                        <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                    </a>
                                </li>
                                <li class="list-inline-item">
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary ac-print-trigger"
                                        title="{{ __('Print') }}">
                                        <i class="ph-duotone ph-printer f-22"></i>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3 print-header',
            ])

            <style>
                #ac-document-print,
                .print-fit-ac {
                    overflow: visible !important;
                    max-width: 100%;
                    box-sizing: border-box;
                }

                #ac-document-print>.print-fit-ac>.print-header.row,
                #ac-document-print .print-header.row {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                }

                .audit-checklist-print .ac-print-table td,
                .audit-checklist-print .ac-print-table th {
                    border-color: #000 !important;
                }

                @media print {

                    html,
                    body {
                        overflow: visible !important;
                        background: #fff !important;
                    }
                }
            </style>

            <div class="audit-checklist-print px-2">
                @include('audit-checklist.partials.document-preview-readonly')
            </div>
        </div>
    </div>
@endsection
