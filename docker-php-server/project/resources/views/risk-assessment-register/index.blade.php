@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('risk assessment register title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('risk assessment register title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('risk assessment register title') }}</h5>
                        </div>
                        @if (Gate::check('create risk assessment register'))
                            <div class="col-auto">
                                <a href="{{ route('risk-assessment-register.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('risk assessment register org unit') }}</th>
                                    <th>{{ __('risk assessment register revision no') }}</th>
                                    <th>{{ __('risk assessment register year be') }}</th>
                                    <th width="120">{{ __('calibration history updated at') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $row)
                                    <tr>
                                        <td>{{ $records->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->organization_unit ?: '—' }}</td>
                                        <td>{{ $row->revision_no ?: '—' }}</td>
                                        <td>{{ $row->year_be ?: '—' }}</td>
                                        <td>{{ $row->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>
                                            <a href="{{ route('risk-assessment-register.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('risk-assessment-register.print', ['risk_assessment_register' => $row->id]) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit risk assessment register'))
                                                <a href="{{ route('risk-assessment-register.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete risk assessment register'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['risk-assessment-register.destroy', $row->id], 'class' => 'd-inline']) !!}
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
