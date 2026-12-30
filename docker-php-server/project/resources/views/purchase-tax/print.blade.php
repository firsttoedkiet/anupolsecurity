@extends('layouts.app')

@section('page-title')
    {{ __('purchase_tax page_title_show') }} — {{ __('purchase_tax btn_print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-tax.index') }}">{{ __('purchase_tax menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('purchase_tax btn_print') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
    @php $encId = encrypt($report->id); @endphp
    <div class="row" id="document-print" data-filename="purchase-tax-{{ $report->id }}">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('purchase-tax.show', $encId) }}" class="avtar avtar-s btn-link-secondary"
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
            @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])

            @include('partials.standard-print-styles', ['paperOrientation' => 'landscape'])
            <div class="card bg-white">
                <div class="card-body p-4 anupol-doc">
                    @if ($report->notes)
                        <div class="mb-2 small">{{ __('purchase_tax notes') }}: {{ strip_tags($report->notes) }}</div>
                    @endif
                    @include('purchase-tax.partials._report-table', ['report' => $report, 'variant' => 'print'])
                </div>
            </div>
        </div>
    </div>
@endsection
