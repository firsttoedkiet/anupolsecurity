@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')
@section('page-title')
    {{ __('System Settings') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('System Settings') }}</li>
@endsection
@php
    $admin_logo = getSettingsValByName('company_logo');
    $profile = asset(Storage::url('upload/profile'));
    $activeTab = session('tab', 'user_profile_settings');
@endphp

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-4">
                            <ul class="nav flex-column nav-tabs account-tabs mb-3" id="myTab" role="tablist">
                                @if (Gate::check('manage account settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'user_profile_settings' ? ' active ' : '' }}"
                                            id="profile-tab-1" data-bs-toggle="tab" href="#user_profile_settings"
                                            role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-user-check me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('User Profile') }}</h5>
                                                    <small
                                                        class="text-muted">{{ __('User Account Profile Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('manage password settings'))
                                    <li class="nav-item">
                                        <a class="nav-link  {{ empty($activeTab) || $activeTab == 'password_settings' ? ' active ' : '' }}"
                                            id="profile-tab-2" data-bs-toggle="tab" href="#password_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-key me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Password') }}</h5>
                                                    <small class="text-muted">{{ __('Password Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('manage general settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'general_settings' ? ' active ' : '' }}"
                                            id="profile-tab-3" data-bs-toggle="tab" href="#general_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-settings me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('General') }}</h5>
                                                    <small class="text-muted">{{ __('General Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('manage company settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'company_settings' ? ' active ' : '' }}"
                                            id="profile-tab-4" data-bs-toggle="tab" href="#company_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-building me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Company') }}</h5>
                                                    <small class="text-muted">{{ __('Company Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('manage email settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'email_SMTP_settings' ? ' active ' : '' }} "
                                            id="profile-tab-5" data-bs-toggle="tab" href="#email_SMTP_settings"
                                            role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-mail me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Email') }}</h5>
                                                    <small class="text-muted">{{ __('Email SMTP Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('manage payment settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'payment_settings' ? ' active ' : '' }}"
                                            id="profile-tab-6" data-bs-toggle="tab" href="#payment_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-credit-card me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Payment') }}</h5>
                                                    <small class="text-muted">{{ __('Payment Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('manage seo settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'site_SEO_settings' ? ' active ' : '' }} "
                                            id="profile-tab-7" data-bs-toggle="tab" href="#site_SEO_settings" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-sitemap me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Site SEO') }}</h5>
                                                    <small class="text-muted">{{ __('Site SEO Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @if (Gate::check('manage google recaptcha settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'google_recaptcha_settings' ? ' active ' : '' }} "
                                            id="profile-tab-8" data-bs-toggle="tab" href="#google_recaptcha_settings"
                                            role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-brand-google me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Google Recaptcha') }}</h5>
                                                    <small
                                                        class="text-muted">{{ __('Google Recaptcha Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                                @canany(['manage general settings', 'manage company settings'])
                                    <li class="nav-item">
                                        <a class="nav-link {{ !empty($activeTab) && $activeTab == 'google_maps_settings' ? ' active ' : '' }}"
                                            id="profile-tab-google-maps" data-bs-toggle="tab" href="#google_maps_settings"
                                            role="tab" aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-map-pin me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Google Map Settings') }}</h5>
                                                    <small class="text-muted">{{ __('Google Map API key for location pickers') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcanany
                                @if (Gate::check('manage 2FA settings') || \App\Support\TwoFaPolicy::requires(\Auth::user()))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == '2FA' ? ' active ' : '' }} "
                                            id="profile-tab-9" data-bs-toggle="tab" href="#2FA" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-barcode me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('2 Factors Authentication') }}</h5>
                                                    <small
                                                        class="text-muted">{{ __('2 Factors Authentication Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif

                                @if (Gate::check('manage twilio settings'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'twilio' ? ' active ' : '' }} "
                                            id="profile-tab-9" data-bs-toggle="tab" href="#twilio" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-message-dots me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('twilio Settings') }}</h5>
                                                    <small class="text-muted">{{ __('twilio Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif

                                @if (Gate::check('manage contract template'))
                                    <li class="nav-item">
                                        <a class="nav-link {{ empty($activeTab) || $activeTab == 'contract' ? ' active ' : '' }} "
                                            id="profile-tab-9" data-bs-toggle="tab" href="#contract" role="tab"
                                            aria-selected="true">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-file me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Contract Settings') }}</h5>
                                                    <small class="text-muted">{{ __('Contract Settings') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif

                                @can('manage general settings')
                                    <li class="nav-item">
                                        <a class="nav-link {{ !empty($activeTab) && $activeTab == 'warehouse_settings' ? ' active ' : '' }}"
                                            id="profile-tab-warehouse" data-bs-toggle="tab" href="#warehouse_settings" role="tab"
                                            aria-selected="{{ !empty($activeTab) && $activeTab == 'warehouse_settings' ? 'true' : 'false' }}">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-package me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('ตั้งค่าคลัง') }}</h5>
                                                    <small class="text-muted">{{ __('วงเงินอนุมัติใบเบิก') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endcan
                                @if (Gate::check('manage general settings') || Gate::check('manage marketing pipeline') || Gate::check('manage marketing dashboard') || \App\Http\Controllers\SettingController::canManageQuotationApprovalSettings(auth()->user()))
                                    <li class="nav-item">
                                        <a class="nav-link {{ !empty($activeTab) && $activeTab == 'marketing_settings' ? ' active ' : '' }}"
                                            id="profile-tab-marketing" data-bs-toggle="tab" href="#marketing_settings" role="tab"
                                            aria-selected="{{ !empty($activeTab) && $activeTab == 'marketing_settings' ? 'true' : 'false' }}">
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <i class="ti ti-speakerphone me-2 f-20"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h5 class="mb-0">{{ __('Marketing Settings') }}</h5>
                                                    <small class="text-muted">{{ __('Lead Tracking & Inactive Alerts') }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </div>
                        <div class="col-lg-8">
                            <div class="tab-content">
                                @if (Gate::check('manage account settings'))
                                    <div class="tab-pane {{ empty($activeTab) || $activeTab == 'user_profile_settings' ? ' active show ' : '' }}"
                                        id="user_profile_settings" role="tabpanel"
                                        aria-labelledby="user_profile_settings">
                                        {{ Form::model($loginUser, ['route' => ['setting.account'], 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="flex-shrink-0 overflow-hidden rounded-circle" style="width: 80px; height: 80px;">
                                                <img src="{{ !empty($loginUser->profile) ? $profile . '/' . $loginUser->profile : $profile . '/avatar.jpg' }}"
                                                    alt="user-image" class="w-100 h-100" style="object-fit: cover; object-position: center;" />
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    {{ Form::label('name', __('Name'), ['class' => 'form-label']) }}
                                                    {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('Enter your name'), 'required' => 'required']) }}
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    {{ Form::label('email', __('Email Address'), ['class' => 'form-label']) }}
                                                    {{ Form::text('email', null, ['class' => 'form-control', 'placeholder' => __('Enter your email'), 'required' => 'required']) }}
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}
                                                    {{ Form::number('phone_number', null, ['class' => 'form-control', 'placeholder' => __('Enter your Phone Number')]) }}
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    {{ Form::label('line_user_id', __('Line Account'), ['class' => 'form-label']) }}
                                                    <div class="">
                                                        @if (empty($loginUser->line_user_id))
                                                            <a href="{{ route('auth.line') }}"
                                                                class="btn btn-sm btn-success">
                                                                <i class="fab fa-line me-2"></i>
                                                                {{ __('Connect with Line') }}
                                                            </a>
                                                        @else
                                                            <div class="row align-items-center">
                                                                <div class="col-auto">
                                                                    <div class="alert alert-success d-flex align-items-center mb-0 p-2"
                                                                        role="alert">
                                                                        <i class="fab fa-line me-2 f-20"></i>
                                                                        <div>
                                                                            {{ __('Connected') }}
                                                                            @if (!empty($loginUser->line_display_name))
                                                                                <br><small>({{ $loginUser->line_display_name }})</small>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="col-auto">
                                                                    <a href="#"
                                                                        class="btn btn-sm btn-danger btn-icon"
                                                                        onclick="event.preventDefault(); if(confirm('{{ __('Are you sure you want to disconnect your Line account?') }}\n{{ __('This action cannot be undone.') }}')) { document.getElementById('disconnect-line-form').submit(); }">
                                                                        <i class="ti ti-trash"></i>
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    {{ Form::label('profile', __('Profile'), ['class' => 'form-label']) }}
                                                    {{ Form::file('profile', ['class' => 'form-control']) }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                    {{ Form::open(['route' => 'auth.line.disconnect', 'method' => 'delete', 'id' => 'disconnect-line-form', 'class' => 'd-none']) }}
                                    {{ Form::close() }}
                                @endif
                                @if (Gate::check('manage password settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'password_settings' ? ' active show ' : '' }}"
                                        id="password_settings" role="tabpanel" aria-labelledby="password_settings">
                                        {{ Form::model($loginUser, ['route' => ['setting.password'], 'method' => 'post']) }}
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    {{ Form::label('current_password', __('Current Password'), ['class' => 'form-label']) }}
                                                    {{ Form::password('current_password', ['class' => 'form-control', 'placeholder' => __('Enter your current password'), 'required' => 'required']) }}
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    {{ Form::label('new_password', __('New Password'), ['class' => 'form-label']) }}
                                                    {{ Form::password('new_password', ['class' => 'form-control', 'placeholder' => __('Enter your new password'), 'required' => 'required', 'minlength' => '8']) }}
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    {{ Form::label('confirm_password', __('Confirm New Password'), ['class' => 'form-label']) }}
                                                    {{ Form::password('confirm_password', ['class' => 'form-control', 'placeholder' => __('Enter your confirm new password'), 'required' => 'required']) }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endif
                                @if (Gate::check('manage general settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'general_settings' ? ' active show ' : '' }}"
                                        id="general_settings" role="tabpanel" aria-labelledby="general_settings">
                                        {{ Form::model($settings, ['route' => ['setting.general'], 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="form-group">
                                                    {{ Form::label('application_name', __('Application Name'), ['class' => 'form-label']) }}
                                                    {{ Form::text('application_name', !empty($settings['app_name']) ? $settings['app_name'] : env('APP_NAME'), ['class' => 'form-control', 'placeholder' => __('Enter your application name'), 'required' => 'required']) }}
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    {{ Form::label('logo', __('Logo'), ['class' => 'form-label']) }}
                                                    <a href="{{ asset(Storage::url('upload/logo/')) . '/' . (isset($admin_logo) && !empty($admin_logo) ? $admin_logo : 'logo.png') }}"
                                                        target="_blank"><i class="ti ti-eye ms-2 f-15"></i></a>
                                                    {{ Form::file('logo', ['class' => 'form-control']) }}
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    {{ Form::label('favicon', __('Favicon'), ['class' => 'form-label']) }}
                                                    <a href="{{ asset(Storage::url('upload/logo')) . '/' . $settings['company_favicon'] }}"
                                                        target="_blank"><i class="ti ti-eye ms-2 f-15"></i></a>
                                                    {{ Form::file('favicon', ['class' => 'form-control']) }}
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    {{ Form::label('light_logo', __('Light Logo'), ['class' => 'form-label']) }}
                                                    <a href="{{ asset(Storage::url('upload/logo')) . '/' . $settings['light_logo'] }}"
                                                        target="_blank"><i class="ti ti-eye ms-2 f-15"></i></a>
                                                    {{ Form::file('light_logo', ['class' => 'form-control']) }}
                                                </div>
                                            </div>
                                            @if (\Auth::user()->type == 'super admin')
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        {{ Form::label('landing_logo', __('Landing Page Logo'), ['class' => 'form-label']) }}
                                                        <a href="{{ asset('upload/logo/landing_logo.png') }}"
                                                            target="_blank"><i class="ti ti-eye ms-2 f-15"></i></a>
                                                        {{ Form::file('landing_logo', ['class' => 'form-control']) }}
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        {{ Form::label('landing_logo', __('Owner Email Verification'), ['class' => 'form-label']) }}
                                                        <div class="flex-shrink-0">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="owner_email_verification"
                                                                    name="owner_email_verification"
                                                                    {{ $settings['owner_email_verification'] == 'on' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        {{ Form::label('landing_logo', __('Registration Page'), ['class' => 'form-label']) }}
                                                        <div class="flex-shrink-0">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="register_page" name="register_page"
                                                                    {{ $settings['register_page'] == 'on' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        {{ Form::label('landing_logo', __('Landing Page'), ['class' => 'form-label']) }}
                                                        <div class="flex-shrink-0">
                                                            <div class="form-check form-switch">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="landing_page" name="landing_page"
                                                                    {{ $settings['landing_page'] == 'on' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        {{ Form::label('pricing_feature', __('Pricing Feature'), ['class' => 'form-label']) }}
                                                        <div class="flex-shrink-0">
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="pricing_feature"
                                                                    value="off">
                                                                <input class="form-check-input" type="checkbox"
                                                                    id="pricing_feature" name="pricing_feature"
                                                                    value="on"
                                                                    {{ $settings['pricing_feature'] == 'on' ? 'checked' : '' }}>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endif
                                @if (Gate::check('manage company settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'company_settings' ? ' active show ' : '' }}"
                                        id="company_settings" role="tabpanel" aria-labelledby="company_settings">
                                        {{ Form::model($settings, ['route' => ['setting.company'], 'method' => 'post']) }}
                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('company_name', __('Name'), ['class' => 'form-label']) }}
                                                {{ Form::text('company_name', $settings['company_name'], ['class' => 'form-control', 'placeholder' => __('Enter company name')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('company_email', __('Email'), ['class' => 'form-label']) }}
                                                {{ Form::text('company_email', $settings['company_email'], ['class' => 'form-control', 'placeholder' => __('Enter company email')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('company_phone', __('Phone Number'), ['class' => 'form-label']) }}
                                                {{ Form::text('company_phone', $settings['company_phone'], ['class' => 'form-control', 'placeholder' => __('Enter company phone')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('company_address', __('Address'), ['class' => 'form-label']) }}
                                                {{ Form::textarea('company_address', $settings['company_address'], ['class' => 'form-control', 'rows' => '2']) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('company_tax_id', __('เลขประจำตัวผู้เสียภาษี'), ['class' => 'form-label']) }}
                                                {{ Form::text('company_tax_id', $settings['company_tax_id'] ?? '', ['class' => 'form-control', 'placeholder' => __('Enter tax ID')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('CURRENCY_SYMBOL', __('Currency Icon'), ['class' => 'form-label']) }}
                                                {{ Form::text('CURRENCY_SYMBOL', $settings['CURRENCY_SYMBOL'], ['class' => 'form-control', 'placeholder' => __('Enter currency symbol')]) }}
                                            </div>
                                            <div class="col-md-6">
                                                {{ Form::label('timezone', __('Timezone'), ['class' => 'form-label text-dark']) }}
                                                <select type="text" name="timezone" class="form-control basic-select"
                                                    id="timezone">
                                                    <option value="">{{ __('Select Timezone') }}</option>
                                                    @foreach ($timezones as $k => $timezone)
                                                        <option value="{{ $k }}"
                                                            {{ $settings['timezone'] == $k ? 'selected' : '' }}>
                                                            {{ $timezone }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="form-group col-md-6">
                                                {{ Form::label('guard_number_prefix', __('Guard Number Prefix'), ['class' => 'form-label']) }}
                                                {{ Form::text('guard_number_prefix', $settings['guard_number_prefix'], ['class' => 'form-control', 'placeholder' => __('Enter guard number prefix')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('client_number_prefix', __('Client Number Prefix'), ['class' => 'form-label']) }}
                                                {{ Form::text('client_number_prefix', $settings['client_number_prefix'], ['class' => 'form-control', 'placeholder' => __('Enter client number prefix')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('payroll_prefix', __('Payroll Prefix'), ['class' => 'form-label']) }}
                                                {{ Form::text('payroll_prefix', $settings['payroll_prefix'], ['class' => 'form-control', 'placeholder' => __('Enter Payroll prefix')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('invoice_prefix', __('Invoice Prefix'), ['class' => 'form-label']) }}
                                                {{ Form::text('invoice_prefix', $settings['invoice_prefix'], ['class' => 'form-control', 'placeholder' => __('Enter Invoice prefix')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('quotation_prefix', __('Quotation Prefix'), ['class' => 'form-label']) }}
                                                {{ Form::text('quotation_prefix', $settings['quotation_prefix'] ?? 'QT-', ['class' => 'form-control', 'placeholder' => __('Enter Quotation prefix')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('quotation_contact_person', __('Quotation Contact Person'), ['class' => 'form-label']) }}
                                                {{ Form::text('quotation_contact_person', $settings['quotation_contact_person'] ?? '', ['class' => 'form-control', 'placeholder' => __('e.g. คุณสมชาย ใจดี')]) }}
                                            </div>
                                            <div class="col-12">
                                                <hr class="my-2">
                                                <h6 class="mb-3">{{ __('หมายเหตุท้ายใบเสนอราคา (ค่าเริ่มต้น)') }}</h6>
                                                <p class="text-muted small mb-3">{{ __('ข้อความนี้จะแสดงท้ายใบเสนอราคา และสามารถแก้ไขแยกในแต่ละใบเสนอราคาได้') }}</p>
                                            </div>
                                            @for ($noteIndex = 1; $noteIndex <= 4; $noteIndex++)
                                                <div class="form-group col-12">
                                                    {{ Form::label('quotation_footer_note_' . $noteIndex, __('ข้อ') . ' ' . $noteIndex, ['class' => 'form-label']) }}
                                                    {{ Form::textarea('quotation_footer_note_' . $noteIndex, $settings['quotation_footer_note_' . $noteIndex] ?? (quotationFooterNotesDefault()[$noteIndex] ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
                                                </div>
                                            @endfor
                                            <div class="form-group col-md-3">
                                                {{ Form::label('company_zipcode', __('System Date Format'), ['class' => 'form-label']) }}
                                                <div class="">
                                                    <div class="custom-control custom-radio">
                                                        <input type="radio" id="company_date_format1"
                                                            name="company_date_format" class="form-check-input"
                                                            value="M j, Y"
                                                            {{ $settings['company_date_format'] == 'M j, Y' ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="company_date_format1">{{ date('M d,Y') }}</label>
                                                    </div>
                                                    <div class="custom-control custom-radio">
                                                        <input type="radio" id="company_date_format2"
                                                            name="company_date_format" class="form-check-input"
                                                            value="y-m-d"
                                                            {{ $settings['company_date_format'] == 'y-m-d' ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="company_date_format2">{{ date('y-m-d') }}</label>
                                                    </div>
                                                    <div class="custom-control custom-radio">
                                                        <input type="radio" id="company_date_format3"
                                                            name="company_date_format" class="form-check-input"
                                                            value="d-m-y"
                                                            {{ $settings['company_date_format'] == 'd-m-y' ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="company_date_format3">{{ date('d-m-y') }}</label>
                                                    </div>
                                                    <div class="custom-control custom-radio">
                                                        <input type="radio" id="company_date_format4"
                                                            name="company_date_format" class="form-check-input"
                                                            value="m-d-y"
                                                            {{ $settings['company_date_format'] == 'm-d-y' ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="company_date_format4">{{ date('m-d-y') }}</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group col-md-3">
                                                {{ Form::label('company_zipcode', __('System Time Format'), ['class' => 'form-label']) }}
                                                <div class="">
                                                    <div class="custom-control custom-radio">
                                                        <input type="radio" id="company_time_format1"
                                                            name="company_time_format" class="form-check-input"
                                                            value="H:i"
                                                            {{ $settings['company_time_format'] == 'H:i' ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="company_time_format1">{{ date('H:i') }}</label>
                                                    </div>
                                                    <div class="custom-control custom-radio">
                                                        <input type="radio" id="company_time_format2"
                                                            name="company_time_format" class="form-check-input"
                                                            value="g:i A"
                                                            {{ $settings['company_time_format'] == 'g:i A' ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="company_time_format2">{{ date('g:i A') }}</label>
                                                    </div>
                                                    <div class="custom-control custom-radio">
                                                        <input type="radio" id="company_time_format3"
                                                            name="company_time_format" class="form-check-input"
                                                            value="g:i a"
                                                            {{ $settings['company_time_format'] == 'g:i a' ? 'checked' : '' }}>
                                                        <label class="form-check-label"
                                                            for="company_time_format3">{{ date('g:i a') }}</label>
                                                    </div>
                                                </div>
                                            </div>


                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endif
                                @if (Gate::check('manage email settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'email_SMTP_settings' ? ' active show ' : '' }}"
                                        id="email_SMTP_settings" role="tabpanel" aria-labelledby="email_SMTP_settings">
                                        {{ Form::model($settings, ['route' => ['setting.smtp'], 'method' => 'post']) }}
                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('sender_name', __('Sender Name'), ['class' => 'form-label']) }}
                                                {{ Form::text('sender_name', $settings['FROM_NAME'], ['class' => 'form-control', 'placeholder' => __('Enter sender name')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('sender_email', __('Sender Email'), ['class' => 'form-label']) }}
                                                {{ Form::text('sender_email', $settings['FROM_EMAIL'], ['class' => 'form-control', 'placeholder' => __('Enter sender email')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('server_driver', __('SMTP Driver'), ['class' => 'form-label']) }}
                                                {{ Form::text('server_driver', $settings['SERVER_DRIVER'], ['class' => 'form-control', 'placeholder' => __('Enter smtp driver')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('server_host', __('SMTP Host'), ['class' => 'form-label']) }}
                                                {{ Form::text('server_host', $settings['SERVER_HOST'], ['class' => 'form-control ', 'placeholder' => __('Enter smtp host')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('server_username', __('SMTP Username'), ['class' => 'form-label']) }}
                                                {{ Form::text('server_username', $settings['SERVER_USERNAME'], ['class' => 'form-control', 'placeholder' => __('Enter smtp username')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('server_password', __('SMTP Password'), ['class' => 'form-label']) }}
                                                {{ Form::text('server_password', $settings['SERVER_PASSWORD'], ['class' => 'form-control', 'placeholder' => __('Enter smtp password')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('server_encryption', __('SMTP Encryption'), ['class' => 'form-label']) }}
                                                {{ Form::text('server_encryption', $settings['SERVER_ENCRYPTION'], ['class' => 'form-control', 'placeholder' => __('Enter smtp encryption')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('server_port', __('SMTP Port'), ['class' => 'form-label']) }}
                                                {{ Form::text('server_port', $settings['SERVER_PORT'], ['class' => 'form-control', 'placeholder' => __('Enter smtp port')]) }}
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6  text-end">
                                                <a href="#" data-size="md"
                                                    data-url="{{ route('setting.smtp.test') }}"
                                                    data-title="{{ __('Add Email') }}"
                                                    class='btn btn-primary btn-rounded customModal me-1'>
                                                    {{ __('Test Mail') }} </a>
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endif
                                @if (Gate::check('manage payment settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'payment_settings' ? ' active show ' : '' }}"
                                        id="payment_settings" role="tabpanel" aria-labelledby="payment_settings">

                                        {{ Form::model($settings, ['route' => ['setting.payment'], 'method' => 'post']) }}
                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('CURRENCY_SYMBOL', __('Currency Icon'), ['class' => 'form-label']) }}
                                                {{ Form::text('CURRENCY_SYMBOL', $settings['CURRENCY_SYMBOL'], ['class' => 'form-control', 'placeholder' => __('Enter currency icon'), 'required']) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('CURRENCY', __('Currency Code'), ['class' => 'form-label']) }}
                                                {{ Form::text('CURRENCY', $settings['CURRENCY'], ['class' => 'form-control font-style', 'placeholder' => __('Enter currency code'), 'required']) }}
                                            </div>
                                        </div>
                                        <hr>

                                        {{-- ------------------------Stripe Payment settings------------------------------- --}}
                                        <div class="row mt-2">
                                            <div class="col-auto">
                                                {{ Form::label('stripe_payment', __('Stripe Payment'), ['class' => 'form-label']) }}
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="form-check custom-chek">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="stripe_payment" id="stripe_payment"
                                                            {{ $settings['STRIPE_PAYMENT'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('stripe_key', __('Account Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('stripe_key', $settings['STRIPE_KEY'], ['class' => 'form-control', 'placeholder' => __('Enter stripe key')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('stripe_secret', __('Account Secret Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('stripe_secret', $settings['STRIPE_SECRET'], ['class' => 'form-control ', 'placeholder' => __('Enter stripe secret')]) }}
                                            </div>
                                        </div>
                                        <hr>
                                        {{-- ------------------------Paypal Payment settings------------------------------- --}}
                                        <div class="row mt-2">
                                            <div class="col-auto">
                                                {{ Form::label('paypal_payment', __('Paypal Payment'), ['class' => 'form-label']) }}
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="form-check custom-chek">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="paypal_payment" id="paypal_payment"
                                                            {{ $settings['paypal_payment'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group col-md-12">
                                                {{ Form::label('paypal_mode', __('Account Mode'), ['class' => 'form-label me-2']) }}
                                                <div class="form-check custom-chek form-check-inline">
                                                    <input class="form-check-input" type="radio" value="sandbox"
                                                        id="sandbox" name="paypal_mode"
                                                        {{ $settings['paypal_mode'] == 'sandbox' ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="sandbox">{{ __('Sandbox') }}
                                                    </label>
                                                </div>
                                                <div class="form-check custom-chek form-check-inline">
                                                    <input class="form-check-input" type="radio" value="live"
                                                        id="live" name="paypal_mode"
                                                        {{ $settings['paypal_mode'] == 'live' ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="live">{{ __('Live') }}
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('paypal_client_id', __('Account Client ID'), ['class' => 'form-label']) }}
                                                {{ Form::text('paypal_client_id', $settings['paypal_client_id'], ['class' => 'form-control', 'placeholder' => __('Enter client id')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('paypal_secret_key', __('Account Secret Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('paypal_secret_key', $settings['paypal_secret_key'], ['class' => 'form-control ', 'placeholder' => __('Enter secret key')]) }}
                                            </div>
                                        </div>
                                        <hr>
                                        {{-- ------------------------Bank Transfer settings------------------------------- --}}
                                        <div class="row mt-2">
                                            <div class="col-auto">
                                                {{ Form::label('bank_transfer_payment', __('Bank Transfer Payment'), ['class' => 'form-label']) }}
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="form-check custom-chek">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="bank_transfer_payment" id="bank_transfer_payment"
                                                            {{ $settings['bank_transfer_payment'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('bank_name', __('Bank Name'), ['class' => 'form-label']) }}
                                                {{ Form::text('bank_name', $settings['bank_name'], ['class' => 'form-control', 'placeholder' => __('Enter bank name')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('bank_holder_name', __('Bank Holder Name'), ['class' => 'form-label']) }}
                                                {{ Form::text('bank_holder_name', $settings['bank_holder_name'], ['class' => 'form-control', 'placeholder' => __('Enter bank holder name')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('bank_account_number', __('Bank Account Number'), ['class' => 'form-label']) }}
                                                {{ Form::text('bank_account_number', $settings['bank_account_number'], ['class' => 'form-control', 'placeholder' => __('Enter bank account number')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('bank_ifsc_code', __('Bank IFSC'), ['class' => 'form-label']) }}
                                                {{ Form::text('bank_ifsc_code', $settings['bank_ifsc_code'], ['class' => 'form-control', 'placeholder' => __('Enter bank ifsc code')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('bank_other_details', __('Other Details'), ['class' => 'form-label']) }}
                                                {{ Form::textarea('bank_other_details', $settings['bank_other_details'], ['class' => 'form-control', 'rows' => 1, 'placeholder' => __('Enter bank other details')]) }}
                                            </div>
                                        </div>

                                        <hr>
                                        {{-- ------------------------Flutterwave settings------------------------------- --}}
                                        <div class="row mt-2">
                                            <div class="col-auto">
                                                {{ Form::label('flutterwave_payment', __('Flutterwave Payment'), ['class' => 'form-label']) }}
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="form-check custom-chek">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="flutterwave_payment" id="flutterwave_payment"
                                                            {{ $settings['flutterwave_payment'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('flutterwave_public_key', __('Public Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('flutterwave_public_key', $settings['flutterwave_public_key'], ['class' => 'form-control', 'placeholder' => __('Enter flutterwave public key')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('flutterwave_secret_key', __('Secret Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('flutterwave_secret_key', $settings['flutterwave_secret_key'], ['class' => 'form-control', 'placeholder' => __('Enter flutterwave secret key')]) }}
                                            </div>

                                        </div>


                                        {{-- ------------------------Paystack settings------------------------------- --}}
                                        <div class="row mt-2">
                                            <div class="col-auto">
                                                {{ Form::label('paystack_payment', __('Paystack Payment'), ['class' => 'form-label']) }}
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="form-check custom-chek">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="paystack_payment" id="paystack_payment"
                                                            {{ $settings['paystack_payment'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('paystack_public_key', __('Public Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('paystack_public_key', $settings['paystack_public_key'], ['class' => 'form-control', 'placeholder' => __('Enter Paystack public key')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('paystack_secret_key', __('Secret Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('paystack_secret_key', $settings['paystack_public_key'], ['class' => 'form-control', 'placeholder' => __('Enter Paystack secret key')]) }}
                                            </div>

                                        </div>


                                        {{-- ------------------------Button------------------------------- --}}

                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>

                                        {{ Form::close() }}
                                    </div>
                                @endif
                                @if (Gate::check('manage seo settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'site_SEO_settings' ? ' active show ' : '' }}"
                                        id="site_SEO_settings" role="tabpanel" aria-labelledby="site_SEO_settings">
                                        {{ Form::model($settings, ['route' => ['setting.site.seo'], 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
                                        <div class="row">

                                            <div class="col-xl-12 col-lg-12">
                                                <div class="card">
                                                    <div class="card-body">

                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                <div class="form-group">
                                                                    {{ Form::label('meta_seo_title', __('Meta Title'), ['class' => 'form-label']) }}
                                                                    {{ Form::text('meta_seo_title', $settings['meta_seo_title'], ['class' => 'form-control', 'placeholder' => __('Enter meta SEO title'), 'required' => 'required']) }}
                                                                </div>
                                                            </div>
                                                            <div class="col-md-12">
                                                                <div class="form-group">
                                                                    {{ Form::label('meta_seo_keyword', __('Meta Keyword'), ['class' => 'form-label']) }}
                                                                    {{ Form::text('meta_seo_keyword', $settings['meta_seo_keyword'], ['class' => 'form-control', 'placeholder' => __('Enter meta SEO keyword'), 'required' => 'required']) }}
                                                                </div>
                                                            </div>
                                                            <div class="col-md-12">
                                                                <div class="form-group">
                                                                    {{ Form::label('meta_seo_description', __('Meta Description'), ['class' => 'form-label']) }}
                                                                    {{ Form::textarea('meta_seo_description', $settings['meta_seo_description'], ['class' => 'form-control', 'placeholder' => __('Enter meta SEO description'), 'required' => 'required', 'rows' => '2']) }}
                                                                </div>
                                                            </div>
                                                            <div class="col-md-12">
                                                                <div class="form-group">
                                                                    {{ Form::label('meta_seo_image', __('Meta Image'), ['class' => 'form-label']) }}
                                                                    {{ Form::file('meta_seo_image', ['class' => 'form-control']) }}
                                                                </div>
                                                            </div>
                                                            @if (!empty($settings['meta_seo_image']))
                                                                <div class="col-12 mt-20">
                                                                    <img src="{{ asset(Storage::url('upload/seo')) . '/' . $settings['meta_seo_image'] }}"
                                                                        class="setting-logo" alt="">
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div class="row mt-3">
                                                            <div class="col-6"></div>
                                                            <div class="col-6 text-end">
                                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endif
                                @if (Gate::check('manage google recaptcha settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'google_recaptcha_settings' ? ' active show ' : '' }}"
                                        id="google_recaptcha_settings" role="tabpanel"
                                        aria-labelledby="google_recaptcha_settings">

                                        {{ Form::model($settings, ['route' => ['setting.google.recaptcha'], 'method' => 'post']) }}
                                        <div class="row mt-2">
                                            <div class="col-auto">
                                                {{ Form::label('google_recaptcha', __('Google ReCaptch Enable'), ['class' => 'form-label']) }}
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <div class="form-check custom-chek">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="google_recaptcha" id="google_recaptcha"
                                                            {{ $settings['google_recaptcha'] == 'on' ? 'checked' : '' }}>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                        <div class="row">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('recaptcha_key', __('Recaptcha Key'), ['class' => 'form-label']) }}
                                                {{ Form::text('recaptcha_key', $settings['recaptcha_key'], ['class' => 'form-control', 'placeholder' => __('Enter recaptcha key')]) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('recaptcha_secret', __('Recaptcha Secret'), ['class' => 'form-label']) }}
                                                {{ Form::text('recaptcha_secret', $settings['recaptcha_secret'], ['class' => 'form-control ', 'placeholder' => __('Enter recaptcha secret')]) }}
                                            </div>
                                        </div>

                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}

                                    </div>
                                @endif
                                @canany(['manage general settings', 'manage company settings'])
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'google_maps_settings' ? ' active show ' : '' }}"
                                        id="google_maps_settings" role="tabpanel">
                                        {{ Form::open(['route' => ['setting.google.maps'], 'method' => 'post']) }}
                                        <div class="row mt-2">
                                            <div class="form-group col-md-12">
                                                {{ Form::label('google_maps_api_key', __('Google Maps API key'), ['class' => 'form-label']) }}
                                                {{ Form::text('google_maps_api_key', $settings['google_maps_api_key'] ?? '', ['class' => 'form-control', 'placeholder' => __('Paste API key from Google Cloud Console'), 'autocomplete' => 'off']) }}
                                                <small class="form-text text-muted">{{ __('Enable Maps JavaScript API and Places API for your project. Leave empty to use .env GOOGLE_MAPS_API_KEY if set.') }}</small>
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endcanany
                                @if (Gate::check('manage 2FA settings') || \App\Support\TwoFaPolicy::requires(\Auth::user()))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == '2FA' ? ' active show ' : '' }}"
                                        id="2FA" role="tabpanel" aria-labelledby="2FA">

                                        {{ Form::model($settings, ['route' => ['setting.twofa.enable'], 'method' => 'post']) }}
                                        <div class="row mt-2">
                                            <div class="col-12">
                                                @if (empty(\Auth::user()->twofa_secret))
                                                    <label class="form-label">
                                                        {{ __('2-factors authentication is currently') }}
                                                        <span class='badge bg-warning'>{{ __('disabled') }}</span>.
                                                        {{ __('To enable') }}:
                                                    </label>
                                                @else
                                                    <h5>
                                                        {{ __('2-factors authentication is currently enable.') }}
                                                        <a href="{{ route('2fa.disable') }}" class="ms-2">
                                                            <span
                                                                class='btn btn-danger btn-rounded'>{{ __('click to disabled') }}</span>
                                                        </a>
                                                    </h5>
                                                @endif
                                            </div>
                                            @if (empty(\Auth::user()->twofa_secret))
                                                <div class="col-12">
                                                    <ol class="list-left-align mt-10">
                                                        <li>
                                                            {!! __('Open your OTP app and <b>scan the following QR-code') !!}</b>
                                                            <p class="text-center">
                                                                <img src="{!! QrCode2FA() !!}" alt="2FA">
                                                            </p>
                                                        </li>

                                                        <li>
                                                            {{ __('Generate a One Time Password (OTP) and enter the value below.') }}
                                                            <div class="col-md-12">
                                                                <div class="form-group">
                                                                    <input name="otp"
                                                                        class="form-control mr-1{{ $errors->has('otp') ? ' is-invalid' : '' }}"
                                                                        type="number" min="0" max="999999"
                                                                        step="1" required autocomplete="off">
                                                                    @if ($errors->has('otp'))
                                                                        <span class="invalid-feedback text-left">
                                                                            <strong>{{ $errors->first('otp') }}</strong>
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </li>
                                                    </ol>
                                                </div>
                                            @endif
                                        </div>
                                        @if (empty(\Auth::user()->twofa_secret))
                                            <div class="row mt-3">
                                                <div class="col-12 text-end">
                                                    {{ Form::submit(__('Verify'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                                </div>
                                            </div>
                                        @endif
                                        {{ Form::close() }}

                                    </div>
                                @endif

                                @if (Gate::check('manage twilio settings'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'twilio' ? ' active show ' : '' }}"
                                        id="twilio" role="tabpanel" aria-labelledby="twilio">

                                        {{ Form::model($settings, ['route' => ['setting.twilio'], 'method' => 'post']) }}

                                        <div class="row">
                                            <div class="form-group col-md-12">
                                                {{ Form::label('twilio_sid', __('twilio SID'), ['class' => 'form-label']) }}
                                                {{ Form::text('twilio_sid', $settings['twilio_sid'], ['class' => 'form-control  mb-2', 'placeholder' => __('Enter SID')]) }}
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group col-md-12">
                                                {{ Form::label('twilio_token', __('twilio Token'), ['class' => 'form-label']) }}
                                                {{ Form::text('twilio_token', $settings['twilio_token'], ['class' => 'form-control  mb-2', 'placeholder' => __('Enter Token')]) }}
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="form-group col-md-12">
                                                {{ Form::label('twilio_from_number', __('twilio From Number'), ['class' => 'form-label']) }}
                                                {{ Form::text('twilio_from_number', $settings['twilio_from_number'], ['class' => 'form-control  mb-2', 'placeholder' => __('Enter From Numner')]) }}
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-6"></div>
                                            <div class="col-6 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}

                                    </div>
                                @endif

                                @if (Gate::check('manage contract template'))
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'contract' ? ' active show ' : '' }}"
                                        id="contract" role="tabpanel" aria-labelledby="contract">
                                        <div class="row">
                                            {{ Form::model($settings, ['route' => ['setting.contract'], 'method' => 'post']) }}

                                            <div class="form-group col-md-12">
                                                {{ Form::label('contract', __('Contract'), ['class' => 'form-label']) }}
                                                {{ Form::textarea('contract', $settings['contract'], ['class' => 'form-control  mb-2', 'placeholder' => __('Enter contract'), 'id' => 'contract_sec']) }}
                                            </div>
                                            <div class="col-12 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                            {{ Form::close() }}
                                        </div>
                                    </div>
                                @endif

                                @can('manage general settings')
                                    <div class="tab-pane {{ !empty($activeTab) && $activeTab == 'warehouse_settings' ? ' active show ' : '' }}"
                                        id="warehouse_settings" role="tabpanel" aria-labelledby="profile-tab-warehouse">
                                        {{ Form::open(['route' => ['setting.warehouse'], 'method' => 'post']) }}
                                        <div class="form-group">
                                            {{ Form::label('warehouse_requisition_executive_threshold', __('วงเงินเบิกอุปกรณ์ที่ต้องส่งผู้บริหาร (CEO) อนุมัติ (บาท)'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::number('warehouse_requisition_executive_threshold', \App\Services\StockRequisitionE2eService::executiveThreshold(), ['data-money-input' => '', 'class' => 'form-control', 'min' => 0, 'max' => 999999999, 'step' => '0.01']) }}
                                            <small class="text-muted d-block mt-1">{{ __('ใบเบิกที่ยอดเกินจำนวนนี้ต้องให้ผู้บริหารอนุมัติต่อจากหัวหน้าคลัง ใส่ 0 เพื่อส่งผู้บริหารทุกใบ') }}</small>
                                        </div>
                                        <div class="form-group mt-3">
                                            {{ Form::label('warehouse_pre_reorder_multiplier', __('ตัวคูณแจ้งเตือนล่วงหน้าอัตโนมัติ (เท่าของจุดสั่งซื้อ)'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::number('warehouse_pre_reorder_multiplier', \App\Support\WarehousePolicySettings::preReorderMultiplier(parentId()), ['class' => 'form-control', 'min' => \App\Support\WarehousePolicySettings::MIN_PRE_REORDER_MULTIPLIER, 'max' => \App\Support\WarehousePolicySettings::MAX_PRE_REORDER_MULTIPLIER, 'step' => '0.01']) }}
                                            <small class="text-muted d-block mt-1">{{ __('เช่น 2 เท่า จุดสั่งซื้อ 5 ชิ้น จะเตือนที่ 10 ชิ้น ใช้กับสินค้าที่ไม่ได้ตั้งจุดเตือนล่วงหน้าเอง เว้นว่างเพื่อปิด') }}</small>
                                        </div>
                                        <div class="form-group mt-3">
                                            {{ Form::label('warehouse_default_second_hand_id', __('คลังมือสองหลักสำหรับรับคืนชุด'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::select('warehouse_default_second_hand_id', ['' => __('Select')] + \App\Models\Warehouse::where('parent_id', parentId())->where('is_active', true)->condition('second_hand')->orderBy('name')->pluck('name', 'id')->all(), \App\Support\WarehousePolicySettings::defaultSecondHandWarehouseId(parentId()), ['class' => 'form-control form-select']) }}
                                            <small class="text-muted d-block mt-1">{{ __('ถ้าไม่เลือก ระบบใช้คลังมือสองแรกที่เปิดใช้งาน ถ้ายังไม่มีคลังมือสองเลย ชุดที่รับคืนจะเข้าคลังเดิมของสินค้า') }}</small>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="form-group col-md-6">
                                                {{ Form::label('requisition_deduction_weekly_cap', __('หักค่าเบิกอุปกรณ์ไม่เกินต่อสัปดาห์ (บาท)'), ['class' => 'form-label fw-semibold']) }}
                                                {{ Form::number('requisition_deduction_weekly_cap', \App\Support\WarehousePolicySettings::requisitionDeductionWeeklyCap(parentId()), ['data-money-input' => '', 'class' => 'form-control', 'min' => 1, 'step' => '0.01']) }}
                                            </div>
                                            <div class="form-group col-md-6">
                                                {{ Form::label('requisition_deduction_monthly_cap', __('หักค่าเบิกอุปกรณ์ไม่เกินต่อเดือน (บาท)'), ['class' => 'form-label fw-semibold']) }}
                                                {{ Form::number('requisition_deduction_monthly_cap', \App\Support\WarehousePolicySettings::requisitionDeductionMonthlyCap(parentId()), ['data-money-input' => '', 'class' => 'form-control', 'min' => 1, 'step' => '0.01']) }}
                                            </div>
                                            <small class="text-muted d-block">{{ __('นับรวมทุกใบเบิกของพนักงานคนเดียวกัน สัปดาห์เริ่มวันจันทร์ ค่าใหม่ใช้กับยอดที่ยืนยันหลังจากนี้ งวดที่จัดไว้แล้วไม่เปลี่ยน') }}</small>
                                        </div>
                                        <div class="form-check mt-3">
                                            <input type="hidden" name="notify_hr_on_site_requisition" value="0">
                                            <input type="checkbox" class="form-check-input" name="notify_hr_on_site_requisition" id="notify_hr_on_site_requisition" value="1" @checked(\App\Support\WarehousePolicySettings::notifyHrOnSiteRequisition(parentId()))>
                                            <label class="form-check-label" for="notify_hr_on_site_requisition">{{ __('แจ้ง HR เมื่อมีใบเบิกอุปกรณ์หน้างาน (ใบเบิกอุปกรณ์ประจำตัวแจ้งทุกใบเสมอ)') }}</label>
                                        </div>
                                        <div class="text-end mt-3">
                                            {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endcan
                                @if (Gate::check('manage general settings') || Gate::check('manage marketing pipeline') || Gate::check('manage marketing dashboard') || \App\Http\Controllers\SettingController::canManageQuotationApprovalSettings(auth()->user()))
                                    <div class="tab-pane mkt-page {{ !empty($activeTab) && $activeTab == 'marketing_settings' ? ' active show ' : '' }}"
                                        id="marketing_settings" role="tabpanel" aria-labelledby="profile-tab-marketing">
                                        <div class="border-bottom pb-3 mb-4">
                                            <h5 class="mb-1">{{ __('Marketing Settings') }}</h5>
                                            <p class="text-muted small mb-0">{{ __('กำหนดเกณฑ์แจ้งเตือนลูกค้าเป้าหมายที่ไม่มีความเคลื่อนไหว และการแจ้งเตือนประจำวัน') }}</p>
                                        </div>
                                        {{ Form::model($settings, ['route' => ['setting.marketing'], 'method' => 'post', 'files' => true]) }}
                                        <div class="row g-4 align-items-start">
                                            <div class="form-group col-md-6 mb-0">
                                                {{ Form::label('marketing_stale_deal_days', __('Inactive Lead Alert Threshold (Days)'), ['class' => 'form-label fw-semibold']) }}
                                                {{ Form::number('marketing_stale_deal_days', $settings['marketing_stale_deal_days'] ?? config('marketing.stale_deal_days', 14), ['class' => 'form-control mb-2', 'min' => 1, 'max' => 365, 'required' => 'required']) }}
                                                <small class="text-muted d-block">{{ __('Default: 14 days. Leads with no contact beyond this number of days will trigger inactive alerts in Lead Tracking and daily notifications.') }}</small>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mkt-info-callout">
                                                    <div class="mkt-info-callout-title">
                                                        <i class="ti ti-chart-pie me-1 text-primary"></i>{{ __('Close Rate Formula') }}
                                                    </div>
                                                    <div class="mkt-info-callout-value">
                                                        {{ __('Closed Won / Total Closed Leads (Won + Lost)') }}
                                                    </div>
                                                    <div class="text-muted small mt-1">
                                                        {{ __('Standard calculation used in Lead Tracking.') }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row g-4 mt-1">
                                            <div class="form-group col-md-6 mb-0">
                                                {{ Form::label('marketing_event_reminder_days', __('เตือนก่อนครบรอบช่วงจัดงานของลูกค้าเดิม (วัน)'), ['class' => 'form-label fw-semibold']) }}
                                                {{ Form::number('marketing_event_reminder_days', marketingEventReminderDays(), ['class' => 'form-control mb-2', 'min' => 1, 'max' => 180, 'required' => 'required']) }}
                                                <small class="text-muted d-block">{{ __('เตือนทั้งลูกค้าที่ทำสัญญาสำเร็จและไม่สำเร็จ ปีละครั้งต่อใบเสนอราคา') }}</small>
                                            </div>
                                        </div>
                                        @if (\App\Http\Controllers\SettingController::canManageQuotationApprovalSettings(auth()->user()))
                                            <div class="border-top pt-3 mt-4">
                                                <h6 class="fw-bold">{{ __('วงเงินอนุมัติใบเสนอราคา') }}</h6>
                                                <div class="form-group col-md-6 mb-0">
                                                    {{ Form::label('marketing_quotation_executive_threshold', __('ยอดรวมสุทธิที่หัวหน้าฝ่ายการตลาดอนุมัติจบได้ (บาท)'), ['class' => 'form-label fw-semibold']) }}
                                                    {{ Form::number('marketing_quotation_executive_threshold', number_format(marketingQuotationExecutiveThreshold(), 2, '.', ''), ['data-money-input' => '', 'class' => 'form-control mb-2', 'min' => 0, 'max' => 9999999999, 'step' => '0.01']) }}
                                                    <small class="text-muted d-block">{{ __('ยอดที่เกินจำนวนนี้ส่งผู้บริหารอนุมัติ ใส่ 0 เพื่อส่งผู้บริหารทุกใบ') }}</small>
                                                </div>
                                            </div>
                                            <div class="border-top pt-3 mt-4">
                                                <h6 class="fw-bold">{{ __('ตราประทับใบเสนอราคาฉบับสมบูรณ์') }}</h6>
                                                <div class="form-check form-switch mb-3">
                                                    <input type="hidden" name="quotation_complete_stamp_enabled" value="0">
                                                    <input type="checkbox" class="form-check-input" id="quotation_complete_stamp_enabled" name="quotation_complete_stamp_enabled" value="1" @checked($settings['quotation_complete_stamp_enabled'] !== '0')>
                                                    <label class="form-check-label" for="quotation_complete_stamp_enabled">{{ __('แสดงตราประทับเมื่ออนุมัติครบแล้ว') }}</label>
                                                </div>
                                                <div class="row g-3">
                                                    <div class="form-group col-md-4 mb-0">
                                                        {{ Form::label('quotation_complete_stamp_text', __('ข้อความตราประทับ'), ['class' => 'form-label']) }}
                                                        {{ Form::text('quotation_complete_stamp_text', $settings['quotation_complete_stamp_text'], ['class' => 'form-control', 'maxlength' => 60]) }}
                                                    </div>
                                                    <div class="form-group col-md-4 mb-0">
                                                        {{ Form::label('quotation_complete_stamp_subtext', __('ข้อความบรรทัดที่สอง'), ['class' => 'form-label']) }}
                                                        {{ Form::text('quotation_complete_stamp_subtext', $settings['quotation_complete_stamp_subtext'], ['class' => 'form-control', 'maxlength' => 60]) }}
                                                    </div>
                                                    <div class="form-group col-md-4 mb-0">
                                                        {{ Form::label('quotation_complete_stamp_image', __('รูปตราประทับ (PNG ไม่เกิน 2 MB)'), ['class' => 'form-label']) }}
                                                        {{ Form::file('quotation_complete_stamp_image', ['class' => 'form-control', 'accept' => 'image/png']) }}
                                                        @if (!empty($settings['quotation_complete_stamp_image']))
                                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings['quotation_complete_stamp_image']) }}" alt="{{ __('รูปตราประทับปัจจุบัน') }}" class="mt-2 border rounded p-1" style="max-height: 70px;">
                                                            <div class="form-check mt-1">
                                                                <input type="checkbox" class="form-check-input" id="remove_stamp" name="remove_quotation_complete_stamp_image" value="1">
                                                                <label class="form-check-label" for="remove_stamp">{{ __('ลบรูปและใช้ตราแบบข้อความ') }}</label>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                        <div class="row mt-4 pt-3 border-top">
                                            <div class="col-12 text-end">
                                                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('script-page')
    <script>
        ckediter('#contract_sec');
    </script>
@endpush
