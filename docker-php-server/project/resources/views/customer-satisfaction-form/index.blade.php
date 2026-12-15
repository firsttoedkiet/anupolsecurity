@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('customer satisfaction form title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('customer satisfaction form title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('customer satisfaction form title') }}</h5>
                        </div>
                        @if (Gate::check('create customer satisfaction form'))
                            <div class="col-auto">
                                <a href="{{ route('customer-satisfaction-form.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('csf_field_customer_name') }}</th>
                                    <th>{{ __('csf_field_assessment_date') }}</th>
                                    <th>{{ __('csf_total_score') }} / {{ __('csf_grade') }}</th>
                                    <th width="120">{{ __('calibration history updated at') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $row)
                                    <tr>
                                        <td>{{ $records->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->customer_name ?: '—' }}</td>
                                        <td>{{ $row->assessment_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>
                                            @if ($row->total_score !== null)
                                                {{ $row->total_score }} / {{ $row->grade ?: '—' }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $row->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>
                                            <a href="{{ route('customer-satisfaction-form.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('customer-satisfaction-form.print', ['customer_satisfaction_form' => $row->id]) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit customer satisfaction form'))
                                                <a href="{{ route('customer-satisfaction-form.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete customer satisfaction form'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['customer-satisfaction-form.destroy', $row->id], 'class' => 'd-inline']) !!}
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
