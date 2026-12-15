@extends('layouts.app')
@section('page-title')
    {{ __('dar_menu_title') }} — {{ __('Print') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('document-request.index') }}">{{ __('dar_menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($documentRequest->id); @endphp
    <div id="dar-document-print">
        <div class="print-fit-dar">
            <div class="row">
                <div class="col-12 dar-print-actions d-print-none">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <ul class="list-inline mb-0 d-flex justify-content-end flex-wrap">
                                <li class="list-inline-item me-2">
                                    <a href="{{ route('document-request.show', $encId) }}" class="avtar avtar-s btn-link-secondary"
                                        title="{{ __('Back') }}">
                                        <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                    </a>
                                </li>
                                <li class="list-inline-item">
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary dar-print-trigger"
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
                #dar-document-print,
                .print-fit-dar {
                    overflow: visible !important;
                    max-width: 100%;
                    box-sizing: border-box;
                }

                #dar-document-print>.print-fit-dar>.print-header.row,
                #dar-document-print .print-header.row {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                }

                .dar-print-wrap .dar-table td,
                .dar-print-wrap .dar-table th {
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

            <div class="dar-print-wrap px-2">
                @include('document-request.partials.dar-document', ['documentRequest' => $documentRequest])
            </div>
        </div>
    </div>

    @push('script-page')
        <script>
            $(document).on('click', '.dar-print-trigger', function () {
                var fileName = 'document-request-{{ $documentRequest->updated_at?->format('Y-m-d') ?? 'document' }}';
                var originalTitle = document.title;
                document.title = fileName;
                $('.dar-print-actions').addClass('d-none');
                var printContents = document.getElementById('dar-document-print').innerHTML;
                var originalContents = document.body.innerHTML;
                document.body.innerHTML = printContents;
                window.print();
                document.body.innerHTML = originalContents;
                document.title = originalTitle;
                $('.dar-print-actions').removeClass('d-none');
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
            });
        </script>
    @endpush
@endsection
