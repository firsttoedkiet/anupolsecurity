@extends('layouts.app')

@section('page-title')
    {{ __('vendor_selection_document_title') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor-selection.index') }}">{{ __('vendor_selection_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = @json('vs-' . ($record->document_no ?? $record->id));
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
                            <li class="list-inline-item me-2">
                                <a href="{{ route('vendor-selection.show', encrypt($record->id)) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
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
                    .paper-form { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; line-height: 1.45; font-size: 13px; }
                    .paper-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 11px; }
                    .paper-table th, .paper-table td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; word-break: break-word; }
                    .paper-table thead th { text-align: center; font-weight: 700; }
                    h3.form-title { text-align: center; font-weight: 700; margin: 10px 0 14px; font-size: 17px; }
                    .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 8px; gap: 6px; }
                    .paper-label { white-space: nowrap; font-weight: 600; }
                    .paper-val { border-bottom: 1px dotted #000; flex: 1; min-width: 120px; min-height: 22px; }
                    .chk { display: inline-block; width: 13px; height: 13px; border: 1px solid #000; margin-right: 4px; vertical-align: middle; text-align: center; line-height: 11px; font-size: 10px; }
                    @page { size: A4; margin: 10mm; }
                    @media print {
                        html, body { margin: 0 !important; padding: 0 !important; }
                        .no-print { display: none !important; }
                        .print-header { margin-bottom: 4px !important; padding-bottom: 4px !important; }
                    }
                </style>
                <div class="card border-0 shadow-none bg-transparent">
                    <div class="card-body p-0 paper-form">
                        <h3 class="form-title">{{ __('vendor_selection_document_title') }}</h3>
                        <p class="text-center small mb-2">{{ __('เลขที่') }}: {{ $record->document_no }}</p>

                        <p class="fw-bold mb-1">{{ __('vendor_selection_section_vendor') }}</p>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('vendor_selection_field_company') }}</span>
                            <div class="paper-val">{{ $record->company_name }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('vendor_selection_field_address') }}</span>
                            <div class="paper-val" style="width:100%; flex: 1 1 100%; min-height: 48px;">{!! nl2br(e((string) ($record->address ?? ''))) !!}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('vendor_selection_field_phone') }}</span>
                            <div class="paper-val">{{ $record->phone }}</div>
                            <span class="paper-label">{{ __('vendor_selection_field_year_established') }}</span>
                            <div class="paper-val" style="flex:0 0 100px">{{ $record->year_established }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('vendor_selection_field_business_type') }}</span>
                            <div class="paper-val">{{ $record->business_type }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('vendor_selection_field_products_services') }}</span>
                            <div class="paper-val" style="width:100%; flex: 1 1 100%; min-height:44px">{!! nl2br(e((string) ($record->products_services ?? ''))) !!}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label">{{ __('vendor_selection_field_capacity') }}</span>
                            <div class="paper-val">{!! nl2br(e((string) ($record->capacity_description ?? ''))) !!}</div>
                        </div>

                        <p class="fw-bold mt-3 mb-1">{{ __('vendor_selection_section_contacts') }}</p>
                        <table class="paper-table">
                            <thead>
                                <tr>
                                    <th style="width:32px">#</th>
                                    <th>{{ __('vendor_selection_col_contact_name') }}</th>
                                    <th>{{ __('vendor_selection_col_department') }}</th>
                                    <th>{{ __('vendor_selection_col_phone') }}</th>
                                    <th>{{ __('vendor_selection_col_email') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($contacts as $cr)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ $cr['contact_name'] }}</td>
                                        <td>{{ $cr['department'] }}</td>
                                        <td>{{ $cr['phone'] }}</td>
                                        <td>{{ $cr['email'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <p class="fw-bold mb-1">{{ __('vendor_selection_section_attachments') }}</p>
                        <div class="mb-1"><span class="chk">{{ $record->attach_certification ? '✓' : '' }}</span> {{ __('vendor_selection_attach_certification') }}</div>
                        <div class="mb-1"><span class="chk">{{ $record->attach_vat ? '✓' : '' }}</span> {{ __('vendor_selection_attach_vat') }}</div>
                        <div class="mb-1"><span class="chk">{{ $record->attach_id_card ? '✓' : '' }}</span> {{ __('vendor_selection_attach_id_card') }}</div>
                        <div class="mb-2">
                            <span class="chk">{{ $record->attach_other ? '✓' : '' }}</span> {{ __('vendor_selection_attach_other') }}
                            @if ($record->attach_other_specify)<span> — {{ $record->attach_other_specify }}</span>@endif
                        </div>

                        <div class="paper-row">
                            <span class="paper-label">{{ __('vendor_selection_field_informant') }}</span>
                            <div class="paper-val">{{ $record->informant_name }}</div>
                            <span class="paper-label">{{ __('vendor_selection_field_informant_date') }}</span>
                            <div class="paper-val" style="flex:0 0 140px">{{ $record->informant_date ? \App\Models\VendorSelection::documentDateThaiLong($record->informant_date) : '' }}</div>
                        </div>

                        <p class="fw-bold mt-3 mb-1">{{ __('vendor_selection_section_evaluation') }}</p>
                        <p class="small mb-2">{{ __('vendor_selection_eval_rule_note') }}</p>
                        <table class="paper-table">
                            <thead>
                                <tr>
                                    <th style="width:28px">{{ __('vendor_selection_eval_no') }}</th>
                                    <th>{{ __('vendor_selection_eval_criterion') }}</th>
                                    <th style="width:36px">{{ __('vendor_selection_eval_pass_col') }}</th>
                                    <th style="width:40px">{{ __('vendor_selection_eval_fail_col') }}</th>
                                    <th style="width:44px">{{ __('vendor_selection_eval_na_col') }}</th>
                                    <th style="width:22%">{{ __('vendor_selection_eval_remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($evaluations as $i => $ev)
                                    @php $critKey = 'vendor_selection_criterion_' . ($i + 1); @endphp
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td>{{ __($critKey) }}</td>
                                        <td class="text-center">{{ ($ev['result'] ?? '') === 'pass' ? '✓' : '' }}</td>
                                        <td class="text-center">{{ ($ev['result'] ?? '') === 'fail' ? '✓' : '' }}</td>
                                        <td class="text-center">{{ ($ev['result'] ?? '') === 'na' ? '✓' : '' }}</td>
                                        <td>{{ $ev['remarks'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <p class="fw-bold mt-2 mb-1">{{ __('vendor_selection_section_summary') }}</p>
                        <div class="mb-2">{{ __('vendor_selection_selection_outcome_label') }}:
                            @if ($record->selection_result === 'pass')
                                <strong>{{ __('vendor_selection_summary_pass') }}</strong>
                            @elseif ($record->selection_result === 'fail')
                                <strong>{{ __('vendor_selection_summary_fail') }}</strong>
                            @else
                                —
                            @endif
                        </div>
                        <p class="fw-bold mb-1">{{ __('vendor_selection_field_decision_reason') }}</p>
                        <div class="border border-dark p-2 mb-0" style="min-height:72px; white-space: pre-wrap;">{{ $record->selection_reason }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
