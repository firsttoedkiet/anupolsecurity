@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')

@section('page-title')
    {{ __('ขออนุมัติอบรมภายนอก') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ขออนุมัติอบรมภายนอก') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ขออนุมัติอบรมภายนอก') }}</h5>
                            <p class="small text-muted mb-0">{{ __('external training index hint') }}</p>
                        </div>
                        @if (Gate::check('create external training request'))
                            <div class="col-auto">
                                <a href="{{ route('external-training-request.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create') }}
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
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('external training field requester name') }}</th>
                                    <th>{{ __('external training field course name') }}</th>
                                    <th>{{ __('external training field request date') }}</th>
                                    <th width="280">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $r)
                                    <tr>
                                        <td>{{ $r->document_no }}</td>
                                        <td>{{ $r->requester_name }}</td>
                                        <td class="small">{{ \Illuminate\Support\Str::limit($r->course_name, 50) }}</td>
                                        <td>{{ $r->request_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td>
                                            <div class="cart-action">
                                                <a href="{{ route('external-training-request.show', encrypt($r->id)) }}"
                                                    class="avtar avtar-xs btn-link bg-light-success text-success rounded-3 text-decoration-none"
                                                    title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                                <a href="{{ route('external-training-request.print', encrypt($r->id)) }}"
                                                    target="_blank" class="avtar avtar-xs btn-link-secondary text-info"
                                                    title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                                @if (Gate::check('edit external training request'))
                                                    <a href="{{ route('external-training-request.edit', encrypt($r->id)) }}"
                                                        class="avtar avtar-xs btn-link-secondary text-info" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                                @endif
                                                @if (Gate::check('delete external training request'))
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['external-training-request.destroy', encrypt($r->id)], 'class' => 'd-inline']) !!}
                                                    <a href="#" class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                    {!! Form::close() !!}
                                                @endif
                                            </div>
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
                    {{ $records->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
@endsection
