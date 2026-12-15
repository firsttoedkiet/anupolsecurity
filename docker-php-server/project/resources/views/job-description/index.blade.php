{{-- cspell:ignore endsection --}}
@extends('layouts.app')
@section('page-title')
    {{ __('ใบกำหนดหน้าที่งาน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบกำหนดหน้าที่งาน') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบกำหนดหน้าที่งาน') }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2 flex-wrap">
                            @if (Gate::check('create job description'))
                            <a href="{{ route('job-description.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('สร้าง') }}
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
                                    <th>{{ __('ตำแหน่ง') }}</th>
                                    <th>{{ __('ผู้บังคับบัญชา') }}</th>
                                    <th width="180">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($jobDescriptions as $jd)
                                    <tr>
                                        <td>{{ Str::limit($jd->position, 60) }}</td>
                                        <td>{{ $jd->superior ?? '-' }}</td>
                                        <td>
                                            <a href="{{ route('job-description.print', $jd) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="{{ __('Print') }}">
                                                <i class="ti ti-printer"></i>
                                            </a>
                                            @if (Gate::check('edit job description'))
                                            <a href="{{ route('job-description.edit', $jd) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Edit') }}">
                                                <i class="ti ti-pencil"></i>
                                            </a>
                                            @endif
                                            @if (Gate::check('delete job description'))
                                            {!! \Collective\Html\FormFacade::open(['method' => 'DELETE', 'route' => ['job-description.destroy', $jd], 'class' => 'd-inline', 'onsubmit' => 'return confirm("' . __('ยืนยันการลบ?') . '")']) !!}
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Delete') }}">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                            {!! \Collective\Html\FormFacade::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">{{ __('ไม่มีข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($jobDescriptions->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $jobDescriptions->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
