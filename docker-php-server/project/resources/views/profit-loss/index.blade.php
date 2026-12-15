@extends('layouts.app')

@section('page-title')
    {{ __('profit_loss.page_title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item"><a href="{{ route('invoice-new.index') }}">{{ __('บัญชี') }}</a></li>
        <li class="breadcrumb-item active">{{ __('profit_loss.page_title') }}</li>
    </ul>
@endsection

@section('content')
@php
    $r = $report ?? [];
    $fmt = fn ($n) => number_format((float) $n, 2);
@endphp
    <div class="row">
        <div class="col-sm-12">
            <div class="card mb-3">
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('profit-loss.index') }}" class="row g-2 align-items-end flex-wrap">
                        <div class="col-auto">
                            <label class="form-label">{{ __('profit_loss.filter_month') }}</label>
                            <div class="d-flex gap-1">
                                <select name="month" class="form-select" style="min-width: 120px;">
                                    @foreach ([1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'] as $m => $name)
                                        <option value="{{ $m }}" {{ (int) ($month ?? 0) === $m ? 'selected' : '' }}>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <select name="year" class="form-select" style="min-width: 100px;">
                                    @for ($y = now()->year; $y >= now()->year - 10; $y--)
                                        <option value="{{ $y }}" {{ (int) ($year ?? 0) === $y ? 'selected' : '' }}>{{ $y + 543 }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary"><i class="ti ti-search"></i> {{ __('ค้นหา') }}</button>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('profit-loss.export-excel', ['month' => $month ?? now()->month, 'year' => $year ?? now()->year]) }}" class="btn btn-outline-success"><i class="ti ti-file-export"></i> {{ __('profit_loss.export_excel') }}</a>
                            <a href="{{ route('profit-loss.print', ['month' => $month ?? now()->month, 'year' => $year ?? now()->year]) }}" class="btn btn-outline-secondary"><i class="ti ti-printer"></i> {{ __('profit_loss.print') }}</a>
                        </div>
                        <div class="col-auto">
                            <a href="{{ route('profit-loss.index') }}" class="btn btn-light">{{ __('ล้างค่า') }}</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card table-card">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <h4 class="mb-1">{{ __('profit_loss.statement_title') }}</h4>
                        <div class="text-muted">{{ $companyName ?? '' }}</div>
                        <div class="mt-2">{{ __('profit_loss.for_period_end') }} {{ $periodEndThai ?? '' }}</div>
                        <div class="small text-muted">{{ __('profit_loss.unit_baht') }}</div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <tbody>
                                <tr class="table-light"><th colspan="2">{{ __('profit_loss.section_revenue') }}</th></tr>
                                <tr>
                                    <td class="ps-4">{{ __('profit_loss.service_revenue') }}</td>
                                    <td class="text-end" style="width: 160px;">{{ $fmt($r['service_revenue'] ?? 0) }}</td>
                                </tr>
                                @if (!empty($r['other_revenue_rows']))
                                    @foreach ($r['other_revenue_rows'] as $row)
                                        <tr>
                                            <td class="ps-4">{{ $row['label'] ?? '' }}</td>
                                            <td class="text-end">{{ $fmt($row['amount'] ?? 0) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="fw-semibold">
                                        <td class="ps-3">{{ __('profit_loss.other_revenue_subtotal') }}</td>
                                        <td class="text-end">{{ $fmt($r['other_revenue_total'] ?? 0) }}</td>
                                    </tr>
                                @endif
                                <tr class="fw-bold border-top border-2">
                                    <td>{{ __('profit_loss.total_revenue') }}</td>
                                    <td class="text-end">{{ $fmt($r['total_revenue'] ?? 0) }}</td>
                                </tr>

                                <tr class="table-light"><th colspan="2">{{ __('profit_loss.section_direct_labor') }}</th></tr>
                                @foreach (($r['direct_labor_rows'] ?? []) as $row)
                                    <tr>
                                        <td class="ps-4">{{ $row['label'] ?? '' }}</td>
                                        <td class="text-end">{{ $fmt($row['amount'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="fw-bold border-top border-2">
                                    <td>{{ __('profit_loss.total_direct_labor') }}</td>
                                    <td class="text-end">{{ $fmt($r['direct_labor_total'] ?? 0) }}</td>
                                </tr>

                                <tr class="fw-bold table-success">
                                    <td>{{ __('profit_loss.gross_profit') }}</td>
                                    <td class="text-end">{{ $fmt($r['gross_profit'] ?? 0) }}</td>
                                </tr>

                                <tr class="table-light"><th colspan="2">{{ __('profit_loss.section_operating') }}</th></tr>
                                @foreach (($r['operating_rows'] ?? []) as $row)
                                    <tr>
                                        <td class="ps-4">{{ $row['label'] ?? '' }}</td>
                                        <td class="text-end">{{ $fmt($row['amount'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="fw-bold border-top border-2">
                                    <td>{{ __('profit_loss.total_operating') }}</td>
                                    <td class="text-end">{{ $fmt($r['operating_total'] ?? 0) }}</td>
                                </tr>

                                <tr class="fw-bold border-top border-3">
                                    <td>{{ __('profit_loss.net_profit') }}</td>
                                    <td class="text-end">{{ $fmt($r['net_profit'] ?? 0) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
