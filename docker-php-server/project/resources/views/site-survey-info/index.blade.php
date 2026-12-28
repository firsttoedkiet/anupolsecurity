@php
    use Collective\Html\FormFacade as Form;
    use Illuminate\Support\Str;
@endphp
@extends('layouts.app')

@section('page-title')
    {{ __('site survey info title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('site survey info title') }}</li>
    </ul>
@endsection

@section('content')
    <style>
        .ssi-table {
            table-layout: fixed;
            width: 100%;
            min-width: 960px;
        }
        .ssi-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            word-break: break-word;
            line-height: 1.45;
            max-height: calc(1.45em * 2);
        }
        .ssi-clamp-2:focus-visible {
            outline: 2px solid #0d6efd;
            outline-offset: 2px;
            border-radius: 4px;
        }
    </style>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('site survey info title') }}</h5>
                        </div>
                        @if (Gate::check('create site survey info'))
                            <div class="col-auto">
                                <a href="{{ route('site-survey-info.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle ssi-table">
                            <thead>
                                <tr>
                                    <th style="width: 56px;">No.</th>
                                    <th style="width: 26%;">{{ __('ssi_field_establishment_name') }}</th>
                                    <th style="width: 11%;">{{ __('ssi_field_survey_date') }}</th>
                                    <th style="width: 31%;">{{ __('ssi_field_location') }}</th>
                                    <th style="width: 13%;">{{ __('calibration history updated at') }}</th>
                                    <th style="width: 14%; min-width: 148px;">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ $records->firstItem() + $loop->index }}</td>
                                        <td>
                                            @if (filled($row->establishment_name))
                                                <div class="ssi-clamp-2" title="{{ $row->establishment_name }}" tabindex="0">
                                                    {{ $row->establishment_name }}
                                                </div>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ btDate($row->survey_date, 'd/m/Y') ?: '—' }}</td>
                                        <td>
                                            @if (filled($row->location))
                                                <div class="ssi-clamp-2" title="{{ $row->location }}" tabindex="0">
                                                    {{ $row->location }}
                                                </div>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">{{ btDate($row->updated_at, 'd/m/Y H:i') ?: '—' }}</td>
                                        <td class="text-nowrap">
                                            <a href="{{ route('site-survey-info.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('site-survey-info.print', ['site_survey_info' => $row->id]) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit site survey info'))
                                                <a href="{{ route('site-survey-info.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete site survey info'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['site-survey-info.destroy', $row->id], 'class' => 'd-inline js-void-form']) !!}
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
