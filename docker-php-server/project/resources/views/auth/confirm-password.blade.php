@extends('layouts.auth')
@section('tab-title')
    {{ __('Confirm Password') }}
@endsection
@section('content')

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="d-flex justify-content-center">
                    <div class="auth-header">
                        <h2 class="text-secondary"><b>{{ __('Confirm Password') }}</b></h2>
                        <p class="f-16 mt-2">{{ __('This is a secure area of the application. Please confirm your password before continuing.') }}</p>
                    </div>
                </div>
            </div>

            @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

            {{ Form::open(['route' => 'password.confirm', 'method' => 'post']) }}
            <div class="form-floating mb-3">
                <input type="password" class="form-control" id="password" name="password"
                    placeholder="{{ __('Password') }}" required autocomplete="current-password" />
                <label for="password">{{ __('Password') }}</label>
                @error('password')
                <span class="text-danger" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <div class="d-flex justify-content-end mt-2">
                <button type="submit" class="btn btn-primary">{{ __('Confirm') }}</button>
            </div>
            {{ Form::close() }}
        </div>
    </div>

@endsection
