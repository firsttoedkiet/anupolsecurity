@extends('layouts.app')

@section('page-title')
    {{ __('Lead Details') }} #{{ $lead->id }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.pipeline.index') }}">{{ __('Lead Tracking') }}</a></li>
    <li class="breadcrumb-item active">#{{ $lead->id }}</li>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ $lead->company_name }}</h5>
                    <span class="badge bg-primary">{{ __($statusOptions[$lead->status ?? 'new'] ?? ($lead->status ?? 'new')) }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-2 small">
                        <div class="col-md-6"><strong>{{ __('Subject') }}:</strong> {{ $lead->subject }}</div>
                        <div class="col-md-6"><strong>{{ __('Place Type') }}:</strong> {{ __(\Illuminate\Support\Str::headline($lead->place_type ?? '')) }}</div>
                        <div class="col-md-6"><strong>{{ __('Contact Name') }}:</strong> {{ $lead->name }}</div>
                        <div class="col-md-6"><strong>{{ __('Phone') }}:</strong> {{ $lead->phone }}</div>
                        <div class="col-md-6"><strong>{{ __('Lead Channel') }}:</strong> {{ __($channelOptions[$lead->lead_channel ?? 'website'] ?? ($lead->lead_channel ?? 'website')) }}</div>
                        <div class="col-md-6"><strong>{{ __('Last Contacted') }}:</strong> {{ $lead->last_contacted_at?->format('d/m/Y H:i') ?? '-' }}</div>
                        <div class="col-12 mt-2">
                            <strong>{{ __('Message') }}:</strong>
                            <p class="mb-0 text-muted">{{ $lead->message ?: '-' }}</p>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex flex-wrap gap-2">
                        @if ($lead->converted_client_id)
                            <a href="{{ route('client.show', $lead->converted_client_id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ti ti-user me-1"></i>{{ __('Open Client') }} #{{ $lead->converted_client_id }}
                            </a>
                        @endif
                        @if ($lead->converted_quotation_id && \Illuminate\Support\Facades\Route::has('quotation.show'))
                            <a href="{{ route('quotation.show', $lead->converted_quotation_id) }}" class="btn btn-sm btn-outline-info">
                                <i class="ti ti-file-text me-1"></i>{{ __('Open Quotation') }} #{{ $lead->converted_quotation_id }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Billing Status (Accounting)') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-2 text-center mb-3">
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('Status') }}</div>
                            <div class="fw-semibold">{{ __($billingSummary['billing_status_label']) }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('Invoices') }}</div>
                            <div class="fw-semibold">{{ $billingSummary['invoice_count'] }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('Receipts') }}</div>
                            <div class="fw-semibold">{{ $billingSummary['receipt_count'] }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small">{{ __('Received Amount') }}</div>
                            <div class="fw-semibold text-success">{{ number_format((float) $billingSummary['received_amount'], 2) }}</div>
                        </div>
                    </div>
                    @if (!$billingSummary['has_client'])
                        <div class="text-muted small">{{ __('Link a client record below to view invoice and receipt status from Accounting.') }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Follow-up Logs') }} ({{ $followUpLogs->count() }})</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('marketing.pipeline.follow-up.store', $lead->id) }}" class="mb-4">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="followup_channel">{{ __('Channel') }}</label>
                                <select name="channel" id="followup_channel" class="form-control basic-select" required>
                                    @foreach ($channelOptions as $key => $label)
                                        <option value="{{ $key }}">{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="followup_contacted_at">{{ __('Contacted At') }}</label>
                                <input type="datetime-local" name="contacted_at" id="followup_contacted_at" class="form-control"
                                    value="{{ now()->format('Y-m-d\TH:i') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="followup_next_date">{{ __('Next Follow-up Date') }}</label>
                                <input type="date" name="next_follow_up_date" id="followup_next_date" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="followup_outcome">{{ __('Outcome') }}</label>
                                <textarea name="outcome" id="followup_outcome" class="form-control" rows="2" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="followup_next_action">{{ __('Next Action') }}</label>
                                <input type="text" name="next_action" id="followup_next_action" class="form-control">
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-success">
                                    <i class="ti ti-plus me-1"></i>{{ __('Log Follow-up') }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle advance-datatable-logs">
                            <thead>
                                <tr>
                                    <th>{{ __('Date') }}</th>
                                    <th>{{ __('Channel') }}</th>
                                    <th>{{ __('Outcome') }}</th>
                                    <th>{{ __('Next Follow-up') }}</th>
                                    <th>{{ __('By') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($followUpLogs as $log)
                                    <tr>
                                        <td>{{ $log->contacted_at?->format('d/m/Y H:i') ?? $log->created_at?->format('d/m/Y H:i') }}</td>
                                        <td>{{ __($channelOptions[$log->channel] ?? ($log->channel ?? '-')) }}</td>
                                        <td>
                                            <div>{{ $log->outcome }}</div>
                                            @if ($log->next_action)
                                                <div class="text-muted small">{{ __('Next') }}: {{ $log->next_action }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $log->next_follow_up_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $log->contactedByUser?->name ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Update Stage & Assignment') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('marketing.pipeline.update-stage', $lead->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label" for="stage_channel">{{ __('Lead Channel') }}</label>
                            <select name="lead_channel" id="stage_channel" class="form-control basic-select">
                                @foreach ($channelOptions as $key => $label)
                                    <option value="{{ $key }}" {{ ($lead->lead_channel ?? 'website') === $key ? 'selected' : '' }}>
                                        {{ __($label) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_status">{{ __('Follow-up Status') }}</label>
                            <select name="status" id="stage_status" class="form-control basic-select">
                                @foreach ($statusOptions as $key => $label)
                                    <option value="{{ $key }}" {{ ($lead->status ?? 'new') === $key ? 'selected' : '' }}>
                                        {{ __($label) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_deal_stage">{{ __('Follow-up Stage') }}</label>
                            <select name="deal_stage" id="stage_deal_stage" class="form-control basic-select">
                                <option value="">{{ __('Select Stage') }}</option>
                                @foreach ($stageOptions as $key => $label)
                                    <option value="{{ $key }}" {{ ($lead->deal_stage ?? '') === $key ? 'selected' : '' }}>
                                        {{ __($label) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_assigned_to">{{ __('Assigned To') }}</label>
                            <select name="assigned_to" id="stage_assigned_to" class="form-control basic-select">
                                <option value="">{{ __('Unassigned Staff') }}</option>
                                @foreach ($staffUsers as $staff)
                                    <option value="{{ $staff->id }}" {{ (int) ($lead->assigned_to ?? 0) === (int) $staff->id ? 'selected' : '' }}>
                                        {{ $staff->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label" for="stage_follow_up_date">{{ __('Follow-up Date') }}</label>
                                <input type="date" name="follow_up_date" id="stage_follow_up_date" class="form-control"
                                    value="{{ $lead->follow_up_date?->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="stage_visit_date">{{ __('Client Visit Date') }}</label>
                                <input type="date" name="visit_date" id="stage_visit_date" class="form-control"
                                    value="{{ $lead->visit_date?->format('Y-m-d') }}">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_converted_client_id">{{ __('Converted Client') }}</label>
                            <select name="converted_client_id" id="stage_converted_client_id" class="form-control basic-select">
                                <option value="">{{ __('None') }}</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}" {{ (int) ($lead->converted_client_id ?? 0) === (int) $client->id ? 'selected' : '' }}>
                                        #{{ $client->id }} - {{ $client->users?->name ?? $client->contact_person ?? (__('Client') . ' #' . $client->id) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_converted_quotation_id">{{ __('Converted Quotation') }}</label>
                            <select name="converted_quotation_id" id="stage_converted_quotation_id" class="form-control basic-select">
                                <option value="">{{ __('None') }}</option>
                                @foreach ($quotations as $qt)
                                    <option value="{{ $qt->id }}" {{ (int) ($lead->converted_quotation_id ?? 0) === (int) $qt->id ? 'selected' : '' }}>
                                        #{{ $qt->id }} {{ $qt->quotation_id ?? '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_lost_reason">{{ __('Lost Reason') }}</label>
                            <textarea name="lost_reason" id="stage_lost_reason" class="form-control" rows="2">{{ $lead->lost_reason }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="stage_response_note">{{ __('Response Note') }}</label>
                            <textarea name="response_note" id="stage_response_note" class="form-control" rows="2">{{ $lead->response_note }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="ti ti-device-floppy me-1"></i>{{ __('Save Lead Update') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
