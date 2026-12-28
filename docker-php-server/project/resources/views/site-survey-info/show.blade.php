@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
@endphp

@section('page-title')
    {{ __('View') }} — {{ __('site survey info title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('site-survey-info.index') }}">{{ __('site survey info title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card mb-3 d-print-none">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('site survey info title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('site-survey-info.print', $record->id) }}" target="_blank" class="btn btn-sm btn-secondary"><i class="ti ti-printer"></i> {{ __('Print') }}</a>
                        @if (Gate::check('edit site survey info'))
                            <a href="{{ route('site-survey-info.edit', $record->id) }}" class="btn btn-sm btn-secondary"><i class="ti ti-edit"></i> {{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('site-survey-info.index') }}" class="btn btn-sm btn-light border">{{ __('Back') }}</a>
                    </div>
                </div>
            </div>

            <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
                <div class="small"><i class="ti ti-route text-primary me-1"></i> <strong>Workflow สำรวจหน้างาน (MK ↔ OP ↔ สายตรวจ):</strong> สถานะปัจจุบัน <span class="badge bg-primary">{{ $record->status }}</span></div>
                <a href="{{ route('marketing.v24.survey.show', $record->id) }}" class="btn btn-sm btn-primary">เปิดจัดการในหน้า Workflow →</a>
            </div>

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
            </style>

            <div class="overflow-auto">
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
                                    <div style="text-align: center; font-size: 15px; font-weight: bold; margin-bottom: 12px;">
                                        {{ __('site survey info title') }}
                                    </div>

                                    <div style="border: 1px solid #000; padding: 7px 10px; margin-bottom: 12px;">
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
                                            1 => ['l' => __('ssi_q1'), 'f' => filled($record->establishment_type) ? __($record->establishment_type) : ''],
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

                                    <div style="margin-top: 18px; border-top: 1px dashed transparent;"></div>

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

                                    <div style="margin-top: 8px; margin-bottom: 6px;">
                                        25. {{ __('ssi_q25') }}
                                    </div>

                                    <div style="border: 1px solid #000; height: 220px; margin-bottom: 16px; display: flex; align-items: center; justify-content: center; padding: 6px;">
                                        @if ($record->location_map_path && Storage::disk('public')->exists($record->location_map_path))
                                            <img src="{{ Storage::disk('public')->url($record->location_map_path) }}" alt="Map" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                        @endif
                                    </div>

                                    <div class="d-flex justify-content-center align-items-end" style="margin-top: 18px; margin-bottom: 12px;">
                                        <span class="me-2">{{ __('ssi_print_officer_prefix') }}</span>
                                        <div style="width: 220px; border-bottom: 1px dotted #000; text-align: center; position: relative; min-height: 24px;">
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
