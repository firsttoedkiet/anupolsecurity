@extends('layouts.app')

@section('page-title')
    {{ $creditNote->ref_no ?? 'CN' . $creditNote->credit_note_prefix_id }} - {{ __('Credit note / Tax invoice') }} - {{ __('พิมพ์') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('credit-note-tax-invoice.index') }}">{{ __('Credit note / Tax invoice') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@php
    $settings = settings();
    $totals = $creditNote->getTotals();
    $rcVatIncl = $totals['vat_included'] ?? true;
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
                            <a href="{{ route('credit-note-tax-invoice.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        @include('partials.finance-sign-button', ['document' => $creditNote, 'href' => route('credit-note-tax-invoice.show', encrypt($creditNote->id)) . '#signatures'])
                        @can('edit credit note tax invoice')
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('credit-note-tax-invoice.edit', encrypt($creditNote->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                <i class="ph-duotone ph-pencil-simple f-22"></i>
                            </a>
                        </li>
                        @if ($creditNote->isPending())
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary" data-bs-toggle="modal" data-bs-target="#attachFileModal"
                                title="{{ __('แนบไฟล์') }}">
                                <i class="ph-duotone ph-file-plus f-22"></i>
                            </a>
                        </li>
                        @endif
                        @endcan
                        @if ($creditNote->attachment)
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ asset('storage/upload/credit-note-tax-invoice/' . $creditNote->attachment) }}" class="avtar avtar-s btn-link-secondary" target="_blank"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Download') }}">
                                <i class="ph-duotone ph-download-simple f-22"></i>
                            </a>
                        </li>
                        @endif
                        <!-- <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('receipt.pdf', encrypt($creditNote->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('PDF') }}" target="_blank">
                                <i class="ph-duotone ph-file-pdf f-22"></i>
                            </a>
                        </li> -->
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
                .receipt-form { 
                    font-family: "Sarabun", "Angsana New", sans-serif; 
                    color: #000; 
                    line-height: 1.35; 
                    font-size: 12px; 
                }
                .receipt-form table thead th { color: #000; }
                @media print { 
                    .no-print, .action { display: none !important; }
                    body { background: #fff !important; }
                }
            </style>

            <div class="receipt-form">
                <!-- Header Block -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                    <!-- Left: Logo -->
                    <div style="flex-shrink: 0; text-align: center;">
                        <img src="{{ asset('upload/logo/favicon.png') }}"
                            style="max-height: 115px; width: auto; display: block;" alt="Logo">
                    </div>
                    <!-- Middle: Company Info -->
                    <div style="flex: 1; min-width: 0; padding-top: 4px;">
                        <div style="font-weight: bold; font-size: 14px;">{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จํากัด' }}</div>
                        <div style="font-weight: bold; font-size: 11px; margin-top: 1px;">SECURITY ANUPOL INTERGROUP CO., LTD.</div>
                        <div style="font-size: 10px; margin-top: 2px;">{{ $settings['company_address'] ?? '137/2 หมู่ที่ 15 ตำบลเมืองเก่า อำเภอเมืองขอนแก่น จังหวัดขอนแก่น 40000' }}@if(!empty($settings['company_phone'])) โทร. {{ $settings['company_phone'] }} @else โทร. 045042608 @endif</div>
                        <div style="font-size: 9px; margin-top: 1px;">137/2 Moo 15 Tambon Muang Kao , Amphur Muang, Khon Kaen , 40000 Tel. 043042608</div>
                    </div>
                    <!-- Right: Receipt Details -->
                    <div style="flex-shrink: 0; min-width: 200px; text-align: right; padding-top: 2px;">
                        <img src="{{ asset('upload/logo/sublogo-header.jpg') }}" style="max-height: 58px; width: auto; display: block; margin-left: auto; margin-bottom: 4px;" alt="GCL / UKAS Certification">
                        <div style="font-weight: bold; font-size: 15px; white-space: nowrap;">{{ __('Credit note / Tax invoice') }}</div>
                        <div style="border: 1.5px solid #000; border-radius: 6px; text-align: center; padding: 2px 4px; font-weight: bold; font-size: 13px; margin-top: 3px;">สำนักงานใหญ่</div>
                        <div style="border: 1.5px solid #000; border-radius: 6px; text-align: center; padding: 2px 4px; font-weight: bold; font-size: 11px; margin-top: 3px;">เลขประจำตัวผู้เสียภาษี : {{ $settings['company_tax_id'] ?? '0105552128523' }}</div>
                    </div>
                </div>

                <!-- Customer Section -->
                <div style="display: flex; justify-content: space-between; margin-top: 8px;">
                    <!-- Left Info -->
                    <div style="border: 1.5px solid #000; border-radius: 8px; padding: 6px 10px; width: 75%; display: flex; flex-direction: column; justify-content: center;">
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">วันที่ ( Date )</div>
                            <div style="margin-left: 4px;">{{ dateFormat($creditNote->receipt_date) }}</div>
                        </div>
                        @if($txt = $creditNote->getSourceReceiptReferenceText())
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">{{ __('Reference receipt') }} :</div>
                            <div style="margin-left: 4px;">{{ $txt }}</div>
                        </div>
                        @endif
                        @if($txt = $creditNote->getSourceInvoiceReferenceText())
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">{{ __('Reference invoice (full document)') }} :</div>
                            <div style="margin-left: 4px;">{{ $txt }}</div>
                        </div>
                        @endif
                        @if($creditNote->period_start_date || $creditNote->period_end_date)
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">{{ __('Service period') }} :</div>
                            <div style="margin-left: 4px;">
                                @if($creditNote->period_start_date){{ dateFormat($creditNote->period_start_date) }}@else—@endif
                                –
                                @if($creditNote->period_end_date){{ dateFormat($creditNote->period_end_date) }}@else—@endif
                            </div>
                        </div>
                        @endif
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">{{ __('VAT') }} :</div>
                            <div style="margin-left: 4px;">{{ ($creditNote->vat_included ?? true) ? __('With VAT') : __('Without VAT') }}</div>
                        </div>
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">ชื่อลูกค้า ( Cust.Name ) :</div>
                            <div style="flex: 1; min-width: 0; margin-left: 4px;">{{ $creditNote->getDisplayCustomerName() }}</div>
                        </div>
                        @if(trim($creditNote->display_main_site_label) !== '')
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">{{ __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)') }} :</div>
                            <div style="flex: 1; min-width: 0; margin-left: 4px;">{{ $creditNote->display_main_site_label }}</div>
                        </div>
                        @endif
                        <div style="display: flex; align-items: baseline; margin-bottom: 1px; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">ที่อยู่ ( Add ) :</div>
                            <div style="flex: 1; min-width: 0; margin-left: 4px;">{{ $creditNote->getDisplayCustomerAddress() }}</div>
                        </div>
                        <div style="display: flex; align-items: baseline; flex-wrap: nowrap;">
                            <div style="flex-shrink: 0; font-weight: bold; white-space: nowrap;">เลขประจำตัวผู้เสียภาษี :</div>
                            <div style="flex: 1; min-width: 0; margin-left: 4px;">{{ $creditNote->getDisplayCustomerTaxId() }}</div>
                        </div>
                    </div>
                    <!-- Right Info -->
                    <div style="width: 23%; display: flex; flex-direction: column; justify-content: space-between;">
                        <div style="border: 1.5px solid #000; border-radius: 8px; height: 45%; display: flex; align-items: center; justify-content: center;">
                            <span style="font-weight: bold; padding-right: 8px;">เล่มที่</span>
                            <span style="font-weight: bold;">{{ $creditNote->book_no ?? '001' }}</span>
                        </div>
                        <div style="border: 1.5px solid #000; border-radius: 8px; height: 45%; display: flex; align-items: center; justify-content: center;">
                            <span style="font-weight: bold; padding-right: 8px;">เลขที่</span>
                            <span style="font-weight: bold;">{{ $creditNote->ref_no ?? 'CN' . $creditNote->credit_note_prefix_id }}</span>
                        </div>
                    </div>
                </div>

                <!-- Items Table Section -->
                <table style="width: 100%; border-collapse: collapse; border: 2px solid #000; margin-top: 8px;">
                    <thead>
                        <tr style="border-bottom: 2px solid #000;">
                            <th style="border-right: 1px solid #000; padding: 4px; text-align: center; width: 7%;">ลำดับที่<br><span style="font-weight: normal; font-size: 10px;">No.</span></th>
                            <th style="border-right: 1px solid #000; padding: 4px; text-align: center; width: 48%;">รายการ<br><span style="font-weight: normal; font-size: 10px;">Description</span></th>
                            <th style="border-right: 1px solid #000; padding: 4px; text-align: center; width: 10%;">จำนวน<br><span style="font-weight: normal; font-size: 10px;">Unit</span></th>
                            <th style="border-right: 1px solid #000; padding: 4px; text-align: center; width: 15%;">ราคา/หน่วย<br><span style="font-weight: normal; font-size: 10px;">Unit Price</span></th>
                            <th style="padding: 4px; text-align: center; width: 20%;">จำนวนเงิน<br><span style="font-weight: normal; font-size: 10px;">Amount</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($creditNote->items as $i => $group)
                        <tr>
                            <td style="border-right: 1px solid #000; text-align: center; vertical-align: top; padding: 2px 4px;">{{ $i + 1 }}</td>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 2px 4px 2px 10px;">
                                @if ($group->is_deduction ?? false)
                                    <span style="font-weight: bold;">{{ __('รายการหัก') }}: </span>
                                @elseif ($refText = $group->getInvoiceReferenceText())
                                    <div style="font-weight: bold; margin-bottom: 2px;">{{ $refText }}</div>
                                @endif
                                {{ $group->description }}
                            </td>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 2px 4px;"></td>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 2px 4px;"></td>
                            <td style="vertical-align: top; padding: 2px 4px;"></td>
                        </tr>
                        @foreach ($group->children as $child)
                        <tr>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 1px 4px;"></td>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 1px 4px 1px 10px;">@if($child->is_deduction ?? false)(รายการหัก) @endif{{ $child->description }}</td>
                            <td style="border-right: 1px solid #000; text-align: center; vertical-align: top; padding: 1px 4px;">{{ number_format($child->quantity, 0) == $child->quantity ? number_format($child->quantity, 0) : number_format($child->quantity, 2) }}</td>
                            <td style="border-right: 1px solid #000; text-align: right; vertical-align: top; padding: 1px 4px;">{{ number_format($child->unit_price, 2) }}</td>
                            <td style="text-align: right; vertical-align: top; padding: 1px 4px;">@if($child->is_deduction ?? false)-@endif{{ number_format($child->amount, 2) }}</td>
                        </tr>
                        @endforeach
                        @if(!empty($group->notes))
                        <tr>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 1px 4px;"></td>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 1px 4px 1px 10px;">{{ $group->notes }}</td>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 1px 4px;"></td>
                            <td style="border-right: 1px solid #000; vertical-align: top; padding: 1px 4px;"></td>
                            <td style="vertical-align: top; padding: 1px 4px;"></td>
                        </tr>
                        @endif
                        @endforeach
                        
                        <!-- Empty space filler -->
                        <tr>
                            <td style="border-right: 1px solid #000; height: 100px;"></td>
                            <td style="border-right: 1px solid #000;"></td>
                            <td style="border-right: 1px solid #000;"></td>
                            <td style="border-right: 1px solid #000;"></td>
                            <td></td>
                        </tr>

                        <!-- Totals Section -->
                        <tr style="border-top: 1.5px solid #000;">
                            <td colspan="2" rowspan="{{ $rcVatIncl ? 3 : 2 }}" style="border-right: 1px solid #000;"></td>
                            <td colspan="2" style="border-right: 1px solid #000; padding: 3px 8px; font-weight: bold;">รวม SUB TOTAL</td>
                            <td style="text-align: right; padding: 3px 6px;">{{ number_format($totals['sub_total'], 2) }}</td>
                        </tr>
                        @if($rcVatIncl)
                        <tr>
                            <td colspan="2" style="border-right: 1px solid #000; padding: 3px 8px; font-weight: bold;">ภาษีมูลค่าเพิ่ม VAT ({{ number_format($totals['vat_rate'] * 100, 0) }}%)</td>
                            <td style="text-align: right; padding: 3px 6px; border-bottom: 2px solid #000;">{{ number_format($totals['vat_amount'], 2) }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td colspan="2" style="border-right: 1px solid #000; padding: 3px 8px; font-weight: bold;">จำนวนเงินทั้งสิ้น TOTAL AMOUNT</td>
                            <td style="text-align: right; padding: 3px 6px;">{{ number_format($totals['total_amount'], 2) }}</td>
                        </tr>

                        <!-- Text Amount Section -->
                        <tr style="border-top: 2px solid #000;">
                            <td colspan="5" style="padding: 6px 10px; font-weight: bold;">
                                (ตัวอักษร) {{ bahtText($totals['total_amount'], true) }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Bottom Footer Section -->
                <div style="border: 1px solid #000; border-radius: 12px; padding: 15px 20px; margin-top: 8px;">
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
        </div>
    </div>

    @if (\Auth::user()->can('edit credit note tax invoice') && $creditNote->isPending())
    <div class="modal fade" id="attachFileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('credit-note-tax-invoice.complete', encrypt($creditNote->id)) }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="redirect_to" value="print">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบไฟล์') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if ($creditNote->attachment)
                    <p class="text-muted small mb-2">{{ __('ไฟล์แนบปัจจุบัน') }}: {{ $creditNote->attachment }}</p>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">{{ __('แนบไฟล์') }} <span class="text-danger">*</span></label>
                        <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small class="text-muted">{{ __('รองรับไฟล์ PDF, JPG, PNG สูงสุด 5MB') }}</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-success">{{ __('แนบไฟล์') }}</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endsection
