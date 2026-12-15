@extends('layouts.app')

@section('page-title')
    {{ __('cvr_print_title') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('central-vehicle-request.index') }}">{{ __('cvr_document_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = @json('cvr-' . ($record->document_no ?? $record->id));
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
@php
    $cvrSigSrc = function (?string $path) {
        if ($path === null || $path === '') {
            return null;
        }
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    };
    $fmtTime = fn (?string $t) => ($t ?? '') !== '' ? $t : '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
    $fmtKmPr = fn ($k) => $k === null || $k === '' ? '............' : number_format((float) $k, 1);
    $tripDateThai = fn ($d) => $d ? \App\Models\CentralVehicleRequest::documentDateThaiLong($d) : '.................................';
@endphp
    <div id="document-print">
        <div class="print-fit">
        <div class="row">
            <div class="col-sm-12">
                <div class="d-print-none card mb-3 action">
                    <div class="card-body p-3">
                        <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                            <li class="list-inline-item me-2">
                                <a href="{{ route('central-vehicle-request.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                    <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                                </a>
                            </li>
                            <li class="list-inline-item">
                                <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" title="{{ __('Print') }}">
                                    <i class="ph-duotone ph-printer f-22"></i>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-sm-12">
                @include('partials.print-company-letterhead', [
                    'letterheadRowClass' => 'row align-items-start mb-3 pb-3 print-header',
                ])
                <style>
                    .paper-form { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; line-height: 1.5; font-size: 14px; }
                    h3.form-title { text-align: center; font-weight: 700; margin: 8px 0 14px; font-size: 18px; }
                    .paper-table { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 13px; }
                    .paper-table th, .paper-table td { border: 1px solid #000; padding: 8px 10px; vertical-align: top; }
                    .paper-table thead th { text-align: center; font-weight: 700; background: #f5f5f5; }
                    .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 8px; gap: 6px; }
                    .paper-label { white-space: nowrap; font-weight: 600; }
                    .paper-val { border-bottom: 1px dotted #000; flex: 1; min-width: 140px; min-height: 22px; word-break: break-word; }
                    .sig-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 20px; margin-top: 12px; }
                    .sig-box { border: 1px solid #000; padding: 10px; min-height: 120px; }
                    .sig-head { font-weight: 700; text-align: center; margin-bottom: 6px; font-size: 13px; }
                    .sig-img { text-align: center; min-height: 56px; margin: 6px 0; }
                    .sig-img img { max-height: 72px; }
                    .sig-line { margin-top: 4px; font-size: 12px; border-top: 1px dashed #ccc; padding-top: 4px; }
                    @page { size: A4; margin: 12mm; }
                    @media print {
                        html, body { margin: 0 !important; padding: 0 !important; }
                        .no-print { display: none !important; }
                        .print-fit { width: 100%; }
                        .print-header { margin-bottom: 6px !important; padding-bottom: 6px !important; }
                    }
                </style>
                <div class="card border-0 shadow-none bg-transparent">
                    <div class="card-body p-0 paper-form">
                        <h3 class="form-title">{{ __('cvr_print_title') }}</h3>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('เลขที่') }}</span>
                            <div class="paper-val" style="flex:0 0 120px">{{ $record->document_no }}</div>
                            <span class="paper-label ms-3">{{ __('cvr_field_request_date') }}</span>
                            <div class="paper-val">{{ \App\Models\CentralVehicleRequest::documentDateThaiLong($record->request_date) }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('cvr_field_address_to') }}</span>
                            <div class="paper-val">{{ $record->address_to }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('cvr_field_address_via') }}</span>
                            <div class="paper-val">{{ $record->address_via }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('cvr_field_requester_name') }}</span>
                            <div class="paper-val">{{ $record->requester_name }}</div>
                            <span class="paper-label ms-3">{{ __('cvr_field_requester_position') }}</span>
                            <div class="paper-val">{{ $record->requester_position }}</div>
                        </div>
                        <div class="paper-row mt-2">
                            <span class="paper-label">{{ __('cvr_field_destination') }}</span>
                            <div class="paper-val">{{ $record->destination }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('cvr_field_trip_purpose') }}</span>
                            <div class="paper-val">{{ $record->trip_purpose }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('cvr_field_passenger_count') }}</span>
                            <div class="paper-val" style="flex:0 0 120px;text-align:center">{{ $record->passenger_count ?? '—' }}</div>
                        </div>

                        <table class="paper-table">
                            <thead>
                                <tr>
                                    <th style="width:16%">{{ __('cvr_print_trip_phase') }}</th>
                                    <th style="width:34%">{{ __('cvr_field_date') }}</th>
                                    <th style="width:22%">{{ __('cvr_field_time') }}</th>
                                    <th style="width:28%">{{ __('cvr_field_odometer_km') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-center fw-bold">{{ __('cvr_section_travel_out') }}</td>
                                    <td>{!! $tripDateThai($record->depart_date) !!}</td>
                                    <td class="text-center">{!! $fmtTime($record->depart_time) !!}</td>
                                    <td class="text-center">{{ $fmtKmPr($record->depart_odometer_km) }}</td>
                                </tr>
                                <tr>
                                    <td class="text-center fw-bold">{{ __('cvr_section_travel_back') }}</td>
                                    <td>{!! $tripDateThai($record->return_date) !!}</td>
                                    <td class="text-center">{!! $fmtTime($record->return_time) !!}</td>
                                    <td class="text-center">{{ $fmtKmPr($record->return_odometer_km) }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <div class="paper-row mb-2">
                            <span class="paper-label fw-bold">{{ __('cvr_field_remarks') }}</span>
                        </div>
                        <div style="border:1px solid #000;min-height:48px;padding:8px;white-space:pre-wrap">{{ $record->remarks }}</div>

                        <div class="sig-grid">
                            <div class="sig-box">
                                <div class="sig-head">{{ __('cvr_sign_requester') }}</div>
                                <div class="sig-img">@php $u=$cvrSigSrc($record->signer_requester_signature); @endphp @if($u)<img src="{{ $u }}" alt=""> @endif </div>
                                <div class="sig-line">{{ __('cvr_sign_name_printed') }} {{ $record->signer_requester_name }}</div>
                                <div class="sig-line">{{ __('cvr_field_sign_date') }} {{ $record->signer_requester_date ? \App\Models\CentralVehicleRequest::documentDateThaiLong($record->signer_requester_date) : '—' }}</div>
                            </div>
                            <div class="sig-box">
                                <div class="sig-head">{{ __('cvr_sign_driver') }}</div>
                                <div class="sig-img">@php $u=$cvrSigSrc($record->signer_driver_signature); @endphp @if($u)<img src="{{ $u }}" alt=""> @endif </div>
                                <div class="sig-line">{{ __('cvr_sign_name_printed') }} {{ $record->signer_driver_name }}</div>
                                <div class="sig-line">{{ __('cvr_sign_position') }} {{ $record->signer_driver_position }}</div>
                                <div class="sig-line">{{ __('cvr_field_sign_date') }} {{ $record->signer_driver_date ? \App\Models\CentralVehicleRequest::documentDateThaiLong($record->signer_driver_date) : '—' }}</div>
                            </div>
                            <div class="sig-box">
                                <div class="sig-head">{{ __('cvr_sign_supervisor') }}</div>
                                <div class="sig-img">@php $u=$cvrSigSrc($record->signer_supervisor_signature); @endphp @if($u)<img src="{{ $u }}" alt=""> @endif </div>
                                <div class="sig-line">{{ __('cvr_sign_name_printed') }} {{ $record->signer_supervisor_name }}</div>
                                <div class="sig-line">{{ __('cvr_sign_position') }} {{ $record->signer_supervisor_position }}</div>
                                <div class="sig-line">{{ __('cvr_field_sign_date') }} {{ $record->signer_supervisor_date ? \App\Models\CentralVehicleRequest::documentDateThaiLong($record->signer_supervisor_date) : '—' }}</div>
                            </div>
                            <div class="sig-box">
                                <div class="sig-head">{{ __('cvr_sign_md') }}</div>
                                <div class="sig-img">@php $u=$cvrSigSrc($record->signer_md_signature); @endphp @if($u)<img src="{{ $u }}" alt=""> @endif </div>
                                <div class="sig-line">{{ __('cvr_sign_name_printed') }} {{ $record->signer_md_name }}</div>
                                <div class="sig-line">{{ __('cvr_sign_position') }} {{ $record->signer_md_position }}</div>
                                <div class="sig-line">{{ __('cvr_sign_company') }} {{ $record->signer_md_company_line }}</div>
                                <div class="sig-line">{{ __('cvr_field_sign_date') }} {{ $record->signer_md_date ? \App\Models\CentralVehicleRequest::documentDateThaiLong($record->signer_md_date) : '—' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
@endsection
