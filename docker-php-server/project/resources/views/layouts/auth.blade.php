<!DOCTYPE html>
@php
    use App\Models\AuthPage;

    $settings = settings();
    $authPage = AuthPage::where('parent_id', 1)->first();
    $titles = $authPage && !empty($authPage->title) ? json_decode($authPage->title, true) : [];
    $descriptions = $authPage && !empty($authPage->description) ? json_decode($authPage->description, true) : [];
@endphp

<html lang="en">

<head>
    <!-- Required meta tags-->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ env('APP_NAME') }} - @yield('tab-title')</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />

    <meta name="author" content="{{ !empty($settings['app_name']) ? $settings['app_name'] : env('APP_NAME') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ !empty($settings['app_name']) ? $settings['app_name'] : env('APP_NAME') }} - @yield('page-title') </title>

    <meta name="title" content="{{ $settings['meta_seo_title'] }}">
    <meta name="keywords" content="{{ $settings['meta_seo_keyword'] }}">
    <meta name="description" content="{{ $settings['meta_seo_description'] }}">


    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ env('APP_URL') }}">
    <meta property="og:title" content="{{ $settings['meta_seo_title'] }}">
    <meta property="og:description" content="{{ $settings['meta_seo_description'] }}">
    <meta property="og:image" content="{{ asset('upload/seo/' . $settings['meta_seo_image']) }}">

    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ env('APP_URL') }}">
    <meta property="twitter:title" content="{{ $settings['meta_seo_title'] }}">
    <meta property="twitter:description" content="{{ $settings['meta_seo_description'] }}">
    <meta property="twitter:image" content="{{ asset('upload/seo/' . $settings['meta_seo_image']) }}">

    <link rel="icon" href="{{ asset(Storage::url('upload/logo')) . '/' . (!empty($settings['company_favicon']) ? $settings['company_favicon'] : 'favicon.png') }}" type="image/x-icon" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Sarabun:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap"
        id="main-font-link" />
    <link rel="stylesheet" href="{{ asset('assets/fonts/phosphor/duotone/style.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/fonts/tabler-icons.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/fonts/feather.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/fonts/fontawesome.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/fonts/material.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" id="main-style-link" />
    @if (!empty($settings['custom_color']) && $settings['color_type'] == 'custom')
        <link rel="stylesheet" id="Pstylesheet" href="{{ asset('assets/css/custom-color.css') }}" />
        <script src="{{ asset('js/theme-pre-color.js') }}"></script>
    @else
        <link rel="stylesheet" id="Pstylesheet" href="{{ asset('assets/css/style-preset.css') }}" />
    @endif
    <link href="{{ asset('css/custom.css') }}?v={{ file_exists(public_path('css/custom.css')) ? filemtime(public_path('css/custom.css')) : time() }}" rel="stylesheet">
    <style>
        html, body { font-family: 'Sarabun', 'TH Sarabun New', sans-serif !important; }
        .auth-main .auth-wrapper.v2 .auth-form .logo + .card { margin-top: 0 !important; }
        .auth-main .auth-wrapper .auth-form .logo img.brand-logo {
            padding-right: 0 !important;
            padding-left: 0 !important;
            display: block;
            margin-left: auto;
            margin-right: auto;
            max-height: 120px;
            width: auto;
            height: auto;
        }
        .auth-main .auth-wrapper.v2 .auth-form .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            text-align: center;
        }
        .auth-main .auth-wrapper.v2 .auth-form .logo > a {
            display: inline-flex;
            justify-content: center;
        }
        .auth-main .auth-wrapper.v2 .auth-form .logo .auth-brand-titles {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .auth-main .auth-wrapper.v2 .auth-form .auth-brand-title-primary {
            color: #c41e3a;
            font-size: clamp(0.65rem, 2.6vw, 1.1rem);
            letter-spacing: 0.02em;
            text-shadow: 0 1px 0 rgba(0, 0, 0, 0.08);
            white-space: nowrap;
        }
        .auth-main .auth-wrapper.v2 .auth-form .auth-brand-title-secondary {
            color: #2c3e50;
            font-size: 0.75rem;
            letter-spacing: 0.04em;
            text-shadow: 0 1px 0 rgba(0, 0, 0, 0.06);
        }
        @media (max-width: 575.98px) {
            .auth-main .auth-wrapper.v2 .auth-form .auth-brand-title-primary {
                font-size: clamp(0.82rem, 4.2vw, 1.05rem);
            }
            .auth-main .auth-wrapper.v2 .auth-form .auth-brand-title-secondary {
                font-size: 0.62rem;
            }
        }
    </style>
</head>

<body
    data-pc-preset="{{ !empty($settings['color_type']) && $settings['color_type'] == 'custom' ? 'custom' : $settings['accent_color'] }}"
    data-pc-sidebar-theme="light" data-pc-sidebar-caption="{{ $settings['sidebar_caption'] }}"
    data-pc-direction="{{ $settings['theme_layout'] }}" data-pc-theme="{{ $settings['theme_mode'] }}">
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>
    <div class="auth-main">
        <div class="auth-wrapper v2">
            <div class="auth-form">
                <div class="logo text-center mb-3">
                    <a href="{{ route('home') }}" class="d-inline-block"><img src="{{ asset('upload/logo/favicon.png') }}"
                            alt="{{ !empty($settings['app_name']) ? $settings['app_name'] : config('app.name') }}"
                            class="img-fluid brand-logo" /></a>
                    <div class="auth-brand-titles mt-3 px-2">
                        <div class="auth-brand-title-primary text-uppercase">SECURITY ANUPOL INTERGRROUP</div>
                        <div class="auth-brand-title-secondary text-uppercase fw-bold mt-1">SECURITY GUARD MANAGENT SYSTEM</div>
                    </div>
                </div>
                @yield('content')
            </div>


            @if (!empty($authPage) && $authPage->section == 1)
                <div class="auth-sidecontent">
                    <div class="p-3 px-lg-5 text-center">
                        <div id="carouselExampleIndicators" class="carousel slide carousel-dark"
                            data-bs-ride="carousel">
                            <div class="carousel-inner">
                                @foreach ($titles as $index => $title)
                                    <div class="carousel-item {{ $index == 0 ? 'active' : '' }}">
                                        <h1><b>{{ $title }}</b></h1>
                                        <p class="f-12 mt-4">{{ $descriptions[$index] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="carousel-indicators position-relative">
                                @foreach ($titles as $index => $title)
                                    <button type="button" data-bs-target="#carouselExampleIndicators"
                                        data-bs-slide-to="{{ $index }}"
                                        class="{{ $index == 0 ? 'active' : '' }}"
                                        aria-current="{{ $index == 0 ? 'true' : 'false' }}"
                                        aria-label="Slide {{ $index + 1 }}"></button>
                                @endforeach
                            </div>
                        </div>
                        <img src="{{ asset($authPage->image) }}" alt="images" class="img-fluid mt-3 w-75" />
                    </div>
                </div>
            @endif


        </div>
    </div>
    <script src="{{ asset('js/jquery.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/fonts/custom-font.js') }}"></script>
    <script src="{{ asset('assets/js/pcoded.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/feather.min.js') }}"></script>

    @stack('script-page')
    @if (file_exists(public_path('js/backend-font.js')))
        <script src="{{ asset('js/backend-font.js') }}?v={{ filemtime(public_path('js/backend-font.js')) }}"></script>
    @endif
</body>

</html>
