@extends('layouts.app')

@section('page-title')
    {{ __('personnel request menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('personnel request menu') }}</li>
    </ul>
@endsection

@section('content')
    <a href="{{ route('hr.index') }}" class="btn btn-outline-primary mb-3">ศูนย์งาน HR</a>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('personnel request menu') }}</h5>
                        </div>
                        @if (Gate::check('create personnel request'))
                            <div class="col-auto">
                                <a href="{{ route('personnel-request.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('personnel request field document date') }}</th>
                                    <th>{{ __('personnel request list col requester') }}</th>
                                    <th>{{ __('personnel request field required date') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($personnelRequests as $row)
                                    <tr>
                                        <td>{{ $row->id }}</td>
                                        <td>{{ btDate($row->document_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit(trim($row->requester_first_name . ' ' . $row->requester_last_name), 40) }}</td>
                                        <td>{{ btDate($row->required_date, 'd/m/Y') ?? '-' }}</td>
                                        <td>
                                            @can('show personnel request')
                                                <a href="{{ route('personnel-request.show', $row->id) }}"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i
                                                        data-feather="eye"></i></a>
                                                <a href="{{ route('personnel-request.print', $row->id) }}" target="_blank"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i
                                                        data-feather="printer"></i></a>
                                            @endcan
                                            @can('edit personnel request')
                                                <a href="{{ route('personnel-request.edit', $row->id) }}"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i
                                                        data-feather="edit"></i></a>
                                            @endcan
                                            @can('delete personnel request')
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['personnel-request.destroy', $row->id], 'class' => 'd-inline js-void-form']) !!}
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
                    @if ($personnelRequests->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $personnelRequests->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
