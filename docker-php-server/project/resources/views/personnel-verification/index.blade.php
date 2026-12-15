@php
    use Collective\Html\FormFacade as Form;
@endphp
@extends('layouts.app')

@section('page-title')
    {{ __('personnel verification title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('personnel verification title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('personnel verification title') }}</h5>
                        </div>
                        @if (Gate::check('create personnel verification'))
                            <div class="col-auto">
                                <a href="{{ route('personnel-verification.create') }}" class="btn btn-secondary">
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
                                    <th width="56">No.</th>
                                    <th>{{ __('pv_field_full_name') }}</th>
                                    <th>{{ __('pv_field_request_date') }}</th>
                                    <th>{{ __('pv_field_national_id') }}</th>
                                    <th width="120">{{ __('calibration history updated at') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $row)
                                    <tr>
                                        <td>{{ $records->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->full_name ?: '—' }}</td>
                                        <td>{{ $row->request_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>{{ $row->national_id ?: '—' }}</td>
                                        <td>{{ $row->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>
                                            @if (Gate::check('manage personnel verification'))
                                                <a href="{{ route('personnel-verification.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('personnel-verification.print', ['personnel_verification' => $row->id]) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @endif
                                            @if (Gate::check('edit personnel verification'))
                                                <a href="{{ route('personnel-verification.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete personnel verification'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['personnel-verification.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($records->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $records->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
