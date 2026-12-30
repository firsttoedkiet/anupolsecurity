@extends('layouts.app')

@section('page-title')
    {{ invoiceNewPrefix() . $invoice->invoice_prefix_id }} - {{ __('ใบวางบิล / แจ้งหนี้') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('ใบวางบิล / แจ้งหนี้') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ invoiceNewPrefix() . $invoice->invoice_prefix_id }}</li>
@endsection

@php
    $settings = settings();
    $totals = $invoice->getTotals();
@endphp

@push('css-page')
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('invoice-new.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        @include('partials.finance-sign-button', ['document' => $invoice, 'href' => '#signatures'])
                        @can('edit invoice-new')
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('invoice-new.edit', encrypt($invoice->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                <i class="ph-duotone ph-pencil-simple f-22"></i>
                            </a>
                        </li>
                        @endcan
                        @if ($invoice->attachment)
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ asset('storage/upload/invoice-new/' . $invoice->attachment) }}" class="avtar avtar-s btn-link-secondary" target="_blank"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Download') }}">
                                <i class="ph-duotone ph-download-simple f-22"></i>
                            </a>
                        </li>
                        @endif
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('invoice-new.print', encrypt($invoice->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}" target="_blank">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="document-print">
            <style>
                .invoice-new-form { font-family: "Sarabun", "Angsana New", sans-serif; color: #000; line-height: 1.4; font-size: 13px; }
                .invoice-new-form .table-items { border-collapse: collapse; width: 100%; }
                .invoice-new-form .table-items th, .invoice-new-form .table-items td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
                .invoice-new-form .table-items th { background: #f5f5f5; font-weight: bold; text-align: center; }
                .invoice-new-form .col-no { width: 50px; text-align: center; }
                .invoice-new-form .col-desc { min-width: 200px; }
                .invoice-new-form .col-qty { width: 80px; text-align: center; }
                .invoice-new-form .col-price { width: 120px; text-align: right; }
                .invoice-new-form .col-amount { width: 120px; text-align: right; }
                @media print { .no-print, .action { display: none !important; } }
            </style>

            <div class="invoice-new-form">
                <div class="text-center mb-1">
                    <span class="fw-bold" style="color: #2563eb; font-size: 14px;">ต้นฉบับ</span>
                </div>

                <div class="row align-items-start mb-2" style="border-bottom: 2px solid #000; padding-bottom: 10px;">
                    <div class="col-6">
                        <div class="d-flex align-items-start">
                            <div class="me-2">
                                <img src="{{ asset('upload/logo/favicon.png') }}"
                                    style="max-height: 115px; width: auto;" alt="Logo">
                            </div>
                            <div>
                                <h5 class="mb-0 fw-bold" style="font-size: 1rem;">{{ $settings['company_name'] ?? '-' }}</h5>
                                <div style="font-size: 0.8rem; line-height: 1.4;">
                                    {{ $settings['company_address'] ?? '' }}
                                    @if(!empty($settings['company_phone']))<br>โทร. {{ $settings['company_phone'] }}@endif
                                    @if(!empty($settings['company_email']))<br>Email: {{ $settings['company_email'] }}@endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 text-end">
                        <h5 class="fw-bold mb-2" style="font-size: 1.1rem;">ใบวางบิล / ใบแจ้งหนี้ / INVOICE</h5>
                        <div class="d-inline-block border p-2 mb-1" style="font-size: 0.9rem;">สำนักงานใหญ่</div>
                        @if(!empty($settings['company_tax_id']))
                            <div class="d-inline-block border p-2 mb-1 ms-1" style="font-size: 1.05rem; font-weight: bold;">เลขประจำตัวผู้เสียภาษี : {{ $settings['company_tax_id'] }}</div>
                        @endif
                        <div class="d-flex justify-content-end gap-2 mt-1">
                            <div class="border p-1" style="font-size: 0.8rem;">เล่มที่ <span class="fw-bold">{{ $invoice->book_no ?? '001' }}</span></div>
                            <div class="border p-1" style="font-size: 0.8rem;">เลขที่ <span class="fw-bold">{{ $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id }}</span></div>
                        </div>
                    </div>
                </div>

                <div class="border rounded p-3 mb-3">
                    <div class="row g-2">
                        <div class="col-12">
                            <span class="fw-bold">วันที่ (Date):</span>
                            <span class="ms-1">{{ dateFormatThaiBuddhist($invoice->invoice_date) }}</span>
                        </div>
                        <div class="col-12">
                            <span class="fw-bold">ชื่อลูกค้า (Cust. Name):</span>
                            <span class="ms-1">{{ $invoice->getDisplayCustomerName() }}</span>
                        </div>
                        @if ($invoice->client_location_id && trim($invoice->main_site_label) !== '')
                        <div class="col-12">
                            <span class="fw-bold">{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}:</span>
                            <span class="ms-1">{{ $invoice->main_site_label }}</span>
                        </div>
                        @endif
                        <div class="col-12">
                            <span class="fw-bold">ที่อยู่ (Add):</span>
                            <span class="ms-1">{{ $invoice->getDisplayCustomerAddress() }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="fw-bold">เลขประจำตัวผู้เสียภาษี:</span>
                            <span class="ms-1">{{ $invoice->getDisplayCustomerTaxId() }}</span>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                <table class="table-items mb-3">
                    <thead>
                        <tr>
                            <th class="col-no">ลำดับที่</th>
                            <th class="col-desc">รายการ</th>
                            <th class="col-qty">จำนวน</th>
                            <th class="col-price">ราคา/หน่วย</th>
                            <th class="col-amount">จำนวนเงิน</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->items as $i => $group)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td colspan="4" class="fw-bold">{{ $group->description }}</td>
                            </tr>
                            @foreach ($group->children as $child)
                                <tr>
                                    <td></td>
                                    <td class="ps-4">@if($child->is_deduction ?? false)(รายการหัก) @endif{{ $child->description }}</td>
                                    <td class="text-center">{{ number_format($child->quantity, 2) }}</td>
                                    <td class="text-end">{{ number_format($child->unit_price, 2) }}</td>
                                    <td class="text-end">@if($child->is_deduction ?? false)-@endif{{ number_format($child->amount, 2) }}</td>
                                </tr>
                            @endforeach
                            @if(!empty($group->notes))
                                <tr>
                                    <td></td>
                                    <td colspan="4" class="ps-4" style="font-size: 0.9rem;">{{ $group->notes }}</td>
                                </tr>
                            @endif
                            @if(!empty($group->notes_extra))
                                <tr>
                                    <td></td>
                                    <td colspan="4" class="ps-4" style="font-size: 0.9rem;">{{ $group->notes_extra }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
                </div>

                <div class="row">
                    <div class="col-6">
                        <div class="border rounded p-2" style="font-size: 0.95rem;">
                            <span class="fw-bold">(ตัวอักษร) </span>
                            <span>{{ bahtText($totals['total_amount'], true) }}</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="d-flex justify-content-end">
                            <div class="table-responsive">
                            <table class="table table-borderless" style="width: auto; font-size: 0.95rem;">
                                <tr>
                                    <td class="pe-3 text-end">รวม SUB TOTAL</td>
                                    <td class="text-end">{{ number_format($totals['sub_total'], 2) }}</td>
                                </tr>
                                @if($totals['vat_included'] ?? true)
                                <tr>
                                    <td class="pe-3 text-end">ภาษีมูลค่าเพิ่ม VAT ({{ number_format($totals['vat_rate'] * 100, 0) }}%)</td>
                                    <td class="text-end">{{ number_format($totals['vat_amount'], 2) }}</td>
                                </tr>
                                @endif
                                <tr class="fw-bold">
                                    <td class="pe-3 text-end">จำนวนเงินทั้งสิ้น TOTAL AMOUNT</td>
                                    <td class="text-end">{{ number_format($totals['total_amount'], 2) }}</td>
                                </tr>
                            </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border rounded p-3 mt-4">
                    <div class="mb-2">
                        <span class="fw-bold">กำหนดชำระเงินภายใน</span>
                        <span class="ms-1">...................../...................../.....................</span>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex align-items-end flex-wrap">
                            <span class="fw-bold me-2">ผู้รับนัดชำระเงิน</span>
                            <span class="position-relative flex-grow-1" style="min-width: 160px; min-height: 36px; border-bottom: 1px dotted #000;">
                                @if ($invoice->sign_payment_appointment_receiver && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_payment_appointment_receiver))
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->sign_payment_appointment_receiver) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 40px; max-width: 95%; object-fit: contain;">
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="row align-items-end">
                        <div class="col-4">
                            <div class="d-flex align-items-end">
                                <span class="fw-bold text-nowrap me-1" style="font-size: 0.9rem;">ผู้รับวางบิล</span>
                                <span class="position-relative flex-grow-1" style="min-height: 32px; border-bottom: 1px dotted #000;">
                                    @if ($invoice->sign_invoice_receiver && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_invoice_receiver))
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->sign_invoice_receiver) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                            </div>
                            <div class="text-center mt-2" style="font-size: 0.8rem;">วันที่ ........../........../..........</div>
                        </div>
                        <div class="col-4">
                            <div class="d-flex align-items-end">
                                <span class="fw-bold text-nowrap me-1" style="font-size: 0.9rem;">ผู้วางบิล</span>
                                <span class="position-relative flex-grow-1" style="min-height: 32px; border-bottom: 1px dotted #000;">
                                    @if ($invoice->sign_invoice_submitter && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_invoice_submitter))
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->sign_invoice_submitter) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                            </div>
                            <div class="text-center mt-2" style="font-size: 0.8rem;">วันที่ ........../........../..........</div>
                        </div>
                        <div class="col-4">
                            <div class="d-flex align-items-end">
                                <span class="fw-bold text-nowrap me-1" style="font-size: 0.9rem;">ผู้มีอำนาจลงนาม</span>
                                <span class="position-relative flex-grow-1" style="min-height: 32px; border-bottom: 1px dotted #000;">
                                    @if ($invoice->sign_authorized_signatory && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_authorized_signatory))
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($invoice->sign_authorized_signatory) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @include('partials.finance-signatures', ['document' => $invoice, 'signRoute' => 'invoice-new.signatures'])
        </div>
    </div>
@endsection
