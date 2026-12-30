@extends('layouts.app')

@section('page-title')
    {{ __('ใบรับของ') }} - {{ $gr->reference_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('goods-receipt.index') }}">{{ __('ใบรับของ') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
@include('partials.document-print-script')
@endpush

@section('content')
    @if (request()->boolean('embed'))
        {{-- WPF-02: แสดงในหน้าต่างตัวอย่าง จึงซ่อนเมนูและหัวหน้าเว็บ --}}
        <style>
            .pc-sidebar, .pc-header, .pc-footer, .page-header, .loader-bg, .action, .contextual-help { display: none !important; }
            .pc-container { margin: 0 !important; top: 0 !important; min-height: 0 !important; }
            .pc-container .pc-content { padding: 12px !important; }
        </style>
    @endif
    <div class="row" id="document-print" data-filename="{{ $gr->reference_no }}">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('goods-receipt.show', encrypt($gr->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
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
            @include('partials.print-company-letterhead', ['letterheadRowClass' => 'row align-items-start mb-3 pb-3'])

            @include('partials.standard-print-styles')
            <style>
                .paper-form { color: #000; line-height: 1.35; font-size: 16pt; }
                .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 5px; }
                .paper-label { white-space: nowrap; margin-right: 5px; }
                .paper-input { border-bottom: 1px dotted #000; padding: 0 5px; flex-grow: 1; min-width: 50px; }
                .table-black-border { border-collapse: collapse; width: 100%; }
                .table-black-border th, .table-black-border td { border: 1px solid #000 !important; padding: 4px 8px; }
                .table-black-border thead th { color: #000; }
                @media print { .no-print { display: none !important; } .card { border: none !important; box-shadow: none !important; } .card-body { padding: 0 !important; } }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form anupol-doc">
                    <h3 class="form-title anupol-doc-title">{{ __('ใบรับของ') }}</h3>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('เลขที่') }}</span>
                        <div class="paper-input" style="max-width: 200px;">{{ $gr->reference_no }}</div>
                        <span class="paper-label ms-3">{{ __('วันที่รับของ') }}</span>
                        <div class="paper-input" style="max-width: 120px;">{{ btDate($gr->receipt_date, 'd/m/Y') }}</div>
                        <span class="paper-label ms-3">{{ __('ผู้รับของ') }}</span>
                        <div class="paper-input" style="max-width: 150px;">{{ $gr->receivedByUser?->name ?? '-' }}</div>
                    </div>

                    @if ($gr->purchaseOrder)
                    <div class="paper-row mt-2">
                        <span class="paper-label">{{ __('อ้างอิง PO') }}</span>
                        <div class="paper-input" style="max-width: 200px;">{{ $gr->purchaseOrder->reference_no ?? $gr->purchaseOrder->document_no }}</div>
                    </div>
                    @endif

                    <table class="table table-black-border anupol-doc-table mt-3" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">{{ __('ลำดับ') }}</th>
                                <th style="text-align: center;">{{ __('รายการสินค้า') }}</th>
                                <th style="width: 80px; text-align: center;">{{ __('หน่วยนับ') }}</th>
                                <th style="width: 70px; text-align: center;">{{ __('จำนวนที่สั่ง') }}</th>
                                <th style="width: 70px; text-align: center;">{{ __('จำนวนที่รับ') }}</th>
                                <th style="width: 90px; text-align: center;">{{ __('ราคา/หน่วย') }}</th>
                                <th style="width: 110px; text-align: center;">{{ __('จำนวนเงิน') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($gr->items as $idx => $i)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $i->item_name }}</td>
                                    <td class="text-center">{{ $i->unit }}</td>
                                    <td class="text-center">{{ number_format($i->order_quantity, 0) }}</td>
                                    <td class="text-center">{{ number_format($i->received_quantity, 0) }}</td>
                                    <td class="anupol-doc-num">{{ number_format($i->unit_price, 2) }}</td>
                                    <td class="anupol-doc-num">{{ number_format($i->received_quantity * $i->unit_price, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6" style="text-align: right;">{{ __('รวมจำนวนเงิน') }}</td>
                                <td class="anupol-doc-num">{{ number_format($gr->total_received, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>

                    @if ($gr->notes)
                    <div class="mt-3">
                        <span class="paper-label">{{ __('หมายเหตุ') }}</span>
                        <span>{{ $gr->notes }}</span>
                    </div>
                    @endif

                    @php
                        // คนที่กดแทนผู้รับของไม่ได้เซ็นเอง จึงใช้เฉพาะลายเซ็นที่เก็บกับใบ ถ้าไม่มีแสดงชื่อ
                        $isReceived = $gr->status === 'received';
                        $receiverSlot = \App\Support\DocumentSignatureSlot::make(
                            __('ผู้รับของ'), $gr->receiver_signature, $isReceived ? $gr->receivedByUser : null,
                            $isReceived || $gr->receiver_signature ? $gr->receipt_date : null, null, $gr->receivedByUser?->name
                        );
                    @endphp
                    @include('partials.standard-signature-block', ['slots' => [$receiverSlot]])
                </div>
            </div>
        </div>
    </div>
@endsection
