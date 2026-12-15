@extends('layouts.auth')
@section('tab-title')
    {{ __('Confirm LINE Connection') }}
@endsection
@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="d-flex justify-content-center">
                    <div class="auth-header text-center">
                        <div class="mb-3">
                            <i class="fab fa-line" style="font-size: 48px; color: #06C755;"></i>
                        </div>
                        <h2 class="text-secondary mb-3"><b>{{ __('Confirm LINE Connection') }}</b></h2>
                        
                        <div class="alert alert-info d-flex align-items-start text-start" role="alert">
                            <i class="fas fa-info-circle me-2 mt-1" style="font-size: 20px;"></i>
                            <div>
                                <strong>{{ __('LINE Account Already in Use') }}</strong>
                                <p class="mb-0 mt-2">
                                    {{ __('This LINE account is currently connected to:') }}
                                    <span class="badge bg-primary ms-1">{{ $pendingConnection['existing_user_name'] ?? 'Unknown User' }}</span>
                                </p>
                            </div>
                        </div>
                        
                        <div class="mt-4 mb-3 text-start">
                            <p class="f-16 mb-2">
                                <i class="fas fa-question-circle text-secondary me-2"></i>
                                <strong>{{ __('Do you want to proceed?') }}</strong>
                            </p>
                            <p class="f-14 text-muted ps-4">
                                {{ __('If you continue, this LINE account will be connected to your current account. Both accounts can use the same LINE connection.') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <div class="d-flex flex-column flex-md-row gap-2 justify-content-center">
                    {{ Form::open(['route' => 'auth.line.confirm.submit', 'method' => 'post', 'class' => 'flex-fill']) }}
                        <button type="submit" class="btn btn-success btn-lg p-3 w-100 d-flex align-items-center justify-content-center">
                            <i class="fab fa-line me-2" style="font-size: 24px;"></i>
                            <span>{{ __('Yes, Connect to My Account') }}</span>
                        </button>
                    {{ Form::close() }}
                    
                    {{ Form::open(['route' => 'auth.line.cancel', 'method' => 'post', 'class' => 'flex-fill']) }}
                        <button type="submit" class="btn btn-outline-secondary btn-lg p-3 w-100 d-flex align-items-center justify-content-center">
                            <i class="fas fa-times me-2"></i>{{ __('Cancel') }}
                        </button>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection
