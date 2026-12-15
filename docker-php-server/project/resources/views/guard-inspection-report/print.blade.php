@extends('layouts.app')

@section('page-title')
    {{ __('ใบรายงานการตรวจ') }} - {{ $report->inspection_date?->format('d/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('guard-inspection-report.index') }}">{{ __('ใบรายงานการตรวจ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "inspection-report-" . ($report->inspection_date?->format("Y-m-d") ?? "doc") }}';
        var styles = document.getElementById('gir-print-styles').textContent;
        var content = document.getElementById('gir-print-content').innerHTML;
        var printWindow = window.open('', '_blank');

        if (!printWindow) {
            alert('{{ __("Please allow pop-ups to print this document.") }}');
            return;
        }

        printWindow.document.open();
        printWindow.document.write('<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><title>' + fileName + '</title>');
        printWindow.document.write('<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap">');
        printWindow.document.write('<style>' + styles + '</style></head><body>');
        printWindow.document.write(content);
        printWindow.document.write('</body></html>');
        printWindow.document.close();

        printWindow.onload = function() {
            printWindow.focus();
            printWindow.print();
            printWindow.close();
        };
    });
</script>
@endpush

@section('content')
    <style id="gir-print-styles">
        @include('guard-inspection-report.partials.print-document-styles', [
            'styleScope' => '',
            'wrapInStyleTag' => false,
        ])
    </style>

    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('guard-inspection-report.show', encrypt($report->id)) }}" class="avtar avtar-s btn-link-secondary"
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

        <div class="col-sm-12" id="gir-print-content">
            <div class="gir-print-sheet" style="padding: 6mm 8mm 8mm; box-sizing: border-box;">
                @include('partials.print-company-letterhead', [
                    'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
                ])

                @include('guard-inspection-report.partials.document-body', ['report' => $report])
            </div>
        </div>
    </div>
@endsection
