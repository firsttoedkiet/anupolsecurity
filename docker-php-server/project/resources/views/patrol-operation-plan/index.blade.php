@extends('layouts.app')
@section('page-title')
    {{ __('patrol operation plan menu') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('patrol operation plan menu') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('patrol operation plan menu') }}</h5>
                        </div>
                        @if (Gate::check('create patrol operation plan'))
                            <div class="col-auto">
                                <a href="{{ route('patrol-operation-plan.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('patrol operation plan period') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($plans as $plan)
                                    <tr>
                                        <td>{{ $plan->periodLine() }}</td>
                                        <td>
                                            <a href="{{ route('patrol-operation-plan.show', encrypt($plan->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('patrol-operation-plan.print', encrypt($plan->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit patrol operation plan'))
                                                <a href="{{ route('patrol-operation-plan.edit', encrypt($plan->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete patrol operation plan'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['patrol-operation-plan.destroy', encrypt($plan->id)], 'class' => 'd-inline']) !!}
                                                    <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($plans->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $plans->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
