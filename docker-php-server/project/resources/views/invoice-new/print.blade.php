{{-- cspell:ignore endsection --}}
@extends('layouts.app')

@section('page-title')
    {{ invoiceNewPrefix() . $invoice->invoice_prefix_id }} - {{ __('ใบวางบิล / แจ้งหนี้') }} - {{ __('พิมพ์') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('ใบวางบิล / แจ้งหนี้') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@php
    $settings = settings();
    $totals = $invoice->getTotals();
    $vatIncl = $totals['vat_included'] ?? true;
@endphp

@push('css-page')
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
@endpush

@push('script-page')
<script>
$(document).on('click', '.print', function() {
    $('.action').addClass('d-none');
    var printContents = document.getElementById('document-print').innerHTML;
    var originalContents = document.body.innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
    $('.action').removeClass('d-none');
});
</script>
@endpush

@section('content')
    <div class="row" id="document-print">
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
                        @include('partials.finance-sign-button', ['document' => $invoice, 'href' => route('invoice-new.show', encrypt($invoice->id)) . '#signatures'])
                        @can('edit invoice-new')
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('invoice-new.edit', encrypt($invoice->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                <i class="ph-duotone ph-pencil-simple f-22"></i>
                            </a>
                        </li>
                        @if ($invoice->isPending())
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary" data-bs-toggle="modal" data-bs-target="#attachFileModal"
                                title="{{ __('แนบไฟล์') }}">
                                <i class="ph-duotone ph-file-plus f-22"></i>
                            </a>
                        </li>
                        @endif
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
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <style>
                .invoice-new-form {
                    font-family: "Sarabun", "TH Sarabun New", "Angsana New", serif;
                    color: #000;
                    line-height: 1.4;
                    font-size: 11px;
                    max-width: 210mm;
                    min-height: 277mm;
                    margin: 0 auto;
                    background: #fff;
                    padding: 8mm 10mm;
                    box-shadow: 0 0 8px rgba(0,0,0,0.08);
                    display: flex;
                    flex-direction: column;
                    box-sizing: border-box;
                }
                .invoice-new-form table thead th { color: #000; }
                .inv-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-start;
                    gap: 8px;
                }
                .inv-header-logo img {
                    max-height: 95px;
                    width: auto;
                    display: block;
                }
                .inv-header-company {
                    flex: 1;
                    min-width: 0;
                    padding-top: 2px;
                }
                .inv-header-company .inv-co-name-th {
                    font-weight: bold;
                    font-size: 13px;
                    line-height: 1.3;
                    word-break: break-word;
                }
                .inv-header-company .inv-co-name-en {
                    font-weight: bold;
                    font-size: 10px;
                    margin-top: 1px;
                }
                .inv-header-company .inv-co-addr,
                .inv-header-company .inv-co-phone,
                .inv-header-company .inv-co-addr-en {
                    font-size: 9.5px;
                    line-height: 1.35;
                    margin-top: 2px;
                    word-break: break-word;
                    overflow-wrap: anywhere;
                }
                .inv-header-right {
                    flex: 0 0 200px;
                    max-width: 40%;
                    text-align: center;
                    padding-top: 0;
                }
                .inv-header-right .inv-doc-title {
                    font-weight: bold;
                    font-size: 13px;
                    line-height: 1.25;
                    margin-bottom: 4px;
                }
                .inv-header-right .inv-badge {
                    border: 1.5px solid #000;
                    border-radius: 6px;
                    text-align: center;
                    font-weight: bold;
                    margin-top: 3px;
                    padding: 2px 4px;
                    font-size: 11px;
                    word-break: break-word;
                }
                .inv-header-right .inv-tax-badge {
                    font-size: 10px;
                    padding: 3px 5px;
                    line-height: 1.3;
                }
                .inv-customer-block {
                    display: flex;
                    justify-content: space-between;
                    gap: 8px;
                    margin-top: 10px;
                }
                .inv-customer-box {
                    border: 1.5px solid #000;
                    border-radius: 8px;
                    padding: 8px 10px;
                    width: 74%;
                    min-width: 0;
                }
                .inv-book-boxes {
                    width: 24%;
                    min-width: 108px;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                    gap: 8px;
                }
                .inv-book-box {
                    border: 1.5px solid #000;
                    border-radius: 8px;
                    flex: 1;
                    min-height: 52px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-weight: bold;
                    padding: 6px 8px;
                    text-align: center;
                    line-height: 1.3;
                }
                .inv-field-row {
                    display: flex;
                    align-items: flex-start;
                    flex-wrap: wrap;
                    gap: 4px;
                    margin-bottom: 4px;
                }
                .inv-field-row:last-child { margin-bottom: 0; }
                .inv-field-label {
                    flex: 0 0 auto;
                    font-weight: bold;
                    white-space: nowrap;
                    font-size: 10.5px;
                    line-height: 1.35;
                }
                .inv-field-value {
                    flex: 1 1 0;
                    min-width: 0;
                    word-break: break-word;
                    overflow-wrap: anywhere;
                    line-height: 1.35;
                    font-size: 10.5px;
                }
                .inv-field-value--name {
                    font-size: 11px;
                    font-weight: 500;
                }
                .inv-items-section {
                    flex: 1 1 0;
                    display: flex;
                    flex-direction: column;
                    margin-top: 10px;
                    min-height: 0;
                }
                .inv-items-table-wrap {
                    flex: 1 1 auto;
                    min-height: 0;
                    display: flex;
                    flex-direction: column;
                }
                .inv-items-table {
                    width: 100%;
                    flex: 1 1 auto;
                    height: 100%;
                    border-collapse: collapse;
                    border: 2px solid #000;
                }
                .inv-items-table th,
                .inv-items-table td {
                    border-right: 1px solid #000;
                    vertical-align: top;
                }
                .inv-items-table th:last-child,
                .inv-items-table td:last-child { border-right: none; }
                .inv-items-table thead th {
                    padding: 5px 4px;
                    text-align: center;
                    border-bottom: 2px solid #000;
                    font-size: 10.5px;
                    line-height: 1.25;
                }
                .inv-items-table thead th span {
                    font-weight: normal;
                    font-size: 9px;
                }
                .inv-items-table tbody td {
                    padding: 3px 5px;
                    font-size: 10.5px;
                    line-height: 1.35;
                }
                .inv-items-table tbody td.inv-col-num,
                .inv-items-table tbody td.inv-col-qty,
                .inv-items-table tbody td.inv-col-price,
                .inv-items-table tbody td.inv-col-amount {
                    vertical-align: middle;
                }
                .inv-desc-lines {
                    display: block;
                    line-height: 1.4;
                }
                .inv-filler-row {
                    height: 100%;
                }
                .inv-filler-row td {
                    height: 100%;
                    padding: 0 !important;
                    vertical-align: top;
                }
                .inv-filler-spacer {
                    display: block;
                    min-height: 280px;
                    height: 100%;
                }
                .inv-totals-row,
                .inv-amount-text-row {
                    height: auto !important;
                }
                .inv-totals-row td {
                    padding: 2px 6px !important;
                    line-height: 1.15 !important;
                    vertical-align: middle !important;
                    font-weight: bold;
                    height: auto !important;
                }
                .inv-totals-row td.inv-totals-label {
                    text-align: left;
                    white-space: nowrap;
                }
                .inv-totals-row td.inv-totals-value {
                    text-align: right;
                }
                .inv-totals-row td.inv-totals-vat-value {
                    border-bottom: 2px solid #000;
                }
                .inv-amount-text-row td {
                    padding: 5px 10px !important;
                    line-height: 1.35 !important;
                    font-weight: bold;
                }
                .inv-footer-box {
                    border: 2px solid #000;
                    border-radius: 8px;
                    padding: 10px 14px;
                    margin-top: 10px;
                    font-size: 10.5px;
                    line-height: 1.4;
                    flex-shrink: 0;
                }
                @media print {
                    .no-print, .action { display: none !important; }
                    html, body {
                        background: #fff !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        width: 100%;
                    }
                    @page {
                        size: A4 portrait;
                        margin: 8mm 10mm;
                    }
                    .invoice-new-form {
                        max-width: none;
                        width: 100%;
                        min-height: 281mm;
                        margin: 0;
                        padding: 0;
                        box-shadow: none;
                        font-size: 10.5px;
                    }
                    .inv-header-logo img { max-height: 88px; }
                    .inv-header-right { flex: 0 0 175px; max-width: 36%; }
                    .inv-filler-spacer { min-height: 340px; }
                    .inv-customer-box { padding: 7px 9px; }
                }
            </style>

            <div class="invoice-new-form">
                <!-- Header Block -->
                <div class="inv-header">
                    <div class="inv-header-logo">
                        <img src="{{ asset('upload/logo/favicon.png') }}" alt="Logo">
                    </div>
                    <div class="inv-header-company">
                        <div class="inv-co-name-th">{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จํากัด' }}</div>
                        <div class="inv-co-name-en">SECURITY ANUPOL INTERGROUP CO., LTD.</div>
                        <div class="inv-co-addr">{{ $settings['company_address'] ?? '137/2 หมู่ที่ 15 ตำบลเมืองเก่า อำเภอเมืองขอนแก่น จังหวัดขอนแก่น 40000' }}</div>
                        @php
                            $companyPhone = trim((string) ($settings['company_phone'] ?? '043042608'));
                        @endphp
                        @if ($companyPhone !== '')
                        <div class="inv-co-phone">โทร. {{ $companyPhone }}</div>
                        @endif
                        <div class="inv-co-addr-en">
                            137/2 Moo 15 Tambon Muang Kao, Amphur Muang, Khon Kaen, 40000
                            @if ($companyPhone !== '')
                                Tel. {{ $companyPhone }}
                            @endif
                        </div>
                    </div>
                    <div class="inv-header-right">
                        <div class="inv-doc-title">ใบวางบิล / ใบแจ้งหนี้ / INVOICE</div>
                        <div class="inv-badge">สำนักงานใหญ่</div>
                        <div class="inv-badge inv-tax-badge">เลขประจำตัวผู้เสียภาษี : {{ $settings['company_tax_id'] ?? '0105552128523' }}</div>
                    </div>
                </div>

                <!-- Customer Section -->
                <div class="inv-customer-block">
                    <div class="inv-customer-box">
                        <div class="inv-field-row">
                            <span class="inv-field-label">วันที่ ( Date )</span>
                            <span class="inv-field-value">{{ dateFormatThaiBuddhist($invoice->invoice_date) }}</span>
                        </div>
                        <div class="inv-field-row">
                            <span class="inv-field-label">ชื่อลูกค้า ( Cust.Name ) :</span>
                            <span class="inv-field-value inv-field-value--name">{{ $invoice->getDisplayCustomerName() }}</span>
                        </div>
                        <div class="inv-field-row">
                            <span class="inv-field-label">ที่อยู่ ( Addr. ) :</span>
                            <span class="inv-field-value">{{ $invoice->getDisplayCustomerAddress() }}</span>
                        </div>
                        <div class="inv-field-row">
                            <span class="inv-field-label">เลขประจำตัวผู้เสียภาษี :</span>
                            <span class="inv-field-value">{{ $invoice->getDisplayCustomerTaxId() }}</span>
                        </div>
                    </div>
                    <div class="inv-book-boxes">
                        <div class="inv-book-box">
                            <span>เล่มที่</span>&nbsp;<span>{{ $invoice->book_no ?? '001' }}</span>
                        </div>
                        <div class="inv-book-box">
                            <span>เลขที่</span>&nbsp;<span>{{ $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id }}</span>
                        </div>
                    </div>
                </div>

                <!-- Items Table Section -->
                <div class="inv-items-section">
                <div class="inv-items-table-wrap">
                <table class="inv-items-table">
                    <thead>
                        <tr>
                            <th style="width: 7%;">ลำดับที่<br><span>No.</span></th>
                            <th style="width: 48%;">รายการ<br><span>Description</span></th>
                            <th style="width: 10%;">จำนวน<br><span>Unit</span></th>
                            <th style="width: 15%;">ราคา/หน่วย<br><span>Unit Price</span></th>
                            <th style="width: 20%;">จำนวนเงิน<br><span>Amount</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $printRowNo = 0; @endphp
                        @foreach ($invoice->items as $group)
                            @php
                                $children = $group->children;
                                $childCount = $children->count();
                            @endphp
                            @if ($childCount === 0)
                                @php $printRowNo++; @endphp
                                <tr>
                                    <td class="inv-col-num" style="text-align: center;">{{ $printRowNo }}</td>
                                    <td style="padding-left: 10px;">
                                        <span class="inv-desc-lines">{{ $group->description }}</span>
                                    </td>
                                    <td class="inv-col-qty"></td>
                                    <td class="inv-col-price"></td>
                                    <td class="inv-col-amount"></td>
                                </tr>
                            @else
                                @foreach ($children as $childIdx => $child)
                                    @php
                                        $descLines = [];
                                        if ($childIdx === 0 && trim((string) ($group->description ?? '')) !== '') {
                                            $descLines[] = $group->description;
                                        }
                                        $childText = trim(($child->is_deduction ? '(รายการหัก) ' : '') . (string) $child->description);
                                        if ($childText !== '') {
                                            $descLines[] = $childText;
                                        }
                                        if ($childIdx === $childCount - 1) {
                                            if (! empty($group->notes)) {
                                                $descLines[] = $group->notes;
                                            }
                                            if (! empty($group->notes_extra)) {
                                                $descLines[] = $group->notes_extra;
                                            }
                                        }
                                        $rowNumber = '';
                                        if ($childIdx === 0) {
                                            $printRowNo++;
                                            $rowNumber = (string) $printRowNo;
                                        }
                                    @endphp
                                    <tr>
                                        <td class="inv-col-num" style="text-align: center;">{{ $rowNumber }}</td>
                                        <td style="padding-left: 10px;">
                                            <span class="inv-desc-lines">{!! implode('<br>', array_map('e', $descLines)) !!}</span>
                                        </td>
                                        <td class="inv-col-qty" style="text-align: center;">
                                            {{ number_format($child->quantity, 0) == $child->quantity ? number_format($child->quantity, 0) : number_format($child->quantity, 2) }}
                                        </td>
                                        <td class="inv-col-price" style="text-align: right;">{{ number_format($child->unit_price, 2) }}</td>
                                        <td class="inv-col-amount" style="text-align: right;">@if($child->is_deduction)-@endif{{ number_format($child->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach

                        <!-- Empty space filler -->
                        <tr class="inv-filler-row">
                            <td><span class="inv-filler-spacer"></span></td>
                            <td><span class="inv-filler-spacer"></span></td>
                            <td><span class="inv-filler-spacer"></span></td>
                            <td><span class="inv-filler-spacer"></span></td>
                            <td><span class="inv-filler-spacer"></span></td>
                        </tr>

                        <!-- Totals Section -->
                        <tr class="inv-totals-row" style="border-top: 1.5px solid #000;">
                            <td colspan="2"></td>
                            <td colspan="2" class="inv-totals-label">รวม SUB TOTAL</td>
                            <td class="inv-totals-value">{{ number_format($totals['sub_total'], 2) }}</td>
                        </tr>
                        @if($vatIncl)
                        <tr class="inv-totals-row">
                            <td colspan="2"></td>
                            <td colspan="2" class="inv-totals-label">ภาษีมูลค่าเพิ่ม VAT ({{ number_format($totals['vat_rate'] * 100, 0) }}%)</td>
                            <td class="inv-totals-value inv-totals-vat-value">{{ number_format($totals['vat_amount'], 2) }}</td>
                        </tr>
                        @endif
                        <tr class="inv-totals-row">
                            <td colspan="2"></td>
                            <td colspan="2" class="inv-totals-label">จำนวนเงินทั้งสิ้น TOTAL AMOUNT</td>
                            <td class="inv-totals-value">{{ number_format($totals['total_amount'], 2) }}</td>
                        </tr>

                        <!-- Text Amount Section -->
                        <tr class="inv-amount-text-row" style="border-top: 2px solid #000;">
                            <td colspan="5">
                                (ตัวอักษร) {{ bahtText($totals['total_amount'], true) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
                </div>

                <!-- Bottom Footer Section -->
                <div class="inv-footer-box">
                    <div style="margin-bottom: 8px;">
                        <span style="font-weight: bold; margin-right: 8px;">กำหนดชำระเงินภายใน</span>
                        <span>....................../....................../......................</span>
                    </div>
                    <div style="margin-bottom: 14px;">
                        <div style="display: flex; align-items: flex-end; flex-wrap: wrap;">
                            <span style="font-weight: bold; margin-right: 8px;">ผู้รับนัดชำระเงิน</span>
                            <span style="position: relative; flex: 1; min-width: 160px; min-height: 36px; border-bottom: 1px dotted #000;">
                                @if ($invoice->sign_payment_appointment_receiver && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_payment_appointment_receiver))
                                    <img src="{{ asset('storage/' . ltrim($invoice->sign_payment_appointment_receiver, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 40px; max-width: 95%; object-fit: contain;">
                                @endif
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between;">
                        <div style="width: 33%;">
                            <div style="display: flex; align-items: flex-end; flex-wrap: nowrap;">
                                <span style="font-weight: bold; white-space: nowrap;">ผู้รับวางบิล</span>
                                <span style="position: relative; flex: 1; min-width: 40px; min-height: 32px; margin-left: 6px; border-bottom: 1px dotted #000;">
                                    @if ($invoice->sign_invoice_receiver && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_invoice_receiver))
                                        <img src="{{ asset('storage/' . ltrim($invoice->sign_invoice_receiver, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                            </div>
                            <div style="margin-top: 8px;">
                                <span style="font-weight: bold;">วันที่</span><span style="letter-spacing: 1px;">............./............/.............</span>
                            </div>
                        </div>
                        <div style="width: 33%;">
                            <div style="display: flex; align-items: flex-end; flex-wrap: nowrap;">
                                <span style="font-weight: bold; white-space: nowrap;">ผู้วางบิล</span>
                                <span style="position: relative; flex: 1; min-width: 40px; min-height: 32px; margin-left: 6px; border-bottom: 1px dotted #000;">
                                    @if ($invoice->sign_invoice_submitter && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_invoice_submitter))
                                        <img src="{{ asset('storage/' . ltrim($invoice->sign_invoice_submitter, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                            </div>
                            <div style="margin-top: 8px;">
                                <span style="font-weight: bold;">วันที่</span><span style="letter-spacing: 1px;">............./............/.............</span>
                            </div>
                        </div>
                        <div style="width: 30%;">
                            <div style="display: flex; align-items: flex-end; flex-wrap: nowrap;">
                                <span style="font-weight: bold; white-space: nowrap;">ผู้มีอำนาจลงนาม</span>
                                <span style="position: relative; flex: 1; min-width: 40px; min-height: 32px; margin-left: 6px; border-bottom: 1px dotted #000;">
                                    @if ($invoice->sign_authorized_signatory && \Illuminate\Support\Facades\Storage::disk('public')->exists($invoice->sign_authorized_signatory))
                                        <img src="{{ asset('storage/' . ltrim($invoice->sign_authorized_signatory, '/')) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 36px; max-width: 95%; object-fit: contain;">
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                    @if ($invoice->attachment)
                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed #000;">
                        <span style="font-weight: bold; margin-right: 8px;">ไฟล์แนบ:</span>
                        <a href="{{ asset('storage/upload/invoice-new/' . $invoice->attachment) }}" target="_blank" style="color: #000; text-decoration: underline;">{{ $invoice->attachment }}</a>
                    </div>
                    @endif
                </div>

            </div>
        </div>
    </div>

    @if (\Auth::user()->can('edit invoice-new') && $invoice->isPending())
    <div class="modal fade" id="attachFileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                {!! \Collective\Html\FormFacade::open(['route' => ['invoice-new.complete', encrypt($invoice->id)], 'method' => 'post', 'enctype' => 'multipart/form-data']) !!}
                <input type="hidden" name="redirect_to" value="print">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบไฟล์') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if ($invoice->attachment)
                    <p class="text-muted small mb-2">{{ __('ไฟล์แนบปัจจุบัน') }}: {{ $invoice->attachment }}</p>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">{{ __('แนบไฟล์') }} <span class="text-danger">*</span></label>
                        {!! \Collective\Html\FormFacade::file('attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) !!}
                        <small class="text-muted">{{ __('รองรับไฟล์ PDF, JPG, PNG สูงสุด 5MB') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-success">{{ __('แนบไฟล์') }}</button>
                </div>
                {!! \Collective\Html\FormFacade::close() !!}
            </div>
        </div>
    </div>
    @endif
@endsection

