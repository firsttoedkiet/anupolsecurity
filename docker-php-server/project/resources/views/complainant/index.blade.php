@extends('layouts.app')
@section('page-title')
    {{ __('Complainant') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Complainant') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Complainant') }}</h5>
                        </div>
                        @can('create complainant')
                            <div class="col-auto">
                                <a href="#" class="btn btn-secondary customModal" data-size="lg"
                                    data-url="{{ route('complainant.create') }}"
                                    data-title="{{ __('Create New Complainant') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Complainant') }}</a>
                            </div>
                        @endcan

                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Title') }}</th>
                                    <th>{{ __('Reported By') }}</th>
                                    <th>{{ __('Against') }}</th>
                                    <th>{{ __('priority') }}</th>
                                    <th>{{ __('status') }}</th>
                                    <th>{{ __('Attachments') }}</th>
                                    @if (Gate::check('edit complainant') || Gate::check('delete complainant'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($complainants as $item)
                                    <tr>
                                        <td>{{ $item->title }} </td>
                                        <td>{{ optional($item->reportedUserData)->name }} </td>
                                        <td>{{ optional($item->againstUserData)->name }} </td>
                                        <td>
                                            @if ($item->priority == 'low')
                                                <span class="d-inline badge text-bg-success">{{ __('Low') }}</span>
                                            @elseif ($item->priority == 'medium')
                                                <span class="d-inline badge text-bg-warning">{{ __('Medium') }}</span>
                                            @elseif ($item->priority == 'high')
                                                <span class="d-inline badge text-bg-danger">{{ __('High') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($item->status == 'pending')
                                                <span class="d-inline badge text-bg-secondary">{{ __('Pending') }}</span>
                                            @elseif ($item->status == 'inprogress')
                                                <span class="d-inline badge text-bg-warning">{{ __('Inprogress') }}</span>
                                            @elseif ($item->status == 'resolved')
                                                <span class="d-inline badge text-bg-success">{{ __('Resolved') }}</span>
                                            @elseif ($item->status == 'closed')
                                                <span class="d-inline badge text-bg-danger">{{ __('Closed') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @foreach ($item->complainantAttachments as $file)
                                                <a href="{{ Storage::url($file->file) }}" download=""><i
                                                        data-feather="download"></i></a>
                                            @endforeach
                                        </td>

                                        @if (Gate::check('edit complainant') || Gate::check('delete complainant'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['complainant.destroy', encrypt($item->id)]]) !!}

                                                    <a class="avtar avtar-xs btn-link-secondary text-info"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Complainant Detail') }}"
                                                        href="{{ route('complainant.show', encrypt($item->id)) }}">
                                                        <i data-feather="eye"></i></a>
                                                    @can('edit complainant')
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal"
                                                            data-bs-toggle="tooltip" data-size="lg"
                                                            data-bs-original-title="{{ __('Edit') }}" href="#"
                                                            data-url="{{ route('complainant.edit', encrypt($item->id)) }}"
                                                            data-title="{{ __('Edit Complainant') }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endcan
                                                    @can('delete complainant')
                                                        <a class=" avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endcan
                                                    {!! Form::close() !!}
                                                </div>

                                            </td>
                                        @endif
                                    </tr>
                                @endforeach


                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $complainants])

                </div>
            </div>
        </div>
    </div>
@endsection
