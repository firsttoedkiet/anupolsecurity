@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('แนบไฟล์') }} - {{ $receipt->ref_no ?? 'R' . $receipt->receipt_prefix_id }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('receipt.index') }}">{{ __('ใบรับ') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('receipt.show', encrypt($receipt->id)) }}">{{ $receipt->ref_no ?? 'R' . $receipt->receipt_prefix_id }}</a></li>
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
                        @if($txt = $receipt->getSourceInvoiceReferenceText())
                        <div><strong>{{ __('Reference invoice (full document)') }}:</strong> {{ $txt }}</div>
                        @endif
                        @if($receipt->period_start_date || $receipt->period_end_date)
                        <div><strong>{{ __('Service period') }}:</strong>
                            @if($receipt->period_start_date){{ dateFormatThaiBuddhist($receipt->period_start_date) }}@else—@endif
                            –
                            @if($receipt->period_end_date){{ dateFormatThaiBuddhist($receipt->period_end_date) }}@else—@endif
                        </div>
                        @endif
                        <div><strong>{{ __('VAT') }}:</strong> {{ ($receipt->vat_included ?? true) ? __('With VAT') : __('Without VAT') }}</div>
                        @if(trim($receipt->display_main_site_label) !== '')
                        <div><strong>{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}:</strong> {{ $receipt->display_main_site_label }}</div>
                        @endif
                    </div>
                    @if ($receipt->attachment)
                    <p class="text-muted mb-3">{{ __('ไฟล์แนบปัจจุบัน') }}: {{ $receipt->attachment }}</p>
                    @endif
                    {{ Form::open(['route' => ['receipt.complete', encrypt($receipt->id)], 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                    <input type="hidden" name="redirect_to" value="show">
                    <div class="mb-3">
                        <label class="form-label">{{ __('แนบไฟล์') }} <span class="text-danger">*</span></label>
                        {{ Form::file('attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) }}
                        <small class="text-muted">{{ __('รองรับไฟล์ PDF, JPG, PNG สูงสุด 5MB') }}</small>
                    </div>
                    <div>
                        <a href="{{ route('receipt.show', encrypt($receipt->id)) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('แนบไฟล์'), ['class' => 'btn btn-success']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
