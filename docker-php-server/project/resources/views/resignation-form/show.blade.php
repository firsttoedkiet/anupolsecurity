@extends('layouts.app')

@section('page-title')
    {{ __('ใบลาออก') }} — {{ $form->form_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('resignation-form.index') }}">{{ __('ใบลาออก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-10">
            @include('partials.print-company-letterhead-settings', [
                'letterheadLogoMaxHeight' => '115px',
                'letterheadCertMaxHeight' => '58px',
            ])
            <div class="card mt-3">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ $form->form_no }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            <a href="{{ route('resignation-form.print', encrypt($form->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-printer"></i> {{ __('พิมพ์') }}</a>
                            <a href="{{ route('resignation-form.print-wage-slip', encrypt($form->id)) }}" target="_blank" class="btn btn-secondary btn-sm"><i class="ti ti-file-dollar"></i> {{ __('ใบนัดรับเงิน') }}</a>
                            @if (Gate::check('edit resignation form'))
                            <a href="{{ route('resignation-form.edit', encrypt($form->id)) }}" class="btn btn-secondary btn-sm">{{ __('Edit') }}</a>
                            @endif
                            <a href="{{ route('resignation-form.index') }}" class="btn btn-light btn-sm">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4 paper-form" style="background: #fff; overflow-x: auto; border-bottom-left-radius: var(--bs-card-inner-border-radius); border-bottom-right-radius: var(--bs-card-inner-border-radius);">
                    <div style="min-width: 800px; max-width: 900px; margin: 0 auto;">
                        @include('resignation-form.partials.document-body')
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
