@extends('layouts.app')
@section('page-title')
    {{ __('ใบกำหนดหน้าที่งาน') }} - {{ Str::limit($jobDescription->position, 40) }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('job-description.index') }}">{{ __('ใบกำหนดหน้าที่งาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('รายละเอียด') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>{{ __('ใบกำหนดหน้าที่งาน') }}</h5>
                    <div>
                        <a href="{{ route('job-description.print', $jobDescription) }}" target="_blank" class="btn btn-secondary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit job description'))
                        <a href="{{ route('job-description.edit', $jobDescription) }}" class="btn btn-outline-secondary">
                            <i class="ti ti-pencil"></i> {{ __('Edit') }}
                        </a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <p><strong>{{ __('ตำแหน่ง') }}:</strong> {{ $jobDescription->position }}</p>
                    <p><strong>{{ __('ผู้บังคับบัญชา') }}:</strong> {{ $jobDescription->superior ?? '-' }}</p>
                    <p><strong>{{ __('ผู้ใต้บังคับบัญชา') }}:</strong> {{ $jobDescription->subordinates ?? '-' }}</p>
                    <a href="{{ route('job-description.print', $jobDescription) }}" target="_blank" class="btn btn-primary">{{ __('ดู/พิมพ์เอกสาร') }}</a>
                </div>
            </div>
        </div>
    </div>
@endsection
