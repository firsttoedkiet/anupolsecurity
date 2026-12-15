@extends('layouts.app')

@section('page-title')
    {{ __('บันทึกบุคคลภายนอก') }} - {{ $record->record_date?->format('d/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('third-party-record.index') }}">{{ __('บันทึกบุคคลภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "third-party-record-" . ($record->record_date?->format("Y-m-d") ?? "record") }}';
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
    <div id="document-print">
        <div class="print-fit">
        <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('third-party-record.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        @if ($record->signed_attachment)
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ Storage::url('upload/third-party-record/' . $record->signed_attachment) }}" target="_blank" class="btn btn-secondary btn-sm"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('ดูไฟล์ที่แนบกลับ') }}">
                                <i class="ti ti-file"></i> {{ __('ไฟล์ที่แนบกลับ') }}
                            </a>
                        </li>
                        @elseif ($record->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($record->signatory_signature))
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->signatory_signature) }}" target="_blank" class="btn btn-secondary btn-sm"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('ลายเซ็นในเอกสาร') }}">
                                <i class="ti ti-signature"></i> {{ __('ลายเซ็นในเอกสาร') }}
                            </a>
                        </li>
                        @endif
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead')

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.4; font-size: 12px; }
                .report-table { font-size: 11px; margin-bottom: 6px !important; border-collapse: collapse; width: 100%; border: 1px solid #000; }
                .report-table th, .report-table td { vertical-align: middle !important; padding: 4px 6px !important; border: 1px solid #000 !important; }
                .report-table thead th { background: transparent; font-weight: normal; text-align: center; color: #000; }
                @page { size: A4 landscape; margin: 10mm; }
                @media print {
                    .no-print { display: none !important; }
                    html, body { margin: 0 !important; padding: 0 !important; }
                    .print-fit { transform: scale(1.0); transform-origin: top left; width: 100%; }
                    .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                    .card-body { padding: 0 !important; }
                    .print-page { page-break-inside: avoid !important; }
                }
            </style>

            <div class="card bg-white print-page">
                <div class="card-body p-2 paper-form">
                    @if ($record->title)
                    <div class="text-center mb-2">
                        <p class="mb-0 fw-bold">{{ $record->title }}</p>
                    </div>
                    @endif

                    <table class="report-table">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-center align-middle" style="width: 35px;">{{ __('ลำดับ') }}</th>
                                <th rowspan="2" class="text-center align-middle" style="width: 75px;">{{ __('วัน เดือน ปี') }}</th>
                                <th rowspan="2" class="text-center align-middle" style="width: 100px;">{{ __('ชื่อ-นามสกุล') }}</th>
                                <th rowspan="2" class="text-center align-middle" style="width: 100px;">{{ __('หมายเลขบัตรประชาชน') }}</th>
                                <th colspan="4" class="text-center">{{ __('ประเภทยานพาหนะ (1.รถยนต์ 2.จักรยานยนต์)') }}</th>
                                <th colspan="2" class="text-center">{{ __('เวลา') }}</th>
                                <th rowspan="2" class="text-center align-middle">{{ __('วัตถุประสงค์ที่ติดต่อ') }}</th>
                            </tr>
                            <tr>
                                <th style="width: 35px;">{{ __('1/2') }}</th>
                                <th style="width: 60px;">{{ __('ยี่ห้อ') }}</th>
                                <th style="width: 60px;">{{ __('ทะเบียน') }}</th>
                                <th style="width: 50px;">{{ __('สี') }}</th>
                                <th style="width: 50px;">{{ __('เข้า') }}</th>
                                <th style="width: 50px;">{{ __('ออก') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($record->entries && count($record->entries) > 0)
                                @foreach ($record->entries as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="text-center">{{ $item->entry_date?->format('d/m/Y') ?? '' }}</td>
                                    <td>{{ $item->full_name ?? '' }}</td>
                                    <td>{{ $item->id_card ?? '' }}</td>
                                    <td class="text-center">{{ $item->vehicle_type ?? '' }}</td>
                                    <td>{{ $item->vehicle_brand ?? '' }}</td>
                                    <td>{{ $item->vehicle_plate ?? '' }}</td>
                                    <td>{{ $item->vehicle_color ?? '' }}</td>
                                    <td class="text-center">{{ $item->time_in ?? '' }}</td>
                                    <td class="text-center">{{ $item->time_out ?? '' }}</td>
                                    <td>{{ $item->purpose ?? '' }}</td>
                                </tr>
                                @endforeach
                                @if (count($record->entries) < 15)
                                    @for ($i = 0; $i < (15 - count($record->entries)); $i++)
                                    <tr>
                                        <td class="text-center" style="height: 22px;">{{ count($record->entries) + $i + 1 }}</td>
                                        <td style="height: 22px;"></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                    @endfor
                                @endif
                            @else
                                @for ($i = 0; $i < 15; $i++)
                                <tr>
                                    <td class="text-center" style="height: 22px;">{{ $i + 1 }}</td>
                                    <td style="height: 22px;"></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                @endfor
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        </div>
        </div>
    </div>
@endsection
