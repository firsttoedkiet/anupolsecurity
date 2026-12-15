@extends('layouts.app')
@section('page-title')
    {{ __('Contract') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Contract') }}</li>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">{{ __('สัญญาลูกค้า') }}</h5>
                    <p class="text-muted flex-grow-1">{{ __('สัญญากับผู้ใช้ประเภทลูกค้า') }}</p>
                    <a href="{{ route('contract.client.index') }}" class="btn btn-secondary">
                        <i class="ti ti-users align-text-bottom"></i> {{ __('เปิดรายการ') }}
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">{{ __('สัญญาเจ้าหน้าที่') }}</h5>
                    <p class="text-muted flex-grow-1">{{ __('สัญญากับเจ้าหน้าที่และพนักงานภายใน (เช่น รปภ. HR ผู้จัดการ)') }}</p>
                    <a href="{{ route('contract.staff.index') }}" class="btn btn-secondary">
                        <i class="ti ti-shield align-text-bottom"></i> {{ __('เปิดรายการ') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
