@extends('layouts.app')

@section('page-title')
    {{ __('cvr_document_menu') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('central-vehicle-request.index') }}">{{ __('cvr_document_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ $record->document_no }}</li>
    </ul>
@endsection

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
        $fmtTime = fn (?string $t) => $t ? $t : '—';
        $fmtKm = fn (?float $k) => $k === null ? '—' : number_format($k, 1);
    @endphp
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ $record->document_no }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('central-vehicle-request.print', encrypt($record->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit central vehicle request'))
                            <a href="{{ route('central-vehicle-request.edit', encrypt($record->id)) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('central-vehicle-request.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('cvr_field_request_date') }}</dt>
                        <dd class="col-sm-9">{{ $record->request_date?->format('d/m/Y') }}</dd>
                        <dt class="col-sm-3">{{ __('cvr_field_address_to') }}</dt>
                        <dd class="col-sm-9">{{ $record->address_to ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('cvr_field_address_via') }}</dt>
                        <dd class="col-sm-9">{{ $record->address_via ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('cvr_field_requester_name') }}</dt>
                        <dd class="col-sm-9">{{ $record->requester_name }}</dd>
                        <dt class="col-sm-3">{{ __('cvr_field_requester_position') }}</dt>
                        <dd class="col-sm-9">{{ $record->requester_position ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('cvr_field_destination') }}</dt>
                        <dd class="col-sm-9">{{ $record->destination }}</dd>
                        <dt class="col-sm-3">{{ __('cvr_field_trip_purpose') }}</dt>
                        <dd class="col-sm-9">
                            @if (($record->trip_purpose ?? '') !== '')
                                {!! nl2br(e((string) $record->trip_purpose)) !!}
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-sm-3">{{ __('cvr_field_passenger_count') }}</dt>
                        <dd class="col-sm-9">{{ $record->passenger_count ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('cvr_section_travel_out') }}</dt>
                        <dd class="col-sm-9">
                            {{ __('cvr_field_date') }}: {{ $record->depart_date?->format('d/m/Y') ?? '—' }} —
                            {{ __('cvr_field_time') }}: {{ $fmtTime($record->depart_time) }} —
                            {{ __('cvr_field_odometer_km') }}: {{ $fmtKm($record->depart_odometer_km === null ? null : (float) $record->depart_odometer_km) }}
                        </dd>
                        <dt class="col-sm-3">{{ __('cvr_section_travel_back') }}</dt>
                        <dd class="col-sm-9">
                            {{ __('cvr_field_date') }}: {{ $record->return_date?->format('d/m/Y') ?? '—' }} —
                            {{ __('cvr_field_time') }}: {{ $fmtTime($record->return_time) }} —
                            {{ __('cvr_field_odometer_km') }}: {{ $fmtKm($record->return_odometer_km === null ? null : (float) $record->return_odometer_km) }}
                        </dd>
                        <dt class="col-sm-3">{{ __('cvr_field_remarks') }}</dt>
                        <dd class="col-sm-9">
                            @if (($record->remarks ?? '') !== '')
                                {!! nl2br(e((string) $record->remarks)) !!}
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                    <hr>
                    <h6 class="text-primary">{{ __('cvr_section_signatures') }}</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <p class="mb-1 fw-semibold">{{ __('cvr_sign_requester') }}</p>
                            @if (($u = $cvrSigSrc($record->signer_requester_signature)))
                                <p class="mb-1"><img src="{{ $u }}" alt="" class="border rounded bg-white" style="max-height:72px;"></p>
                            @endif
                            <p class="small mb-0">{{ __('cvr_sign_name_printed') }} {{ $record->signer_requester_name ?: '—' }}</p>
                            <p class="small">{{ __('cvr_field_sign_date') }} {{ $record->signer_requester_date?->format('d/m/Y') ?: '—' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1 fw-semibold">{{ __('cvr_sign_driver') }}</p>
                            @if (($u = $cvrSigSrc($record->signer_driver_signature)))
                                <p class="mb-1"><img src="{{ $u }}" alt="" class="border rounded bg-white" style="max-height:72px;"></p>
                            @endif
                            <p class="small mb-0">{{ __('cvr_sign_name_printed') }} {{ $record->signer_driver_name ?: '—' }}</p>
                            <p class="small mb-0">{{ __('cvr_sign_position') }} {{ $record->signer_driver_position ?: '—' }}</p>
                            <p class="small">{{ __('cvr_field_sign_date') }} {{ $record->signer_driver_date?->format('d/m/Y') ?: '—' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1 fw-semibold">{{ __('cvr_sign_supervisor') }}</p>
                            @if (($u = $cvrSigSrc($record->signer_supervisor_signature)))
                                <p class="mb-1"><img src="{{ $u }}" alt="" class="border rounded bg-white" style="max-height:72px;"></p>
                            @endif
                            <p class="small mb-0">{{ __('cvr_sign_name_printed') }} {{ $record->signer_supervisor_name ?: '—' }}</p>
                            <p class="small mb-0">{{ __('cvr_sign_position') }} {{ $record->signer_supervisor_position ?: '—' }}</p>
                            <p class="small">{{ __('cvr_field_sign_date') }} {{ $record->signer_supervisor_date?->format('d/m/Y') ?: '—' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1 fw-semibold">{{ __('cvr_sign_md') }}</p>
                            @if (($u = $cvrSigSrc($record->signer_md_signature)))
                                <p class="mb-1"><img src="{{ $u }}" alt="" class="border rounded bg-white" style="max-height:72px;"></p>
                            @endif
                            <p class="small mb-0">{{ __('cvr_sign_name_printed') }} {{ $record->signer_md_name ?: '—' }}</p>
                            <p class="small mb-0">{{ __('cvr_sign_position') }} {{ $record->signer_md_position ?: '—' }}</p>
                            <p class="small mb-0">{{ __('cvr_sign_company') }} {{ $record->signer_md_company_line ?: '—' }}</p>
                            <p class="small">{{ __('cvr_field_sign_date') }} {{ $record->signer_md_date?->format('d/m/Y') ?: '—' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
