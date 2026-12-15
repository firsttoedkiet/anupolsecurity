@extends('layouts.app')
@section('page-title')
    {{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('รายงานการตรวจสอบเครื่องแบบและอุปกรณ์') }}</h5>
                        </div>
                        @if (Gate::check('create safect stock report'))
                        <div class="col-auto">
                            <a href="{{ route('safect-stock.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('safect stock issue date label') }}</th>
                                    <th>{{ __('safect stock period short label') }}</th>
                                    <th>{{ __('หน่วยงาน') }}</th>
                                    <th width="140">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reports as $report)
                                    <tr>
                                        <td>{{ $report->headerDateLine() }}</td>
                                        <td>{{ $report->periodLine() }}</td>
                                        <td>{{ $report->clientDisplay() }}</td>
                                        <td>
                                            <a href="{{ route('safect-stock.show', encrypt($report->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('safect-stock.print', encrypt($report->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit safect stock report'))
                                            <a href="{{ route('safect-stock.edit', encrypt($report->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete safect stock report'))
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['safect-stock.destroy', encrypt($report->id)], 'class' => 'd-inline']) !!}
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
