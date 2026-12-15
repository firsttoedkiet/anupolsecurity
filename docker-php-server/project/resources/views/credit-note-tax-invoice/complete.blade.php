@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('แนบไฟล์') }} - {{ $creditNote->ref_no ?? 'CN' . $creditNote->credit_note_prefix_id }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('credit-note-tax-invoice.index') }}">{{ __('Credit note / Tax invoice') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('credit-note-tax-invoice.show', encrypt($creditNote->id)) }}">{{ $creditNote->ref_no ?? 'CN' . $creditNote->credit_note_prefix_id }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('แนบไฟล์') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('แนบไฟล์') }}</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3 small text-muted border-bottom pb-2">
                        @if($txt = $creditNote->getSourceInvoiceReferenceText())
                        <div><strong>{{ __('Reference invoice (full document)') }}:</strong> {{ $txt }}</div>
                        @endif
                        @if($txt = $creditNote->getSourceReceiptReferenceText())
                        <div><strong>{{ __('Reference receipt') }}:</strong> {{ $txt }}</div>
                        @endif
                        @if($creditNote->period_start_date || $creditNote->period_end_date)
                        <div><strong>{{ __('Service period') }}:</strong>
                            @if($creditNote->period_start_date){{ dateFormat($creditNote->period_start_date) }}@else—@endif
                            –
                            @if($creditNote->period_end_date){{ dateFormat($creditNote->period_end_date) }}@else—@endif
                        </div>
                        @endif
                        <div><strong>{{ __('VAT') }}:</strong> {{ ($creditNote->vat_included ?? true) ? __('With VAT') : __('Without VAT') }}</div>
                        @if(trim($creditNote->display_main_site_label) !== '')
                        <div><strong>{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}:</strong> {{ $creditNote->display_main_site_label }}</div>
                        @endif
                    </div>
                    @if ($creditNote->attachment)
                    <p class="text-muted mb-3">{{ __('ไฟล์แนบปัจจุบัน') }}: {{ $creditNote->attachment }}</p>
                    @endif
                    {{ Form::open(['route' => ['credit-note-tax-invoice.complete', encrypt($creditNote->id)], 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                    <input type="hidden" name="redirect_to" value="show">
                    <div class="mb-3">
                        <label class="form-label">{{ __('แนบไฟล์') }} <span class="text-danger">*</span></label>
                        {{ Form::file('attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) }}
                        <small class="text-muted">{{ __('รองรับไฟล์ PDF, JPG, PNG สูงสุด 5MB') }}</small>
                    </div>
                    <div>
                        <a href="{{ route('credit-note-tax-invoice.show', encrypt($creditNote->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('แนบไฟล์'), ['class' => 'btn btn-success']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
