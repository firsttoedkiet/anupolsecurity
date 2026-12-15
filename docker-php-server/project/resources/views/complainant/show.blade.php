@extends('layouts.app')
@section('page-title')
    {{ __('Complainant') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('complainant.index') }}">{{ __('Complainant') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#"> {{ __('Complainant Detail') }}</a>
        </li>
    </ul>
@endsection

@section('card-action-btn')
@endsection
@section('content')
    <div class="row">
        <div class="col-md-6 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('Complainant Details') }}</h4>
                </div>
                <div class="card-body">
                    <div class="row">

                        <div class="col-md-6 col-lg-6">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Title') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ optional($item->reportedUserData)->name }} </p>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-6">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Reported By') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ optional($item->reportedUserData)->name }} </p>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-6">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Against') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ optional($item->againstUserData)->name }} </p>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-6">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('priority') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">
                                    @if ($item->priority == 'low')
                                        <span class="d-inline badge text-bg-success">{{ __('Low') }}</span>
                                    @elseif ($item->priority == 'medium')
                                        <span class="d-inline badge text-bg-warning">{{ __('Medium') }}</span>
                                    @elseif ($item->priority == 'high')
                                        <span class="d-inline badge text-bg-danger">{{ __('High') }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-6">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('status') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">
                                    @if ($item->status == 'pending')
                                        <span class="d-inline badge text-bg-secondary">{{ __('Pending') }}</span>
                                    @elseif ($item->status == 'inprogress')
                                        <span class="d-inline badge text-bg-warning">{{ __('Inprogress') }}</span>
                                    @elseif ($item->status == 'resolved')
                                        <span class="d-inline badge text-bg-success">{{ __('Resolved') }}</span>
                                    @elseif ($item->status == 'closed')
                                        <span class="d-inline badge text-bg-danger">{{ __('Closed') }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Attachments') }}</h5>
                        </div>
                        @can('create complainant attachment')
                            <div class="col-auto">
                                <a href="#" class="btn btn-secondary customModal" data-size="md"
                                    data-url="{{ route('complainant-attachment.create',['complainant_id'=> $item->id]) }}"
                                    data-title="{{ __('Add New Attachment') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Add New Attachment') }}</a>
                            </div>
                        @endcan

                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Download') }}</th>
                                    @if (Gate::check('delete complainant attachment'))
                                        <th>{{ __('Delete') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @if (!empty($item->complainantAttachments))
                                    @foreach ($item->complainantAttachments as $key => $file)
                                        <tr>
                                            <td>{{ ltrim(str_replace('upload/complainant', '', $file->file), '/') }}</td>
                                            <td><a href="{{ Storage::url($file->file) }}" download=""><i
                                                        data-feather="download"></i></a></td>
                                            @if (Gate::check('delete complainant attachment'))
                                                <td>
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['complainant-attachment.destroy', encrypt($file->id)]]) !!}
                                                    <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                            data-feather="trash-2"></i>
                                                    </a>
                                                    {!! Form::close() !!}
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-12 col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('Description') }}</h4>
                </div>
                <div class="card-body ">
                    {{ $item->description }}
                </div>
            </div>
        </div>
    </div>
@endsection
