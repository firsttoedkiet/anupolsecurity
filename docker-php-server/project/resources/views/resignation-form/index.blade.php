@extends('layouts.app')

@section('page-title')
    {{ __('ใบลาออก') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบลาออก') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบลาออก') }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            @if (Gate::check('manage resignation form'))
                            <a href="{{ route('resignation-form.export-excel') }}" class="btn btn-outline-success">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('Export Excel') }}
                            </a>
                            @endif
                            @if (Gate::check('create resignation form'))
                            <a href="{{ route('resignation-form.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('Create') }}
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('เลขที่') }}</th>
                                    <th>{{ __('ชื่อ-นามสกุล') }}</th>
                                    <th>{{ __('วันที่เขียนใบ') }}</th>
                                    <th>{{ __('มีผลลาออก') }}</th>
                                    <th width="200">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($forms as $f)
                                    <tr>
                                        <td>{{ $f->form_no }}</td>
                                        <td>{{ $f->full_name }}</td>
                                        <td>{{ $f->form_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $f->resign_effective_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>
                                            <a href="{{ route('resignation-form.show', encrypt($f->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('resignation-form.print', encrypt($f->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            <a href="{{ route('resignation-form.print-wage-slip', encrypt($f->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('ใบนัดรับเงิน') }}"><i data-feather="file-text"></i></a>
                                            @if (Gate::check('edit resignation form'))
                                            <a href="{{ route('resignation-form.edit', encrypt($f->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete resignation form'))
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['resignation-form.destroy', encrypt($f->id)], 'class' => 'd-inline']) !!}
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
                    @if ($forms->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $forms->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
