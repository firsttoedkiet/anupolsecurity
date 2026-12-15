@extends('layouts.app')
@section('page-title')
    {{ __('register of purpose title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('register of purpose title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('register of purpose title') }}</h5>
                        </div>
                        @if (Gate::check('create register of purpose'))
                            <div class="col-auto">
                                <a href="{{ route('register-of-purpose.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                        @if (Gate::check('manage register of purpose'))
                            <div class="col-auto">
                                <a href="{{ route('register-of-purpose.print') }}" target="_blank" class="btn btn-outline-primary">
                                    <i class="ti ti-printer"></i>
                                    {{ __('register of purpose print document') }}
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
                                    <th width="72">{{ __('register of purpose col no') }}</th>
                                    <th>{{ __('register of purpose field policy objective risk') }}</th>
                                    <th>{{ __('register of purpose field kpi indicator') }}</th>
                                    <th width="90">{{ __('register of purpose field target') }}</th>
                                    <th width="120">{{ __('register of purpose field measurement period') }}</th>
                                    <th width="120">{{ __('register of purpose field responsible department') }}</th>
                                    <th width="140">{{ __('register of purpose field action plan') }}</th>
                                    <th width="120">{{ __('register of purpose field performance') }}</th>
                                    <th width="160">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td class="text-center">{{ $row->sort_order }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->policy_objective_risk, 80) }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->kpi_indicator, 80) }}</td>
                                        <td>{{ $row->target ?? '—' }}</td>
                                        <td>{{ $row->measurement_period ?? '—' }}</td>
                                        <td>{{ $row->responsible_department ?? '—' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->action_plan ?? '', 40) ?: '—' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->performance ?? '', 40) ?: '—' }}</td>
                                        <td>
                                            <a href="{{ route('register-of-purpose.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if (Gate::check('edit register of purpose'))
                                                <a href="{{ route('register-of-purpose.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete register of purpose'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['register-of-purpose.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($rows->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $rows->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
