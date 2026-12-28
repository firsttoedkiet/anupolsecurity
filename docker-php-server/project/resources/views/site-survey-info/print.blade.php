@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
@endphp

@section('page-title')
    {{ __('site survey info title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('site-survey-info.index') }}">{{ __('site survey info title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('site-survey-info.show', $record->id) }}">{{ __('View') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.ssi-print-btn', function () {
            $('.ssi-print-action').addClass('d-none');
            var printContents = document.getElementById('ssi-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.ssi-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 ssi-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('site-survey-info.show', $record->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary ssi-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="ssi-print-root">
                <style>
                    .ssi-doc-wrapper {
                        font-family: 'Sarabun', 'TH Sarabun New', sans-serif;
                        font-size: 13px;
                        color: #000;
                        line-height: 1.35;
                    }
                    .ssi-doc-wrapper .ssi-print-letterhead img {
                        max-height: 72px !important;
                        width: auto !important;
                    }
                    .ssi-doc-wrapper .dotted-ans {
                        border-bottom: 1px dotted #000;
                        min-height: 1.15em;
                        padding: 0 4px;
                        white-space: pre-wrap;
                        word-break: break-word;
                    }
                    .ssi-doc-wrapper .ssi-q-row {
                        margin-bottom: 5px;
                    }
                    .ssi-doc-wrapper .ssi-q-row.--multi {
                        margin-bottom: 3px;
                    }
                    .ssi-doc-wrapper .ssi-extra-line {
                        margin-bottom: 5px;
                    }
                    @media print {
                        @page { size: A4 portrait; margin: 8mm; }
                        body { background: #fff !important; }
                        .ssi-doc-wrapper {
                            box-shadow: none !important;
                            padding: 0 !important;
                            margin: 0 !important;
                            max-width: 100% !important;
                            font-size: 10.5pt !important;
                            line-height: 1.32 !important;
                        }
                        .ssi-doc-wrapper .ssi-print-letterhead img {
                            max-height: 52px !important;
                        }
                        .ssi-doc-wrapper .ssi-title {
                            font-size: 13pt !important;
                            margin-bottom: 8px !important;
                        }
                        .ssi-doc-wrapper .ssi-header-box {
                            padding: 6px 8px !important;
                            margin-bottom: 8px !important;
                        }
                        .ssi-doc-wrapper .ssi-map-box {
                            height: 180px !important;
                            margin-bottom: 10px !important;
                            padding: 5px !important;
                        }
                        .ssi-doc-wrapper .ssi-sign-block {
                            margin-top: 12px !important;
                            margin-bottom: 8px !important;
                        }
                        .ssi-doc-wrapper .ssi-sign-line {
                            width: 200px !important;
                            min-height: 20px !important;
                        }
                        .ssi-doc-wrapper .ssi-sign-line img {
                            max-height: 36px !important;
                        }
                        .page-break-before { page-break-before: always !important; }
                    }
                </style>

                <div class="ssi-doc-wrapper mx-auto" style="max-width: 210mm; background: #fff; padding: 10mm; box-shadow: 0 0 10px rgba(0,0,0,0.1);">
                    <table style="width: 100%; border-collapse: collapse; border: none;">
                        <thead>
                            <tr>
                                <td style="border: none; padding: 0;">
                                    <div class="ssi-print-letterhead" style="margin-bottom: 6px;">
                                        @include('partials.print-company-letterhead-settings', [
                                            'letterheadLogoMaxHeight' => '72px',
                                            'letterheadCertMaxHeight' => '36px',
                                        ])
                                        <div style="border-bottom: 1px solid #000; margin-top: 8px;"></div>
                                    </div>
                                </td>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="border: none; padding: 0;">
                                    <div class="ssi-title" style="text-align: center; font-size: 15px; font-weight: bold; margin-bottom: 12px;">
                                        {{ __('site survey info title') }}
                                        @if ($record->survey_no)
                                            <span style="font-weight: normal; font-size: 12px; margin-left: 8px;">({{ $record->survey_no }})</span>
                                        @endif
                                    </div>

                                    <div class="ssi-header-box" style="border: 1px solid #000; padding: 7px 10px; margin-bottom: 12px;">
                                        <div class="d-flex align-items-baseline" style="margin-bottom: 4px;">
                                            <span class="me-2">{{ __('ssi_field_establishment_name') }}</span>
                                            <span class="flex-grow-1 text-center dotted-ans">{{ $record->establishment_name }}</span>
                                            <span class="ms-3 me-2">{{ __('ssi_field_survey_date') }}</span>
                                            <span class="text-center dotted-ans" style="width: 150px;">{{ $record->survey_date?->format('d/m/Y') }}</span>
                                        </div>
                                        <div class="d-flex align-items-baseline" style="margin-bottom: 4px;">
                                            <span class="me-2">{{ __('ssi_field_location') }}</span>
                                            <span class="flex-grow-1 text-start dotted-ans">{{ $record->location }}</span>
                                        </div>
                                        <div class="d-flex align-items-baseline" style="margin-bottom: 4px;">
                                            <span class="me-2">{{ __('ssi_field_employer_representative') }}</span>
                                            <span class="flex-grow-1 text-center dotted-ans">{{ $record->employer_representative }}</span>
                                            <span class="ms-3 me-2">{{ __('ssi_field_representative_phone') }}</span>
                                            <span class="text-center dotted-ans" style="width: 150px;">{{ $record->representative_phone }}</span>
                                        </div>
                                        <div class="d-flex align-items-baseline">
                                            <span class="me-2">{{ __('ssi_field_contact_person') }}</span>
                                            <span class="flex-grow-1 text-center dotted-ans">{{ $record->contact_person }}</span>
                                            <span class="ms-3 me-2">{{ __('ssi_field_contact_phone') }}</span>
                                            <span class="text-center dotted-ans" style="width: 150px;">{{ $record->contact_phone }}</span>
                                        </div>
                                    </div>

                                    @php
                                        $questions1 = [
                                            1 => ['l' => __('ssi_q1'), 'f' => $record->establishment_type],
                                            2 => ['l' => __('ssi_q2'), 'f' => $record->area_size],
                                            3 => ['l' => __('ssi_q3'), 'f' => $record->building_percentage_info, 'lines' => 2],
                                            4 => ['l' => __('ssi_q4'), 'f' => $record->entrance_exit_info, 'lines' => 2],
                                            5 => ['l' => __('ssi_q5'), 'f' => $record->restricted_areas, 'lines' => 2],
                                            6 => ['l' => __('ssi_q6'), 'f' => $record->fence_wall_details],
                                            7 => ['l' => __('ssi_q7'), 'f' => $record->building_count],
                                            8 => ['l' => __('ssi_q8'), 'f' => $record->energy_source],
                                            9 => ['l' => __('ssi_q9'), 'f' => $record->resident_employee_count],
                                            10 => ['l' => __('ssi_q10'), 'f' => $record->security_guard_count],
                                            11 => ['l' => __('ssi_q11'), 'f' => $record->property_loss_history],
                                            12 => ['l' => __('ssi_q12'), 'f' => $record->internal_construction_status],
                                            13 => ['l' => __('ssi_q13'), 'f' => $record->external_connection_details],
                                            14 => ['l' => __('ssi_q14'), 'f' => $record->local_influence_impact],
                                            15 => ['l' => __('ssi_q15'), 'f' => $record->establishment_policy, 'lines' => 2],
                                        ];
                                    @endphp

                                    @foreach($questions1 as $num => $q)
                                        <div class="d-flex align-items-baseline ssi-q-row {{ isset($q['lines']) && $q['lines'] == 2 ? '--multi' : '' }}">
                                            <span class="me-2">{{ $num }}. {{ $q['l'] }}</span>
                                            <span class="flex-grow-1 text-start dotted-ans">{{ $q['f'] }}</span>
                                        </div>
                                        @if(isset($q['lines']) && $q['lines'] == 2)
                                        <div class="d-flex align-items-baseline ssi-extra-line">
                                            <span class="flex-grow-1 dotted-ans"></span>
                                        </div>
                                        @endif
                                    @endforeach

                                    <!-- Page Break -->
                                    <div class="page-break-before" style="margin-top: 18px;"></div>

                                    <div style="margin-top: 6px; margin-bottom: 6px; font-weight: bold; font-size: 13px;">
                                        {{ __('site survey info section security') }}
                                    </div>

                                    @php
                                        $questions2 = [
                                            16 => ['l' => __('ssi_q16'), 'f' => $record->barrier_use],
                                            17 => ['l' => __('ssi_q17'), 'f' => $record->lighting],
                                            18 => ['l' => __('ssi_q18'), 'f' => $record->communication],
                                            19 => ['l' => __('ssi_q19'), 'f' => $record->alarm_system],
                                            20 => ['l' => __('ssi_q20'), 'f' => $record->training_focus],
                                            21 => ['l' => __('ssi_q21'), 'f' => $record->person_vehicle_control],
                                            22 => ['l' => __('ssi_q22'), 'f' => $record->inspection_measures, 'lines' => 2],
                                            23 => ['l' => __('ssi_q23'), 'f' => $record->record_keeping, 'lines' => 2],
                                            24 => ['l' => __('ssi_q24'), 'f' => $record->vulnerable_points, 'lines' => 2],
                                        ];
                                    @endphp

                                    @foreach($questions2 as $num => $q)
                                        <div class="d-flex align-items-baseline ssi-q-row {{ isset($q['lines']) && $q['lines'] == 2 ? '--multi' : '' }}">
                                            <span class="me-2">{{ $num }}. {{ $q['l'] }}</span>
                                            <span class="flex-grow-1 text-start dotted-ans">{{ $q['f'] }}</span>
                                        </div>
                                        @if(isset($q['lines']) && $q['lines'] == 2)
                                        <div class="d-flex align-items-baseline ssi-extra-line">
                                            <span class="flex-grow-1 dotted-ans"></span>
                                        </div>
                                        @endif
                                    @endforeach

                                    {{-- CMK-08: Guard Headcount, Shifts, GPS & Recommended Equipment Summary --}}
                                    @php
                                        $printEquipItems = is_array($record->equipment_items) ? $record->equipment_items : [];
                                        $hasOperationalSummary = $record->guard_headcount
                                            || filled($record->shift_info)
                                            || filled($record->special_points)
                                            || ($record->latitude && $record->longitude)
                                            || filled($record->equipment_notes)
                                            || filled($record->survey_result_notes)
                                            || count($printEquipItems) > 0;
                                    @endphp
                                    @if ($hasOperationalSummary)
                                        <div style="margin-top: 10px; margin-bottom: 6px; font-weight: bold; font-size: 13px;">
                                            {{ __('สรุปกำลังพล กะการทำงาน พิกัด และอุปกรณ์หน้างาน') }}
                                        </div>
                                        <div class="ssi-header-box" style="border: 1px solid #000; padding: 6px 8px; margin-bottom: 10px;">
                                            <div class="d-flex align-items-baseline" style="margin-bottom: 4px;">
                                                <span class="me-2">{{ __('จำนวนกำลังพลที่ต้องการ') }}:</span>
                                                <span class="text-center dotted-ans" style="width: 110px;">{{ $record->guard_headcount ? ($record->guard_headcount . ' ' . __('นาย')) : '-' }}</span>
                                                <span class="ms-3 me-2">{{ __('กะการทำงาน') }}:</span>
                                                <span class="flex-grow-1 text-start dotted-ans">{{ $record->shift_info ?: '-' }}</span>
                                            </div>
                                            <div class="d-flex align-items-baseline" style="margin-bottom: 4px;">
                                                <span class="me-2">{{ __('พิกัด GPS') }}:</span>
                                                <span class="text-start dotted-ans" style="width: 210px;">{{ ($record->latitude && $record->longitude) ? ($record->latitude . ', ' . $record->longitude) : '-' }}</span>
                                                <span class="ms-3 me-2">{{ __('จุดพิเศษหน้างาน') }}:</span>
                                                <span class="flex-grow-1 text-start dotted-ans">{{ $record->special_points ?: '-' }}</span>
                                            </div>
                                            @if (filled($record->survey_result_notes))
                                                <div class="d-flex align-items-baseline" style="margin-bottom: 4px;">
                                                    <span class="me-2">{{ __('หมายเหตุเพิ่มเติม') }}:</span>
                                                    <span class="flex-grow-1 text-start dotted-ans">{{ $record->survey_result_notes }}</span>
                                                </div>
                                            @endif
                                            @if (count($printEquipItems) > 0)
                                                <div style="margin-top: 6px; font-weight: bold; font-size: 12px; margin-bottom: 4px;">
                                                    {{ __('รายการอุปกรณ์ที่แนะนำสำหรับหน่วยงาน') }}
                                                </div>
                                                <table style="width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 4px;">
                                                    <thead>
                                                        <tr>
                                                            <th style="border: 1px solid #000; padding: 3px 6px; width: 45px; text-align: center;">{{ __('ลำดับ') }}</th>
                                                            <th style="border: 1px solid #000; padding: 3px 6px; text-align: left;">{{ __('รายการอุปกรณ์') }}</th>
                                                            <th style="border: 1px solid #000; padding: 3px 6px; width: 80px; text-align: center;">{{ __('จำนวน') }}</th>
                                                            <th style="border: 1px solid #000; padding: 3px 6px; width: 80px; text-align: center;">{{ __('หน่วย') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($printEquipItems as $eqIdx => $eqRow)
                                                            <tr>
                                                                <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;">{{ $eqIdx + 1 }}</td>
                                                                <td style="border: 1px solid #000; padding: 3px 6px;">{{ $eqRow['name'] ?? '-' }}</td>
                                                                <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;">{{ (int) ($eqRow['quantity'] ?? 1) }}</td>
                                                                <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;">{{ $eqRow['unit'] ?? __('ชิ้น') }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @endif
                                            @if (filled($record->equipment_notes))
                                                <div class="d-flex align-items-baseline">
                                                    <span class="me-2">{{ __('อุปกรณ์เพิ่มเติม') }}:</span>
                                                    <span class="flex-grow-1 text-start dotted-ans">{{ $record->equipment_notes }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    <div style="margin-top: 8px; margin-bottom: 6px;">
                                        25. {{ __('ssi_q25') }}
                                    </div>

                                    <div class="ssi-map-box" style="border: 1px solid #000; height: 220px; margin-bottom: 16px; display: flex; align-items: center; justify-content: center; padding: 6px;">
                                        @if ($record->location_map_path && Storage::disk('public')->exists($record->location_map_path))
                                            <img src="{{ Storage::disk('public')->url($record->location_map_path) }}" alt="Map" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                        @endif
                                    </div>

                                    <div class="d-flex justify-content-center align-items-end ssi-sign-block" style="margin-top: 18px; margin-bottom: 12px;">
                                        <span class="me-2">{{ __('ssi_print_officer_prefix') }}</span>
                                        <div class="ssi-sign-line" style="width: 220px; border-bottom: 1px dotted #000; text-align: center; position: relative; min-height: 24px;">
                                            @if ($record->surveyor_signature_image && Storage::disk('public')->exists($record->surveyor_signature_image))
                                                <img src="{{ Storage::disk('public')->url($record->surveyor_signature_image) }}" style="max-height: 40px; position: absolute; bottom: 2px; left: 50%; transform: translateX(-50%);">
                                            @elseif($record->surveyor_name)
                                                <span style="position: absolute; bottom: 2px; left: 0; right: 0;">{{ $record->surveyor_name }}</span>
                                            @endif
                                        </div>
                                        <span class="ms-2">{{ __('ผู้สำรวจ') }}</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
