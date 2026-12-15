@extends('layouts.app')
@section('page-title')
    {{ __('รายงานเหตุการณ์ประจำวัน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายงานเหตุการณ์ประจำวัน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('รายงานเหตุการณ์ประจำวัน') }}</h5>
                        </div>
                        @if (Gate::check('create daily incident report'))
                        <div class="col-auto">
                            <a href="{{ route('daily-incident-report.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('Create') }}
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('วันที่รายงาน') }}</th>
                                    <th>{{ __('หน่วยงาน') }}</th>
                                    <th>{{ __('ผู้รายงาน') }}</th>
                                    @if (Gate::check('manage daily incident report'))
                                    <th>{{ __('รปภ.') }}</th>
                                    @endif
                                    <th>{{ __('เวลาปฏิบัติหน้าที่') }}</th>
                                    <th width="140">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reports as $report)
                                    <tr>
                                        <td>{{ $report->report_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $report->unit_name ?? '-' }}</td>
                                        <td>{{ $report->reporter_name ?? '-' }}</td>
                                        @if (Gate::check('manage daily incident report'))
                                        <td>{{ $report->guardUser?->name ?? '-' }}</td>
                                        @endif
                                        <td>{{ $report->duty_start_time ?? '-' }} - {{ $report->duty_end_time ?? '-' }} น.</td>
                                        <td>
                                            <a href="{{ route('daily-incident-report.show', encrypt($report->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('daily-incident-report.print', encrypt($report->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit daily incident report') || (auth()->user()->type === 'security guard' && $report->guard_id === auth()->id()) || (auth()->user()->type === 'security_guard' && $report->guard_id === auth()->id()))
                                            <a href="{{ route('daily-incident-report.edit', encrypt($report->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete daily incident report') || (auth()->user()->type === 'security guard' && $report->guard_id === auth()->id()) || (auth()->user()->type === 'security_guard' && $report->guard_id === auth()->id()))
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['daily-incident-report.destroy', encrypt($report->id)], 'class' => 'd-inline']) !!}
                                            <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                            {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ Gate::check('manage daily incident report') ? 6 : 5 }}" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($reports->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $reports->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
