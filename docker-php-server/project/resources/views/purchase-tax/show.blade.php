@extends('layouts.app')

@section('page-title')
    {{ __('purchase_tax page_title_show') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-tax.index') }}">{{ __('purchase_tax menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($report->id); @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('purchase_tax report_heading', ['period' => $report->periodLabelBuddhist()]) }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 justify-content-end">
                            <a href="{{ route('purchase-tax.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                            <a href="{{ route('purchase-tax.print', $encId) }}" target="_blank"
                                class="btn btn-outline-secondary btn-sm"><i class="ti ti-printer"></i>
                                {{ __('purchase_tax btn_print') }}</a>
                            @if (Gate::check('edit purchase tax report'))
                                <a href="{{ route('purchase-tax.edit', $encId) }}" class="btn btn-primary btn-sm"><i
                                        class="ti ti-edit"></i> {{ __('Edit') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if ($report->notes)
                        <div class="mb-3">
                            <div class="fw-semibold">{{ __('purchase_tax notes') }}</div>
                            <div class="text-muted">{!! nl2br(e($report->notes)) !!}</div>
                        </div>
                    @endif
                    @include('purchase-tax.partials._report-table', ['report' => $report, 'variant' => 'screen'])
                </div>
            </div>
        </div>
    </div>
@endsection
