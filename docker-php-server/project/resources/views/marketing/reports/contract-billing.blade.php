@extends('layouts.app')

@section('page-title')
    {{ __('Contract vs Billed vs Received Report') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item">{{ __('ระบบการตลาด') }}</li>
    <li class="breadcrumb-item active">{{ __('Contract vs Billed vs Received Report') }}</li>
@endsection

@section('content')
<div class="mkt-page">
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-navy">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('มูลค่าสัญญารวม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['contract_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-file-text"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-sky">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ยอดวางบิลรวม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['billed_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-file-invoice"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-green">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ยอดรับเงินจริงรวม') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['received_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-cash"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card mkt-stat-card mkt-accent-danger">
                <div class="card-body">
                    <div>
                        <div class="mkt-stat-label">{{ __('ยอดค้างรับคงเหลือ') }}</div>
                        <div class="mkt-stat-value">{{ number_format($summary['outstanding_total'] ?? 0, 2) }}<span class="mkt-stat-unit">฿</span></div>
                    </div>
                    <div class="mkt-stat-icon"><i class="ti ti-alert-circle"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mkt-card mkt-filter-bar mb-3">
        <div class="card-body py-3">
            <form method="GET" action="{{ route('marketing.reports.contract-billing') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1" for="report_status">{{ __('Contract Status') }}</label>
                    <select name="status" id="report_status" class="form-control basic-select">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="draft" {{ ($statusFilter ?? '') === 'draft' ? 'selected' : '' }}>{{ __('Draft') }}</option>
                        <option value="published" {{ ($statusFilter ?? '') === 'published' ? 'selected' : '' }}>{{ __('Published') }}</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn mkt-btn-navy">
                        <i class="ti ti-filter"></i>{{ __('Filter') }}
                    </button>
                    <a href="{{ route('marketing.reports.contract-billing') }}" class="btn mkt-btn-ghost">
                        {{ __('Reset') }}
                    </a>
                </div>
                <div class="col-md-4 d-flex gap-2 justify-content-md-end flex-wrap">
                    @if (\Illuminate\Support\Facades\Route::has('marketing.reports.contract-billing.export-pdf'))
                        <a href="{{ route('marketing.reports.contract-billing.export-pdf', array_filter(['status' => $statusFilter ?? null])) }}" class="btn btn-outline-danger">
                            <i class="ti ti-file-type-pdf me-1"></i>{{ __('Export PDF') }}
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('marketing.reports.contract-billing.export-excel'))
                        <a href="{{ route('marketing.reports.contract-billing.export-excel', array_filter(['status' => $statusFilter ?? null])) }}" class="btn mkt-btn-primary">
                            <i class="ti ti-file-spreadsheet"></i>{{ __('Export Excel') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card mkt-card mkt-no-dt-buttons">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mkt-card-title"><i class="ti ti-report-money"></i>{{ __('ตารางเปรียบเทียบยอดสัญญา การวางบิล และยอดรับจริง') }}</h5>
            <span class="mkt-badge mkt-badge-teal">{{ $rows->count() }} {{ __('items') }}</span>
        </div>
        <div class="card-body">
            @if ($rows->isEmpty())
                <div class="mkt-empty-state">
                    <div class="mkt-empty-icon"><i class="ti ti-file-off"></i></div>
                    <div class="mkt-empty-title">{{ __('No contracts found.') }}</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mkt-table-compact advance-datatable">
                        <thead>
                            <tr>
                                <th>{{ __('เลขที่สัญญา') }}</th>
                                <th>{{ __('ลูกค้า') }}</th>
                                <th class="text-center">{{ __('วันบิล') }}</th>
                                <th class="text-end">{{ __('มูลค่าสัญญา') }}</th>
                                <th class="text-end">{{ __('ยอดวางบิล') }}</th>
                                <th class="text-end">{{ __('รับเงินจริง') }}</th>
                                <th class="text-end">{{ __('ค้างรับ') }}</th>
                                <th class="text-center">{{ __('ใบวางบิล/ใบเสร็จ') }}</th>
                                <th>{{ __('การเชื่อมโยง') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold mkt-num">{{ $row->contract_no ?? ('#' . $row->id) }}</td>
                                    <td class="mkt-wrap-col">{{ $row->employer_company_name ?? '-' }}</td>
                                    <td class="text-center mkt-num">{{ $row->billing_day ?? '-' }}</td>
                                    <td class="text-end mkt-num">{{ number_format((float) $row->contract_total, 2) }}</td>
                                    <td class="text-end mkt-num">{{ number_format((float) $row->billed_total, 2) }}</td>
                                    <td class="text-end mkt-num text-success fw-semibold">{{ number_format((float) $row->received_total, 2) }}</td>
                                    <td class="text-end mkt-num {{ (float) $row->outstanding_total > 0 ? 'text-danger fw-semibold' : '' }}">{{ number_format((float) $row->outstanding_total, 2) }}</td>
                                    <td class="text-center mkt-num">{{ $row->invoice_count }} / {{ $row->receipt_count }}</td>
                                    <td>
                                        @if ($row->invoice_count === 0)
                                            <span class="mkt-badge mkt-badge-slate">{{ __('No Invoice') }}</span>
                                        @elseif ($row->used_fallback)
                                            <span class="mkt-badge mkt-badge-amber">{{ __('Matched by Client') }}</span>
                                        @else
                                            <span class="mkt-badge mkt-badge-green">{{ __('Direct Link') }}</span>
                                        @endif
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
