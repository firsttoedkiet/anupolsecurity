@extends('layouts.app')
@php use Collective\Html\FormFacade as Form; @endphp
@section('page-title')
    {{ __('Role') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('role.index') }}">{{ __('Role') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Edit Role And Permissions') }}</h5>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @include('role._mobile_permission_hints')
                    {{ Form::model($role, ['route' => ['role.update', encrypt($role->id)], 'method' => 'PUT']) }}
                    @include('role._role_title', ['role' => $role])
                    <div class="alert alert-secondary small mb-3 d-print-none" role="alert">{{ __('role permission note register naming') }}</div>
                    @include('role._permissions')
                    <div class="wh-perm-sticky-bar">
                        <span class="small text-muted fw-semibold wh-num" id="perm-sticky-summary"></span>
                        <div class="d-flex gap-2">
                            <a href="{{ route('role.index') }}" class="btn btn-outline-secondary">{{ __('กลับ') }}</a>
                            {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary px-4']) }}
                        </div>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
