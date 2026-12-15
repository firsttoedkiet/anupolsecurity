@extends('layouts.app')
@section('page-title')
    {{ __('car corrective request log title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('car corrective request log title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('car corrective request log title') }}</h5>
                        </div>
                        @if (Gate::check('create corrective action request log'))
                            <div class="col-auto">
                                <a href="{{ route('register-of-application-forms.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                        @if (Gate::check('manage corrective action request log'))
                            <div class="col-auto">
                                <a href="{{ route('register-of-application-forms.print') }}" target="_blank" class="btn btn-outline-primary">
                                    <i class="ti ti-printer"></i>
                                    {{ __('car corrective request log print document') }}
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
                                    <th width="100">{{ __('car corrective request log field car no') }}</th>
                                    <th width="110">{{ __('car corrective request log field issue date') }}</th>
                                    <th width="120">{{ __('car corrective request log field issuer') }}</th>
                                    <th>{{ __('car corrective request log field details') }}</th>
                                    <th width="110">{{ __('car corrective request log field recipient') }}</th>
                                    <th width="100">{{ __('car corrective request log field department') }}</th>
                                    <th width="110">{{ __('car corrective request log field closure date') }}</th>
                                    <th width="90">{{ __('car corrective request log field status') }}</th>
                                    <th width="160">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td>{{ $row->car_no }}</td>
                                        <td>{{ $row->car_issue_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->car_issuer, 24) }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->details, 80) }}</td>
                                        <td>{{ $row->car_recipient ? \Illuminate\Support\Str::limit($row->car_recipient, 20) : '—' }}</td>
                                        <td>{{ $row->department ? \Illuminate\Support\Str::limit($row->department, 16) : '—' }}</td>
                                        <td>{{ $row->car_target_closure_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ $row->is_closed ? __('car corrective request log status closed') : __('car corrective request log status open') }}</td>
                                        <td>
                                            <a href="{{ route('register-of-application-forms.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if (Gate::check('edit corrective action request log'))
                                                <a href="{{ route('register-of-application-forms.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete corrective action request log'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['register-of-application-forms.destroy', $row->id], 'class' => 'd-inline']) !!}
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
