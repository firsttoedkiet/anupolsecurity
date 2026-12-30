@extends('layouts.app')

@section('page-title')
    {{ $creditNote->ref_no ?? 'CN' . $creditNote->credit_note_prefix_id }} - {{ __('Credit note / Tax invoice') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('credit-note-tax-invoice.index') }}">{{ __('Credit note / Tax invoice') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ $creditNote->ref_no ?? 'CN' . $creditNote->credit_note_prefix_id }}</li>
@endsection

@php
    $settings = settings();
    $totals = $creditNote->getTotals();
    $rcVatIncl = $totals['vat_included'] ?? true;
@endphp

@push('css-page')
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap align-items-center">
                        <li class="list-inline-item align-bottom me-2">
                            <span class="badge bg-{{ $creditNote->isCompleted() ? 'success' : 'warning' }}">
                                {{ \App\Models\CreditNoteTaxInvoice::$statuses[$creditNote->status ?? 'pending'] ?? $creditNote->status }}
                            </span>
                        </li>
                        @include('partials.finance-sign-button', ['document' => $creditNote, 'href' => '#signatures'])
                        @can('edit credit note tax invoice')
                            <li class="list-inline-item align-bottom me-2">
                                <a href="{{ route('credit-note-tax-invoice.edit', encrypt($creditNote->id)) }}" class="avtar avtar-s btn-link-secondary"
                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                    <i class="ph-duotone ph-pencil-simple f-22"></i>
                                </a>
                            </li>
                            @if ($creditNote->isPending())
                            <li class="list-inline-item align-bottom me-2">
                                <a href="{{ route('credit-note-tax-invoice.complete-form', encrypt($creditNote->id)) }}" class="btn btn-sm btn-success"
                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('แนบไฟล์') }}">
                                    <i class="ph-duotone ph-file-plus f-18"></i> {{ __('แนบไฟล์') }}
                                </a>
                            </li>
                            @endif
                        @endcan
                        @if ($creditNote->attachment)
                            <li class="list-inline-item align-bottom me-2">
                                <a href="{{ asset('storage/upload/credit-note-tax-invoice/' . $creditNote->attachment) }}" class="btn btn-sm btn-outline-primary" target="_blank"
                                    data-bs-toggle="tooltip" data-bs-original-title="{{ __('Download') }}">
                                    <i class="ph-duotone ph-download-simple f-18"></i> {{ __('Download') }}
                                </a>
                            </li>
                        @endif
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('credit-note-tax-invoice.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('credit-note-tax-invoice.print', encrypt($creditNote->id)) }}" class="avtar avtar-s btn-link-secondary"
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
                .receipt-form { font-family: "Sarabun", "Angsana New", sans-serif; color: #000; line-height: 1.4; font-size: 13px; }
                .receipt-form .table-items { border-collapse: collapse; width: 100%; }
                .receipt-form .table-items th, .receipt-form .table-items td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
                .receipt-form .table-items th { background: #f5f5f5; font-weight: bold; text-align: center; }
                .receipt-form .col-no { width: 50px; text-align: center; }
                .receipt-form .col-desc { min-width: 200px; }
                .receipt-form .col-qty { width: 80px; text-align: center; }
                .receipt-form .col-price { width: 120px; text-align: right; }
                .receipt-form .col-amount { width: 120px; text-align: right; }
                @media print { .no-print, .action { display: none !important; } }
            </style>

            <div class="receipt-form">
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
                        <h5 class="fw-bold mb-2" style="font-size: 1.1rem;">{{ __('Credit note / Tax invoice') }}</h5>
                        <div class="d-inline-block border p-2 mb-1" style="font-size: 0.9rem;">สำนักงานใหญ่</div>
                        @if(!empty($settings['company_tax_id']))
                            <div class="d-inline-block border p-2 mb-1 ms-1" style="font-size: 0.85rem;">เลขประจำตัวผู้เสียภาษี : {{ $settings['company_tax_id'] }}</div>
                        @endif
                        <div class="d-flex justify-content-end gap-2 mt-1">
                            <div class="border p-1" style="font-size: 0.8rem;">เล่มที่ <span class="fw-bold">{{ $creditNote->book_no ?? '001' }}</span></div>
                            <div class="border p-1" style="font-size: 0.8rem;">เลขที่ <span class="fw-bold">{{ $creditNote->ref_no ?? 'CN' . $creditNote->credit_note_prefix_id }}</span></div>
                        </div>
                    </div>
                </div>

                <div class="border rounded p-3 mb-3">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <span class="fw-bold">วันที่ (Date):</span>
                            <span class="ms-1">{{ dateFormat($creditNote->receipt_date) }}</span>
                        </div>
                        @if($txt = $creditNote->getSourceInvoiceReferenceText())
                        <div class="col-12">
                            <span class="fw-bold">{{ __('Reference invoice (full document)') }}:</span>
                            <span class="ms-1">{{ $txt }}</span>
                        </div>
                        @endif
                        @if($txt = $creditNote->getSourceReceiptReferenceText())
                        <div class="col-12">
                            <span class="fw-bold">{{ __('Reference receipt') }}:</span>
                            <span class="ms-1">{{ $txt }}</span>
                        </div>
                        @endif
                        @if($creditNote->period_start_date || $creditNote->period_end_date)
                        <div class="col-md-6">
                            <span class="fw-bold">{{ __('Service period') }}:</span>
                            <span class="ms-1">
                                @if($creditNote->period_start_date){{ dateFormat($creditNote->period_start_date) }}@else—@endif
                                –
                                @if($creditNote->period_end_date){{ dateFormat($creditNote->period_end_date) }}@else—@endif
                            </span>
                        </div>
                        @endif
                        <div class="col-md-6">
                            <span class="fw-bold">{{ __('VAT') }}:</span>
                            <span class="ms-1">{{ ($creditNote->vat_included ?? true) ? __('With VAT') : __('Without VAT') }}</span>
                        </div>
                        <div class="col-12">
                            <span class="fw-bold">ชื่อลูกค้า (Cust. Name):</span>
                            <span class="ms-1">{{ $creditNote->getDisplayCustomerName() }}</span>
                        </div>
                        @if(trim($creditNote->display_main_site_label) !== '')
                        <div class="col-12">
                            <span class="fw-bold">{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }}:</span>
                            <span class="ms-1">{{ $creditNote->display_main_site_label }}</span>
                        </div>
                        @endif
                        <div class="col-12">
                            <span class="fw-bold">ที่อยู่ (Add):</span>
                            <span class="ms-1">{{ $creditNote->getDisplayCustomerAddress() }}</span>
                        </div>
                        <div class="col-md-6">
                            <span class="fw-bold">เลขประจำตัวผู้เสียภาษี:</span>
                            <span class="ms-1">{{ $creditNote->getDisplayCustomerTaxId() }}</span>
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
                        @foreach ($creditNote->items as $i => $group)
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td colspan="4">
                                    @if ($refText = $group->getInvoiceReferenceText())
                                        <div class="fw-bold mb-1">{{ $refText }}</div>
                                    @endif
                                    <span class="{{ $refText ? '' : 'fw-bold' }}">{{ $group->description }}</span>
                                </td>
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
                                @if($rcVatIncl)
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

                {{-- ชำระโดย + ลายเซ็น: เลย์เอาต์เดียวกับ receipt/print.blade.php --}}
                <div style="border: 1px solid #000; border-radius: 12px; padding: 15px 20px; margin-top: 8px; background: #f5f7fa;">
                    <div style="margin-bottom: 12px; display: flex; align-items: flex-end;">
                        <span style="margin-right: 15px; margin-bottom: 2px;">ชำระโดย</span>
                        <div style="display: flex; align-items: center; margin-right: 15px;">
                            <div style="width: 22px; height: 22px; border: 1px solid #000; border-radius: 50%; margin-right: 10px;"></div>
                            <span style="margin-bottom: 2px;">เงินสด</span>
                        </div>
                        <div style="display: flex; align-items: center; margin-right: 15px;">
                            <div style="width: 22px; height: 22px; border: 1px solid #000; border-radius: 50%; margin-right: 10px;"></div>
                            <span style="margin-bottom: 2px;">เช็คธนาคาร</span>
                        </div>
                        <span style="flex: 1; border-bottom: 1.5px dotted #000; margin-right: 10px;"></span>
                        <span style="margin-right: 10px; margin-bottom: 2px;">สาขา</span>
                        <span style="flex: 1; border-bottom: 1.5px dotted #000;"></span>
                    </div>

                    <div style="margin-bottom: 15px; display: flex; align-items: flex-end;">
                        <span style="margin-right: 5px; margin-bottom: 2px;">เลขที่</span>
                        <span style="width: 150px; border-bottom: 1.5px dotted #000; margin-right: 10px;"></span>
                        <span style="margin-right: 5px; margin-bottom: 2px;">จำนวนเงิน</span>
                        <span style="flex: 1; border-bottom: 1.5px dotted #000; margin-right: 10px;"></span>
                        <span style="margin-right: 20px; margin-bottom: 2px;">บาท</span>
                        <span style="margin-right: 5px; margin-bottom: 2px;">ลงวันที่</span>
                        <span style="width: 250px; border-bottom: 1.5px dotted #000;"></span>
                    </div>

                    <div style="margin-bottom: 15px; display: flex; justify-content: space-between;">
                        <div style="display: flex; align-items: flex-end; width: 45%;">
                            <span style="margin-right: 5px; margin-bottom: 2px; white-space: nowrap;">ผู้รับเงิน</span>
                            <span style="position: relative; flex: 1; min-height: 32px; margin-left: 6px; border-bottom: 1.5px dotted #000;">
                                @if ($creditNote->sign_recipient && \Illuminate\Support\Facades\Storage::disk('public')->exists($creditNote->sign_recipient))
                                    <img src="{{ asset('storage/' . ltrim($creditNote->sign_recipient, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                @endif
                            </span>
                        </div>
                        <div style="display: flex; align-items: flex-end; width: 45%;">
                            <span style="margin-right: 5px; margin-bottom: 2px; white-space: nowrap;">ผู้มีอำนาจลงนาม</span>
                            <span style="position: relative; flex: 1; min-height: 32px; margin-left: 6px; border-bottom: 1.5px dotted #000;">
                                @if ($creditNote->sign_authorized_signatory && \Illuminate\Support\Facades\Storage::disk('public')->exists($creditNote->sign_authorized_signatory))
                                    <img src="{{ asset('storage/' . ltrim($creditNote->sign_authorized_signatory, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                @endif
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; align-items: flex-end;">
                        <span style="margin-right: 5px; margin-bottom: 2px; white-space: nowrap;">ลูกค้า</span>
                        <span style="position: relative; width: 350px; max-width: 100%; min-height: 32px; margin-left: 6px; flex: 1; border-bottom: 1.5px dotted #000;">
                            @if ($creditNote->sign_customer && \Illuminate\Support\Facades\Storage::disk('public')->exists($creditNote->sign_customer))
                                <img src="{{ asset('storage/' . ltrim($creditNote->sign_customer, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                            @endif
                        </span>
                    </div>

                    @if ($creditNote->attachment)
                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed #000;">
                        <span style="font-weight: bold; margin-right: 8px;">ไฟล์แนบ:</span>
                        <a href="{{ asset('storage/upload/credit-note-tax-invoice/' . $creditNote->attachment) }}" target="_blank" style="color: #000; text-decoration: underline;">{{ $creditNote->attachment }}</a>
                    </div>
                    @endif
                </div>
            </div>
            @include('partials.finance-signatures', ['document' => $creditNote, 'signRoute' => 'credit-note-tax-invoice.signatures'])
        </div>
    </div>
@endsection
