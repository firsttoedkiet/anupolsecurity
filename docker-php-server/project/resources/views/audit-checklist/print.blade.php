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
@include('partials.document-print-script')
@endpush

@section('content')
@include('partials.standard-print-styles')
    @php $encId = encrypt($checklist->id); @endphp
    <div id="document-print" class="anupol-doc" data-filename="audit-checklist-{{ $checklist->audit_date?->format('Y-m-d') ?? 'document' }}">
        <div class="print-fit-ac">
            <div class="row">
                <div class="col-12 ac-print-actions d-print-none d-print-none">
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
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary ac-print-trigger print"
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
                #document-print,
                .print-fit-ac {
                    overflow: visible !important;
                    max-width: 100%;
                    box-sizing: border-box;
                }

                #document-print>.print-fit-ac>.print-header.row,
                #document-print .print-header.row {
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
