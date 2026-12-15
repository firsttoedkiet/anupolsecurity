@extends('layouts.app')

@section('page-title')
    {{ __('สำรองจ่ายทั่วไป ค่าน้ำมัน') }} - {{ __('พิมพ์') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('reserve-money.index') }}">{{ __('เบิกเงินสำรองจ่าย') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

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
                            <a href="{{ route('reserve-money.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary"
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
                .paper-form {
                    font-family: "Sarabun", sans-serif;
                    color: #000;
                    line-height: 1.8;
                    position: relative;
                    font-size: 12px;
                }
                .paper-form table thead th { color: #000; }
                h3.form-title {
                    text-align: center;
                    text-decoration: underline;
                    font-weight: bold;
                    margin-bottom: 20px;
                    color: #2563eb;
                    border-bottom: 2px solid #2563eb;
                    padding-bottom: 8px;
                }
                .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
                .info-grid td { border: 1px solid #000; padding: 8px 10px; }
                .footer-note { margin-top: 15px; font-size: 11px; color: #dc2626; font-weight: bold; }
                .odometer-thumb { max-width: 60px; max-height: 45px; object-fit: cover; }
                @media print {
                    .no-print { display: none !important; }
                    .card { border: none !important; box-shadow: none !important; }
                    .card-body { padding: 0 !important; }
                }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">

                    <h3 class="form-title">{{ __('สำรองจ่ายทั่วไป ค่าน้ำมัน') }}</h3>

                    <table class="info-grid">
                        <tr>
                            <td style="width: 25%;"><strong>{{ __('ชื่อผู้ขอเบิก') }}</strong></td>
                            <td style="width: 25%;">{{ $record->requester_name }}</td>
                            <td style="width: 25%;"><strong>{{ __('วันที่') }}</strong></td>
                            <td style="width: 25%;">{{ dateFormatWithEra($record->reserve_date) }}</td>
                        </tr>
                        <tr>
                            <td><strong>{{ __('โอนเข้าบัญชี') }}</strong></td>
                            <td>{{ $record->transfer_account ?? '-' }}</td>
                            <td><strong>{{ __('เลขที่บัญชี') }}</strong></td>
                            <td>{{ $record->account_number ? formatBankAccountNumber($record->account_number) : '-' }}</td>
                        </tr>
                    </table>

                    <table class="table table-bordered mt-3" style="font-size: 11px;">
                        <thead>
                            <tr>
                                <th style="width: 40px;">{{ __('ลำดับ') }}</th>
                                <th style="width: 90px;">{{ __('วันที่สำรองจ่าย') }}</th>
                                <th>{{ __('รายการ') }}</th>
                                <th style="width: 90px;" class="text-end">{{ __('จำนวนเงิน') }}</th>
                                <th style="width: 120px;">{{ __('รายการปฏิบัติงาน') }}</th>
                                <th style="width: 90px;">{{ __('ตำบลต้นทาง') }}</th>
                                <th style="width: 90px;">{{ __('ตำบลปลายทาง') }}</th>
                                <th style="width: 60px;" class="text-center">{{ __('จำนวน กม.') }}</th>
                                <th style="width: 100px;">{{ __('รูปถ่ายไมล์รถต้นทางและปลายทาง') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($record->items as $idx => $item)
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td class="text-center">
                                    @if ($item->item_date)
                                        @php
                                            $d = \Carbon\Carbon::parse($item->item_date);
                                            $shortDate = $d->day . '/' . str_pad($d->month, 2, '0', STR_PAD_LEFT) . '/' . ($d->year + 543);
                                        @endphp
                                        {{ $shortDate }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $item->item_name ?? '-' }}</td>
                                <td class="text-end">{{ number_format($item->amount ?? 0, 2) }}</td>
                                <td>{{ $item->work_task ?? '-' }}</td>
                                <td>{{ $item->origin_district ?? '-' }}</td>
                                <td>{{ $item->destination_district ?? '-' }}</td>
                                <td class="text-center">{{ $item->distance_km ? number_format($item->distance_km, 2) : '-' }}</td>
                                <td class="text-center">
                                    @if ($item->odometer_photo)
                                    <img src="{{ asset('storage/upload/reserve-money/' . $item->odometer_photo) }}" alt="" class="odometer-thumb rounded border">
                                    @else
                                    -
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                            <tr style="font-weight: bold; background-color: #f9fafb;">
                                <td colspan="2" class="text-end">{{ __('จำนวนเงิน') }}</td>
                                <td></td>
                                <td class="text-end">{{ number_format($record->total_amount, 2) }}</td>
                                <td colspan="5"></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="footer-note">{{ __('หมายเหตุ : ต้องแนบหลักฐาน/ใบเสร็จ ทุก รูปถ่ายไมล์รถตำบลต้นทาง-ตำบลปลายทาง จนจบภารกิจ') }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
