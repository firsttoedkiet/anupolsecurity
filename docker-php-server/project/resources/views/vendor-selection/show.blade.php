@extends('layouts.app')

@section('page-title')
    {{ __('vendor_selection_menu') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor-selection.index') }}">{{ __('vendor_selection_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ $record->document_no }}</li>
    </ul>
@endsection

@section('content')
    @php
        $contactsRows = $record->contactsList();
        $evalRows = $record->evaluationsList();
    @endphp
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ $record->document_no }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        @if (Gate::check('create vendor evaluation record'))
                            <a href="{{ route('vendor-evaluation-record.create', ['link' => encrypt($record->id)]) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-report-analytics"></i> {{ __('vendor_eval_from_selection_btn') }}
                            </a>
                        @endif
                        <a href="{{ route('vendor-selection.print', encrypt($record->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit vendor selection'))
                            <a href="{{ route('vendor-selection.edit', encrypt($record->id)) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('vendor-selection.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <h6 class="text-muted">{{ __('vendor_selection_document_title') }}</h6>
                    <h6>{{ __('vendor_selection_section_vendor') }}</h6>
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('vendor_selection_field_company') }}</dt>
                        <dd class="col-sm-9">{{ $record->company_name }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_address') }}</dt>
                        <dd class="col-sm-9">{!! nl2br(e((string) ($record->address ?? ''))) ?: '—' !!}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_phone') }}</dt>
                        <dd class="col-sm-9">{{ $record->phone ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_fax') }}</dt>
                        <dd class="col-sm-9">{{ $record->fax ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_year_established') }}</dt>
                        <dd class="col-sm-9">{{ $record->year_established ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_business_type') }}</dt>
                        <dd class="col-sm-9">{{ $record->business_type ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_products_services') }}</dt>
                        <dd class="col-sm-9">{!! nl2br(e((string) ($record->products_services ?? ''))) ?: '—' !!}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_capacity') }}</dt>
                        <dd class="col-sm-9">{!! nl2br(e((string) ($record->capacity_description ?? ''))) ?: '—' !!}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_fb_line') }}</dt>
                        <dd class="col-sm-9">{{ $record->social_fb_line ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_score_grade') }}</dt>
                        <dd class="col-sm-9">{{ $record->score_grade ?: '—' }}</dd>
                    </dl>

                    <h6 class="mt-3">{{ __('vendor_selection_section_contacts') }}</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered mb-3">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('vendor_selection_col_contact_name') }}</th>
                                    <th>{{ __('vendor_selection_col_department') }}</th>
                                    <th>{{ __('vendor_selection_col_phone') }}</th>
                                    <th>{{ __('vendor_selection_col_email') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($contactsRows as $cr)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $cr['contact_name'] ?: '—' }}</td>
                                        <td>{{ $cr['department'] ?: '—' }}</td>
                                        <td>{{ $cr['phone'] ?: '—' }}</td>
                                        <td>{{ $cr['email'] ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h6>{{ __('vendor_selection_section_attachments') }}</h6>
                    <ul class="small">
                        <li>{{ __('vendor_selection_attach_certification') }}: {{ $record->attach_certification ? __('Yes') : '—' }}</li>
                        <li>{{ __('vendor_selection_attach_vat') }}: {{ $record->attach_vat ? __('Yes') : '—' }}</li>
                        <li>{{ __('vendor_selection_attach_id_card') }}: {{ $record->attach_id_card ? __('Yes') : '—' }}</li>
                        <li>{{ __('vendor_selection_attach_other') }}: {{ $record->attach_other ? __('Yes') : '—' }} @if ($record->attach_other_specify) ({{ $record->attach_other_specify }}) @endif</li>
                    </ul>

                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('vendor_selection_field_informant') }}</dt>
                        <dd class="col-sm-9">{{ $record->informant_name }}</dd>
                        <dt class="col-sm-3">{{ __('vendor_selection_field_informant_date') }}</dt>
                        <dd class="col-sm-9">{{ $record->informant_date?->format('d/m/Y') }}</dd>
                    </dl>

                    <h6 class="mt-3">{{ __('vendor_selection_section_evaluation') }}</h6>
                    <p class="small text-muted">{{ __('vendor_selection_eval_rule_note') }}</p>
                    <div class="table-responsive">
                        <table class="table table-bordered small">
                            <thead class="table-light">
                                <tr class="text-center">
                                    <th>{{ __('vendor_selection_eval_no') }}</th>
                                    <th>{{ __('vendor_selection_eval_criterion') }}</th>
                                    <th>{{ __('vendor_selection_eval_pass_col') }}</th>
                                    <th>{{ __('vendor_selection_eval_fail_col') }}</th>
                                    <th>{{ __('vendor_selection_eval_na_col') }}</th>
                                    <th>{{ __('vendor_selection_eval_remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($evalRows as $i => $ev)
                                    @php $critKey = 'vendor_selection_criterion_' . ($i + 1); @endphp
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ __($critKey) }}</td>
                                        <td class="text-center">{{ $ev['result'] === 'pass' ? '✓' : '' }}</td>
                                        <td class="text-center">{{ $ev['result'] === 'fail' ? '✓' : '' }}</td>
                                        <td class="text-center">{{ $ev['result'] === 'na' ? '✓' : '' }}</td>
                                        <td>{{ $ev['remarks'] ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h6>{{ __('vendor_selection_section_summary') }}</h6>
                    <p class="mb-1">{{ __('vendor_selection_selection_outcome_label') }}:
                        @if ($record->selection_result === 'pass')
                            <strong>{{ __('vendor_selection_summary_pass') }}</strong>
                        @elseif ($record->selection_result === 'fail')
                            <strong>{{ __('vendor_selection_summary_fail') }}</strong>
                        @else
                            —
                        @endif
                    </p>
                    <p class="mb-0">{{ __('vendor_selection_field_decision_reason') }}:</p>
                    <p class="mb-0">{!! nl2br(e((string) ($record->selection_reason ?? ''))) ?: '—' !!}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
