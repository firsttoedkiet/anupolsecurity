@extends('layouts.app')

@section('page-title')
    {{ __('abnormal incident report menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('abnormal incident report menu') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('abnormal incident report menu') }}</h5>
                        </div>
                        @if (Gate::check('create abnormal incident report'))
                            <div class="col-auto">
                                <a href="{{ route('abnormal-incident.create') }}" class="btn btn-secondary">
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
                                    <th width="72">ID</th>
                                    <th>{{ __('abnormal incident field report date') }}</th>
                                    <th>{{ __('abnormal incident field incident date') }}</th>
                                    <th>{{ __('abnormal incident field building area') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($reports as $row)
                                    <tr>
                                        <td>{{ $row->id }}</td>
                                        <td>{{ $row->report_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $row->incident_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->building_area, 40) }}</td>
                                        <td>
                                            @can('show abnormal incident report')
                                                <a href="{{ route('abnormal-incident.show', $row->id) }}"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i
                                                        data-feather="eye"></i></a>
                                                <a href="{{ route('abnormal-incident.print', $row->id) }}" target="_blank"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i
                                                        data-feather="printer"></i></a>
                                            @endcan
                                            @can('edit abnormal incident report')
                                                <a href="{{ route('abnormal-incident.edit', $row->id) }}"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i
                                                        data-feather="edit"></i></a>
                                            @endcan
                                            @can('delete abnormal incident report')
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['abnormal-incident.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog"
                                                    title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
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
