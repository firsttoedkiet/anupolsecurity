@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('knowledge register title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('knowledge register title') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('knowledge register title') }}</h5>
                        </div>
                        @if (Gate::check('create knowledge register'))
                            <div class="col-auto">
                                <a href="{{ route('register-of-knowledge.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('knowledge register review no') }}</th>
                                    <th>{{ __('knowledge register year') }}</th>
                                    <th width="120">{{ __('calibration history updated at') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $row)
                                    <tr>
                                        <td>{{ $records->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->review_number ?: '—' }}</td>
                                        <td>{{ $row->year ?: '—' }}</td>
                                        <td>{{ $row->updated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td>
                                            <a href="{{ route('register-of-knowledge.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('register-of-knowledge.print', ['knowledge_register' => $row->id]) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit knowledge register'))
                                                <a href="{{ route('register-of-knowledge.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete knowledge register'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['register-of-knowledge.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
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
