@extends('layouts.app')

@section('page-title')
    {{ __('personnel request menu') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-request.index') }}">{{ __('personnel request menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = 'personnel-request-{{ $personnelRequest->id }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    <div id="document-print">
        <div class="print-fit">
            <div class="row">
                <div class="col-sm-12">
                    <div class="d-print-none card mb-3 action">
                        <div class="card-body p-3">
                            <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                                <li class="list-inline-item align-bottom me-2">
                                    <a href="{{ route('personnel-request.show', $personnelRequest->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                        <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                    </a>
                                </li>
                                <li class="list-inline-item align-bottom me-2">
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" title="{{ __('Print') }}">
                                        <i class="ph-duotone ph-printer f-22"></i>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-sm-12">
                    @include('partials.print-company-letterhead', [
                        'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
                    ])

                    @include('marketing.partials.print-style')
                    <style>
                        .paper-form { font-family: "Angsana New", "AngsanaUPC", "Sarabun", "DejaVu Sans", sans-serif; color: #000; line-height: 1.5; font-size: 16pt; }
                        .paper-table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
                        .paper-table td { border: 1px solid #000; padding: 6px 10px; vertical-align: top; }
                        .dotted-line { border-bottom: 1px dotted #000; width: 100%; display: block; min-height: 1.6em; }
                        .inline-dotted { border-bottom: 1px dotted #000; display: inline-block; }
                        .text-center { text-align: center; }
                        .font-weight-bold { font-weight: bold; }
                        .empty-row td { height: 2em; }
                        .flex-row-form { display: flex; align-items: flex-end; width: 100%; }
                        .flex-row-form > div { padding-bottom: 2px; }
                        .flex-grow-dotted { border-bottom: 1px dotted #000; flex-grow: 1; padding-left: 10px; min-height: 1.5em; word-break: break-word; }
                        @page { size: A4; margin: 12mm; }
                        @media print {
                            .no-print { display: none !important; }
                            html, body { margin: 0 !important; padding: 0 !important; }
                            .print-fit { width: 100%; }
                            .card { border: none !important; box-shadow: none !important; }
                        }
                    </style>

                    <div class="card bg-white print-page">
                        <div class="card-body p-2">
                            @include('personnel-request.partials.paper-document', ['personnelRequest' => $personnelRequest])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
