@extends('layouts.app')

@section('page-title')
    {{ __('Marketing Daily Dashboard') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('Marketing Daily Dashboard') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-teal">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('Contracts Due for Billing') }}</div>
                        <div class="mkt-stat-value">
                            {{ number_format($billingDueContracts->count()) }}<span class="mkt-stat-unit">{{ __('items') }}</span>
                        </div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-file-invoice"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-amber">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('Pending Personnel Requests') }}</div>
                        <div class="mkt-stat-value">
                            {{ number_format($pendingPersonnelRequests->count()) }}<span class="mkt-stat-unit">{{ __('items') }}</span>
                        </div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-users"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-sky">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('Pending Quotations') }}</div>
                        <div class="mkt-stat-value">
                            {{ number_format($pendingQuotations->count()) }}<span class="mkt-stat-unit">{{ __('items') }}</span>
                        </div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-file-text"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-danger">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('Expiring Contracts') }} ({{ $expiryDays }} {{ __('days') }})</div>
                        <div class="mkt-stat-value">
                            {{ number_format($expiringContracts->count()) }}<span class="mkt-stat-unit">{{ __('items') }}</span>
                        </div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-calendar-event"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.dashboard') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1" for="billing_day">{{ __('Billing Cycle Day') }}</label>
                    <select name="billing_day" id="billing_day" class="form-control basic-select">
                        <option value="">{{ __('ทุกรอบวางบิลหลัก (วันที่ 1–5, 15, 18, 25–31)') }}</option>
                        @for ($d = 1; $d <= 31; $d++)
                            <option value="{{ $d }}" {{ (int) ($selectedBillingDay ?? 0) === $d ? 'selected' : '' }}>
                                {{ __('Day') }} {{ $d }}
                                @if (in_array($d, $highlightDays, true))
                                    ({{ __('Cycle') }})
                                @endif
                            </option>
                        @endfor
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1" for="expiry_days">{{ __('Expiry Window') }}</label>
                    <select name="expiry_days" id="expiry_days" class="form-control basic-select">
                        @foreach ([30, 60, 90, 120, 180] as $opt)
                            <option value="{{ $opt }}" {{ (int) $expiryDays === $opt ? 'selected' : '' }}>
                                {{ $opt }} {{ __('days') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5 d-flex gap-2 flex-wrap justify-content-md-end">
                    <button type="submit" class="btn mkt-btn-navy">
                        <i class="ti ti-filter"></i>{{ __('Filter') }}
                    </button>
                    <a href="{{ route('marketing.dashboard') }}" class="btn mkt-btn-ghost">
                        {{ __('Reset') }}
                    </a>
                    @if (\Illuminate\Support\Facades\Route::has('marketing.reports.contract-billing'))
                        <a href="{{ route('marketing.reports.contract-billing') }}" class="btn mkt-btn-primary">
                            <i class="ti ti-report-money"></i>{{ __('Contract vs Billing Report') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- Handoff Status Summary --}}
    <div class="card mkt-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mkt-card-title"><i class="ti ti-arrows-exchange"></i>{{ __('Handoff Status Summary') }}</h5>
            @if (\Illuminate\Support\Facades\Route::has('marketing.handoff.index'))
                <a href="{{ route('marketing.handoff.index') }}" class="btn btn-sm mkt-btn-ghost">
                    <i class="ti ti-external-link"></i>{{ __('View All Handoffs') }}
                </a>
            @endif
        </div>
        <div class="card-body py-3">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="mkt-sub-stat">
                        <div class="mkt-stat-label">{{ __('Site Survey Requests') }}</div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="h4 mb-0 fw-bold mkt-num text-dark">{{ $handoffSummary['site_surveys_pending'] ?? 0 }}</span>
                            <span class="text-muted small">/ {{ $handoffSummary['site_surveys_total'] ?? 0 }} {{ __('pending') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mkt-sub-stat">
                        <div class="mkt-stat-label">{{ __('Website Leads') }}</div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="h4 mb-0 fw-bold mkt-num text-dark">{{ $handoffSummary['web_leads_pending'] ?? 0 }}</span>
                            <span class="text-muted small">/ {{ $handoffSummary['web_leads_total'] ?? 0 }} {{ __('pending') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mkt-sub-stat">
                        <div class="mkt-stat-label">{{ __('Stock Requests for New Sites') }}</div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="h4 mb-0 fw-bold mkt-num text-dark">{{ $handoffSummary['stock_reqs_pending'] ?? 0 }}</span>
                            <span class="text-muted small">/ {{ $handoffSummary['stock_reqs_with_location'] ?? 0 }} {{ __('pending') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Contracts Due for Billing --}}
    <div class="card mkt-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mkt-card-title"><i class="ti ti-file-invoice"></i>{{ __('Contracts Due for Billing') }}</h5>
            <span class="mkt-badge mkt-badge-teal">{{ $billingDueContracts->count() }} {{ __('items') }}</span>
        </div>
        <div class="card-body">
            @if ($billingDueContracts->isEmpty())
                <div class="mkt-empty-state">
                    <div class="mkt-empty-icon"><i class="ti ti-circle-check"></i></div>
                    <div class="mkt-empty-title">{{ __('No contracts match the selected billing cycle.') }}</div>
                    <div class="mkt-empty-desc mb-0">{{ __('ลองเลือกวันรอบวางบิลอื่นจากตัวกรองด้านบน') }}</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mkt-table-compact advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('Contract No.') }}</th>
                                <th>{{ __('Client') }}</th>
                                <th class="text-center">{{ __('Billing Day') }}</th>
                                <th>{{ __('Billing Cycle') }}</th>
                                <th class="text-end">{{ __('Contract Value') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($billingDueContracts as $contract)
                                <tr>
                                    <td>{{ $contract->contract_no ?? ('#' . $contract->id) }}</td>
                                    <td>{{ $contract->employer_company_name ?? '-' }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-light-primary text-primary">{{ $contract->billing_day }}</span>
                                    </td>
                                    <td>{{ $contract->billing_cycle ? __(\Illuminate\Support\Str::headline($contract->billing_cycle)) : '-' }}</td>
                                    <td class="text-end">{{ number_format((float) ($contract->total_amount ?? 0), 2) }}</td>
                                    <td>{{ __(\Illuminate\Support\Str::headline($contract->status ?? 'draft')) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Pending Personnel Requests --}}
        <div class="col-lg-6">
            <div class="card mkt-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mkt-card-title"><i class="ti ti-users"></i>{{ __('Pending Personnel Requests') }}</h5>
                    <span class="mkt-badge mkt-badge-amber">{{ $pendingPersonnelRequests->count() }} {{ __('items') }}</span>
                </div>
                <div class="card-body">
                    @if ($pendingPersonnelRequests->isEmpty())
                        <p class="text-muted mb-0">{{ __('No pending personnel requests.') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mkt-table-compact advance-datatable">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Client') }}</th>
                                        <th>{{ __('Required Date') }}</th>
                                        <th class="text-end">{{ __('Guards') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pendingPersonnelRequests as $pr)
                                        <tr>
                                            <td>{{ $pr->id }}</td>
                                            <td>{{ $pr->client_name ?? ($pr->location_name ?? trim(($pr->requester_first_name ?? '') . ' ' . ($pr->requester_last_name ?? ''))) }}</td>
                                            <td>{{ $pr->required_date ?? '-' }}</td>
                                            <td class="text-end">{{ (int) ($pr->qty_security_guard_male ?? 0) + (int) ($pr->qty_security_guard_female ?? 0) }}</td>
                                            <td>{{ __(\Illuminate\Support\Str::headline($pr->status ?? 'pending')) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Pending / Recent Quotations --}}
        <div class="col-lg-6">
            <div class="card mkt-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mkt-card-title"><i class="ti ti-file-text"></i>{{ __('Pending Quotations') }}</h5>
                    <span class="mkt-badge mkt-badge-sky">{{ $pendingQuotations->count() }} {{ __('items') }}</span>
                </div>
                <div class="card-body">
                    @if ($pendingQuotations->isEmpty())
                        <p class="text-muted mb-0">{{ __('No pending quotations.') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mkt-table-compact advance-datatable">
                                <thead>
                                    <tr>
                                        <th>{{ __('Quotation No.') }}</th>
                                        <th>{{ __('Customer') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pendingQuotations as $qt)
                                        <tr>
                                            <td>{{ $qt->quotation_prefix_id ?? ('#' . $qt->id) }}</td>
                                            <td>{{ $qt->customer_name ?? '-' }}</td>
                                            <td>{{ $qt->quotation_date ?? '-' }}</td>
                                            <td>{{ __(\Illuminate\Support\Str::headline($qt->status ?? 'pending')) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Contracts Expiring Within Window --}}
    <div class="card mkt-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mkt-card-title"><i class="ti ti-calendar-event"></i>{{ __('Contracts Expiring Within') }} {{ $expiryDays }} {{ __('days') }}</h5>
            @if (\Illuminate\Support\Facades\Route::has('marketing.reports.expiring-contracts'))
                <a href="{{ route('marketing.reports.expiring-contracts', ['days' => $expiryDays]) }}" class="btn btn-sm mkt-btn-ghost">
                    <i class="ti ti-external-link"></i>{{ __('Open Full Report') }}
                </a>
            @endif
        </div>
        <div class="card-body">
            @if ($expiringContracts->isEmpty())
                <p class="text-muted mb-0">{{ __('No contracts expiring in this window.') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mkt-table-compact advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('Contract No.') }}</th>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('End Date') }}</th>
                                <th class="text-end">{{ __('Days Remaining') }}</th>
                                <th class="text-end">{{ __('Contract Value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($expiringContracts as $contract)
                                <tr>
                                    <td>{{ $contract->contract_no ?? ('#' . $contract->id) }}</td>
                                    <td>{{ $contract->employer_company_name ?? '-' }}</td>
                                    <td>{{ $contract->contract_end_date ?? '-' }}</td>
                                    <td class="text-end">
                                        <span class="badge {{ $contract->days_remaining <= 30 ? 'bg-danger' : 'bg-warning text-dark' }}">
                                            {{ $contract->days_remaining }}
                                        </span>
                                    </td>
                                    <td class="text-end">{{ number_format((float) ($contract->total_amount ?? 0), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
