@extends('layouts.app')

@section('page-title')
    {{ __('purchase_tax page_title_create') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('เอกสาร') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('purchase-tax.index') }}">{{ __('purchase_tax menu_title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('purchase_tax page_title_create') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'purchase-tax.store', 'method' => 'POST']) }}
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('purchase_tax period_label') }}</label>
                            <div class="d-flex gap-2 flex-wrap">
                                <select name="report_month" class="form-select @error('report_month') is-invalid @enderror"
                                    style="min-width: 140px;">
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{{ $m }}"
                                            {{ (int) old('report_month', $report->report_month ?? now()->month) === $m ? 'selected' : '' }}>
                                            {{ __('purchase_tax_month_'.$m) }}</option>
                                    @endfor
                                </select>
                                <select name="report_year" class="form-select @error('report_year') is-invalid @enderror"
                                    style="min-width: 100px;">
                                    @for ($y = now()->year; $y >= now()->year - 12; $y--)
                                        <option value="{{ $y }}"
                                            {{ (int) old('report_year', $report->report_year ?? now()->year) === $y ? 'selected' : '' }}>
                                            {{ $y + 543 }}</option>
                                    @endfor
                                </select>
                            </div>
                            @error('report_month')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            @error('report_year')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label">{{ __('purchase_tax notes') }}</label>
                            <textarea name="notes" rows="3"
                                class="form-control @error('notes') is-invalid @enderror">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <a href="{{ route('purchase-tax.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
