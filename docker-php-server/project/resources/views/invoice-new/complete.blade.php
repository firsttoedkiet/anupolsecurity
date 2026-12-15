@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('แนบไฟล์') }} - {{ $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('ใบวางบิล / แจ้งหนี้') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice-new.print', encrypt($invoice->id)) }}">{{ $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id }}</a></li>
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
                        @if($invoice->period_start_date || $invoice->period_end_date)
                        <div><strong>{{ __('Service period') }}:</strong>
                            @if($invoice->period_start_date){{ dateFormat($invoice->period_start_date) }}@else—@endif
                            – 
                            @if($invoice->period_end_date){{ dateFormat($invoice->period_end_date) }}@else—@endif
                        </div>
                        @endif
                        @if ($invoice->client_location_id && trim($invoice->main_site_label) !== '')
                        <div><strong>{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}:</strong> {{ $invoice->main_site_label }}</div>
                        @endif
                        <div><strong>{{ __('VAT') }}:</strong> {{ ($invoice->vat_included ?? true) ? __('With VAT') : __('Without VAT') }}</div>
                    </div>
                    @if ($invoice->attachment)
                    <p class="text-muted mb-3">{{ __('ไฟล์แนบปัจจุบัน') }}: {{ $invoice->attachment }}</p>
                    @endif
                    {{ Form::open(['route' => ['invoice-new.complete', encrypt($invoice->id)], 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                    <input type="hidden" name="redirect_to" value="print">
                    <div class="mb-3">
                        <label class="form-label">{{ __('แนบไฟล์') }} <span class="text-danger">*</span></label>
                        {{ Form::file('attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) }}
                        <small class="text-muted">{{ __('รองรับไฟล์ PDF, JPG, PNG สูงสุด 5MB') }}</small>
                    </div>
                    <div>
                        <a href="{{ route('invoice-new.print', encrypt($invoice->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('แนบไฟล์'), ['class' => 'btn btn-success']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
