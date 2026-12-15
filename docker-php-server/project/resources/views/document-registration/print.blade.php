@extends('layouts.app')

@section('page-title')
    {{ __('Document registration') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('document-registration.index') }}">{{ __('Document registration') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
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
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('document-registration.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="document-print">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .doc-reg-print { font-family: "Sarabun", sans-serif; color: #000; font-size: 13px; }
                .doc-reg-print .type-row { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: center; margin-bottom: 12px; }
                .doc-reg-print .type-item { display: inline-flex; align-items: center; gap: 6px; }
                .doc-reg-print .box { width: 14px; height: 14px; border: 1px solid #000; display: inline-block; }
                .doc-reg-print .box.on { background: #c00; border-color: #c00; }
                .doc-reg-print table { width: 100%; border-collapse: collapse; }
                .doc-reg-print th, .doc-reg-print td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
                .doc-reg-print th { text-align: center; font-weight: 600; }
                .doc-reg-print .c-no { width: 44px; text-align: center; }
                .doc-reg-print .c-code { width: 110px; }
                .doc-reg-print .c-rev { width: 130px; }
                .doc-reg-print .c-eff { width: 120px; }
                .doc-reg-print-section { page-break-after: always; }
                .doc-reg-print-section:last-child { page-break-after: auto; }
                @media print {
                    body { margin: 0; padding: 10px; }
                    .doc-reg-print { font-size: 12px; }
                }
            </style>

            <div>
                @foreach ($sections as $documentType => $rows)
                    @include('document-registration.partials.print-section', [
                        'documentType' => $documentType,
                        'rows' => $rows,
                        'typeLabels' => $typeLabels,
                    ])
                @endforeach
            </div>
        </div>
    </div>
@endsection
