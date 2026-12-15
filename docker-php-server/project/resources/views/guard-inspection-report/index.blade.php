@extends('layouts.app')
@section('page-title')
    {{ __('ใบรายงานการตรวจ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบรายงานการตรวจ') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบรายงานการตรวจ') }}</h5>
                        </div>
                        @if (Gate::check('create guard inspection report'))
                        <div class="col-auto">
                            <a href="{{ route('guard-inspection-report.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('วันที่') }}</th>
                                    <th>{{ __('เจ้าหน้าที่ฝ่ายปฏิบัติการ') }}</th>
                                    <th>{{ __('หน่วยงาน') }}</th>
                                    <th width="140">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reports as $report)
                                    <tr>
                                        <td>{{ $report->inspection_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $report->operationsOfficerName() ?: '-' }}</td>
                                        <td>{{ $report->areaDisplay() ?: '-' }}</td>
                                        <td>
                                            <a href="{{ route('guard-inspection-report.show', encrypt($report->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('guard-inspection-report.print', encrypt($report->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit guard inspection report'))
                                            <a href="{{ route('guard-inspection-report.edit', encrypt($report->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete guard inspection report'))
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['guard-inspection-report.destroy', encrypt($report->id)], 'class' => 'd-inline']) !!}
                                            <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                            {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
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
