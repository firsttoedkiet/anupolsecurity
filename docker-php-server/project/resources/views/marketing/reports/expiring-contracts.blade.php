@extends('layouts.app')

@section('page-title')
    {{ __('Expiring Contracts Report') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('Expiring Contracts Report') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    @php
        $urgentCount = $contracts->filter(fn($c) => (int) ($c->days_remaining ?? 999) <= 30)->count();
        $midCount = $contracts->filter(fn($c) => (int) ($c->days_remaining ?? 999) > 30 && (int) ($c->days_remaining ?? 999) <= 60)->count();
        $totalExpValue = (float) $contracts->sum('total_amount');
    @endphp
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-navy">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('สัญญาใกล้หมดอายุทั้งหมด') }}</div>
                        <div class="mkt-stat-value">{{ number_format($contracts->count()) }}<span class="mkt-stat-unit">{{ __('ฉบับ') }}</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-calendar-time"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-danger">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('เร่งด่วน (≤ 30 วัน)') }}</div>
                        <div class="mkt-stat-value">{{ number_format($urgentCount) }}<span class="mkt-stat-unit">{{ __('ฉบับ') }}</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-alert-triangle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-amber">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('เฝ้าระวัง (31–60 วัน)') }}</div>
                        <div class="mkt-stat-value">{{ number_format($midCount) }}<span class="mkt-stat-unit">{{ __('ฉบับ') }}</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-clock"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-teal">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('มูลค่าสัญญารวม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($totalExpValue, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-report-money"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.reports.expiring-contracts') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1" for="expiry_days">{{ __('Expiring Within') }}</label>
                    <select name="days" id="expiry_days" class="form-control basic-select">
                        @foreach ([30, 60, 90, 120, 180, 365] as $opt)
                            <option value="{{ $opt }}" {{ (int) $days === $opt ? 'selected' : '' }}>
                                {{ $opt }} {{ __('days') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2 align-items-center">
                    <button type="submit" class="btn mkt-btn-navy">
                        <i class="ti ti-filter"></i>{{ __('Filter') }}
                    </button>
                    <a href="{{ route('marketing.reports.expiring-contracts') }}" class="btn mkt-btn-ghost">
                        {{ __('Reset') }}
                    </a>
                    <span class="mkt-badge mkt-badge-slate ms-1">
                        <i class="ti ti-calendar"></i>{{ $today->format('d/m/Y') }} – {{ $until->format('d/m/Y') }}
                    </span>
                </div>
                <div class="col-md-5 d-flex gap-2 justify-content-md-end flex-wrap">
                    @if (\Illuminate\Support\Facades\Route::has('marketing.reports.expiring-contracts.export-pdf'))
                        <a href="{{ route('marketing.reports.expiring-contracts.export-pdf', ['days' => $days]) }}" class="btn btn-outline-danger">
                            <i class="ti ti-file-type-pdf me-1"></i>{{ __('Export PDF') }}
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('marketing.reports.expiring-contracts.export-excel'))
                        <a href="{{ route('marketing.reports.expiring-contracts.export-excel', ['days' => $days]) }}" class="btn mkt-btn-primary">
                            <i class="ti ti-file-spreadsheet"></i>{{ __('Export Excel') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card mkt-card mkt-no-dt-buttons">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mkt-card-title"><i class="ti ti-calendar-event"></i>{{ __('Contracts Expiring Within') }} {{ $days }} {{ __('days') }}</h5>
            <span class="mkt-badge mkt-badge-danger">{{ $contracts->count() }} {{ __('items') }}</span>
        </div>
        <div class="card-body">
            @if ($contracts->isEmpty())
                <div class="mkt-empty-state">
                    <div class="mkt-empty-icon"><i class="ti ti-circle-check"></i></div>
                    <div class="mkt-empty-title">{{ __('No contracts expiring in this window.') }}</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mkt-table-compact advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('Contract No.') }}</th>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('Contact Person') }}</th>
                                <th>{{ __('Start Date') }}</th>
                                <th>{{ __('End Date') }}</th>
                                <th class="text-end">{{ __('Days Remaining') }}</th>
                                <th class="text-end">{{ __('Contract Value') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($contracts as $contract)
                                <tr>
                                    <td class="fw-semibold mkt-num">{{ $contract->contract_no ?? ('#' . $contract->id) }}</td>
                                    <td class="mkt-wrap-col">{{ $contract->employer_company_name ?? '-' }}</td>
                                    <td>{{ $contract->contact_person ?? '-' }} {{ $contract->contact_phone ? '(' . $contract->contact_phone . ')' : '' }}</td>
                                    <td class="mkt-num">{{ $contract->contract_start_date ?? '-' }}</td>
                                    <td class="mkt-num">{{ $contract->contract_end_date ?? '-' }}</td>
                                    <td class="text-end">
                                        <span class="mkt-badge {{ $contract->days_remaining <= 30 ? 'mkt-badge-danger' : 'mkt-badge-amber' }}">
                                            {{ $contract->days_remaining }} {{ __('วัน') }}
                                        </span>
                                    </td>
                                    <td class="text-end mkt-num fw-semibold">{{ number_format((float) ($contract->total_amount ?? 0), 2) }}</td>
                                    <td>
                                        @php
                                            $st = $contract->status ?? 'draft';
                                            $stClass = $st === 'published' ? 'mkt-badge-green' : ($st === 'void' ? 'mkt-badge-danger' : 'mkt-badge-slate');
                                            $stLabel = match ($st) {
                                                'published' => __('เผยแพร่แล้ว'),
                                                'draft' => __('ร่าง'),
                                                'void' => __('ยกเลิก'),
                                                default => $st,
                                            };
                                        @endphp
                                        <span class="mkt-badge {{ $stClass }}">{{ $stLabel }}</span>
                                    </td>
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
