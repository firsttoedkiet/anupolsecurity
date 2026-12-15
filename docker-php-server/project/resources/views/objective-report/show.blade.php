@extends('layouts.app')
@section('page-title')
    {{ __('obj_report menu_title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('objective-report.index') }}">{{ __('obj_report menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($report->id); @endphp
    @php $chartDomId = 'obj-chart-screen'; @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('obj_report menu_title') }}</h5>
                    <div class="btn-group gap-2">
                        <a href="{{ route('objective-report.print', $encId) }}" target="_blank" class="btn btn-primary btn-sm">{{ __('Print') }}</a>
                        @if (Gate::check('edit objective report'))
                            <a href="{{ route('objective-report.edit', $encId) }}" class="btn btn-outline-secondary btn-sm">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body" style="overflow: visible;">
                    <div class="document-preview"
                        style="max-width: 960px; margin: 0 auto; background: #fff; padding: 28px 32px 40px; box-shadow: 0 0 10px rgba(0,0,0,0.08); overflow: visible;">
                        @include('partials.print-company-letterhead', [
                            'letterheadRowClass' => 'row align-items-start mb-3 pb-3 border-bottom',
                        ])
                        @include('objective-report.partials.document-preview', ['report' => $report, 'chartDomId' => $chartDomId])
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('script-page')
        @include('objective-report.partials.chart-render', ['report' => $report, 'chartDomId' => $chartDomId])
    @endpush
@endsection
