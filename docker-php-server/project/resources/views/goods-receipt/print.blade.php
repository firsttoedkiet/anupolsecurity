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
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ $gr->reference_no }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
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

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.8; font-size: 12px; }
                .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 5px; }
                .paper-label { white-space: nowrap; margin-right: 5px; }
                .paper-input { border-bottom: 1px dotted #000; padding: 0 5px; flex-grow: 1; min-width: 50px; }
                .table-black-border { border-collapse: collapse; width: 100%; }
                .table-black-border th, .table-black-border td { border: 1px solid #000 !important; padding: 4px 8px; }
                .table-black-border thead th { color: #000; }
                @media print { .no-print { display: none !important; } .card { border: none !important; box-shadow: none !important; } .card-body { padding: 0 !important; } }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    <h3 class="form-title" style="text-align: center; text-decoration: underline; font-weight: bold; margin-bottom: 20px;">{{ __('ใบรับของ') }}</h3>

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

                    <table class="table table-black-border mt-3" style="font-size: 12px; margin-bottom: 0;">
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
                                    <td class="text-center">{{ number_format($i->unit_price, 2) }}</td>
                                    <td class="text-center">{{ number_format($i->received_quantity * $i->unit_price, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6" style="text-align: right;">{{ __('รวมจำนวนเงิน') }}</td>
                                <td class="text-center">{{ number_format($gr->total_received, 2) }}</td>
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
                        $sigSrc = function (?string $path) {
                            if ($path === null || $path === '') {
                                return null;
                            }
                            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                                return null;
                            }

                            return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
                        };
                    @endphp
                    <div class="row mt-4">
                        <div class="col-6">
                            <div class="d-flex align-items-end mb-3 flex-wrap">
                                <span class="paper-label">{{ __('ลงชื่อผู้รับของ') }}</span>
                                @if ($src = $sigSrc($gr->receiver_signature))
                                    <span style="display: inline-block; margin: 0 4px;"><img src="{{ $src }}" alt="" style="max-height: 56px; max-width: 220px; vertical-align: bottom;"></span>
                                @else
                                    <span class="paper-input" style="min-width: 150px;">{{ $gr->status === 'received' ? $gr->receivedByUser?->name : '' }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="d-flex align-items-end mb-3">
                                <span class="paper-label">{{ __('วันที่') }}</span>
                                <span class="paper-input" style="min-width: 100px;">{{ btDate($gr->receipt_date, 'd/m/Y') ?? '' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
