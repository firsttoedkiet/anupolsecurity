@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขรายงานแจ้งเหตุทรัพย์สิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('asset-incident-report.index') }}">{{ __('รายงานแจ้งเหตุทรัพย์สิน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($report, ['route' => ['asset-incident-report.update', encrypt($report->id)], 'method' => 'PUT', 'id' => 'asset-incident-report-form']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('รายงานแจ้งเหตุทรัพย์สินสูญหายเสียหาย') }}</h5>
                </div>
                <div class="card-body">
                    @include('asset-incident-report.partials.form-fields')
                </div>
                <div class="card-footer">
                    <a href="{{ route('asset-incident-report.show', encrypt($report->id)) }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection

@push('script-page')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var f = document.getElementById('asset-incident-report-form');
    if (f && window.bindSignatureSubmitToForm) {
        window.bindSignatureSubmitToForm(f);
    }
});
</script>
@endpush
