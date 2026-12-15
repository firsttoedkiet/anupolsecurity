@extends('layouts.app')
@section('page-title')
    {{ __('obj_report menu_title') }} — {{ __('Print') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('objective-report.index') }}">{{ __('obj_report menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($report->id); @endphp
    @php $chartDomId = 'obj-chart-print'; @endphp
    <div id="obj-report-document-print">
        <div class="print-fit-obj">
            <div class="row">
                <div class="col-12 obj-report-print-actions d-print-none">
                    <div class="card mb-3">
                        <div class="card-body p-3">
                            <ul class="list-inline mb-0 d-flex justify-content-end flex-wrap">
                                <li class="list-inline-item me-2">
                                    <a href="{{ route('objective-report.show', $encId) }}" class="avtar avtar-s btn-link-secondary"
                                        title="{{ __('Back') }}">
                                        <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                    </a>
                                </li>
                                <li class="list-inline-item">
                                    <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary obj-report-print-trigger"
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
                #obj-report-document-print,
                .print-fit-obj {
                    overflow: visible !important;
                    max-width: 100%;
                    box-sizing: border-box;
                }

                #obj-report-document-print>.print-fit-obj>.print-header.row,
                #obj-report-document-print .print-header.row {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                }

                .obj-report-print-doc .obj-print-table td,
                .obj-report-print-doc .obj-print-table th {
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

            <div class="obj-report-print-doc px-2">
                @include('objective-report.partials.document-preview', ['report' => $report, 'chartDomId' => $chartDomId])
            </div>
        </div>
    </div>

    @push('script-page')
        <script>
            $(document).on('click', '.obj-report-print-trigger', function () {
                var fileName = 'objective-report-{{ $report->updated_at?->format('Y-m-d') ?? 'document' }}';
                var originalTitle = document.title;
                document.title = fileName;
                $('.obj-report-print-actions').addClass('d-none');
                var printContents = document.getElementById('obj-report-document-print').innerHTML;
                var originalContents = document.body.innerHTML;
                document.body.innerHTML = printContents;
                window.print();
                document.body.innerHTML = originalContents;
                document.title = originalTitle;
                $('.obj-report-print-actions').removeClass('d-none');
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
            });
        </script>
        @include('objective-report.partials.chart-render', ['report' => $report, 'chartDomId' => $chartDomId])
    @endpush
@endsection
