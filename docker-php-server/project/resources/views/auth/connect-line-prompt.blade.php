@extends('layouts.auth')
@section('tab-title')
    {{ __('Connect Line') }}
@endsection
@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="d-flex justify-content-center">
                    <div class="auth-header text-center">
                        <div class="mb-4">
                            <i class="fab fa-line" style="font-size: 64px; color: #06C755;"></i>
                        </div>
                        <h2 class="text-secondary mb-3"><b>{{ __('Connect Line') }}</b></h2>
                        
                        <div class="alert alert-light border d-flex align-items-start text-start mb-4" role="alert">
                            <i class="fas fa-link me-3 mt-1" style="font-size: 20px; color: #06C755;"></i>
                            <div>
                                <p class="mb-0 f-16">
                                    {{ __('Your account is not connected to Line yet. Would you like to connect now?') }}
                                </p>
                            </div>
                        </div>
                        
                        <div class="text-start mb-3">
                            <p class="f-14 text-muted mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                {{ __('Receive notifications via LINE') }}
                            </p>
                            <p class="f-14 text-muted mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                {{ __('Quick login with LINE account') }}
                            </p>
                            <p class="f-14 text-muted mb-0">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                {{ __('Connect anytime in settings') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <div class="d-flex flex-column gap-3">
                    <a href="{{ route('auth.line') }}?from=prompt" class="btn btn-success btn-lg p-3 d-flex align-items-center justify-content-center text-decoration-none">
                        <i class="fab fa-line me-2" style="font-size: 24px;"></i>
                        <span>{{ __('Connect with Line') }}</span>
                    </a>
                    <a href="{{ route('auth.line.skip') }}" class="btn btn-outline-secondary p-2 d-flex align-items-center justify-content-center text-decoration-none">
                        <i class="fas fa-arrow-right me-2"></i>
                        {{ __('Skip for now') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
