<head>
    <!-- Required meta tags-->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
    <meta property="og:image" content="{{ asset(Storage::url('upload/seo')) . '/' . $settings['meta_seo_image'] }}">

    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ env('APP_URL') }}">
    <meta property="twitter:title" content="{{ $settings['meta_seo_title'] }}">
    <meta property="twitter:description" content="{{ $settings['meta_seo_description'] }}">
    <meta property="twitter:image"
        content="{{ asset(Storage::url('upload/seo')) . '/' . $settings['meta_seo_image'] }}">

    <!-- shortcut icon-->
    <link rel="icon" href="{{ asset(Storage::url('upload/logo')) . '/' . $settings['company_favicon'] }}"
        type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset(Storage::url('upload/logo')) . '/' . $settings['company_favicon'] }}"
        type="image/x-icon">

    <link rel="stylesheet" href="{{ asset('assets/css/plugins/notifier.css') }}" />
    <!-- [Page specific CSS] start -->
    <link rel="stylesheet" href="{{ asset('assets/css/plugins/datepicker-bs5.min.css') }}" />
    <!-- [Page specific CSS] end -->

    <!-- data tables css -->
    <link rel="stylesheet" href="{{ asset('assets/css/plugins/dataTables.bootstrap5.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/plugins/buttons.bootstrap5.min.css') }}" />

    <!-- [Google Font] Family — Sarabun (Thai) -->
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
    <link href="{{ asset('assets/css/select2/select2.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" id="main-style-link" />
    @if (!empty($settings['custom_color']) && $settings['color_type'] == 'custom')
        <link rel="stylesheet" id="Pstylesheet" href="{{ asset('assets/css/custom-color.css') }}" />
        <script src="{{ asset('js/theme-pre-color.js') }}"></script>
    @else
        <link rel="stylesheet" id="Pstylesheet" href="{{ asset('assets/css/style-preset.css') }}" />
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/sys-layout-fixes.css') }}?v={{ file_exists(public_path('assets/css/sys-layout-fixes.css')) ? filemtime(public_path('assets/css/sys-layout-fixes.css')) : time() }}" />

    @stack('css-page')
    <link href="{{ asset('css/custom.css') }}?v={{ file_exists(public_path('css/custom.css')) ? filemtime(public_path('css/custom.css')) : time() }}" rel="stylesheet">
    <link href="{{ asset('css/warehouse-ui.css') }}?v={{ file_exists(public_path('css/warehouse-ui.css')) ? filemtime(public_path('css/warehouse-ui.css')) : time() }}" rel="stylesheet">
    <link href="{{ asset('css/marketing-ui.css') }}?v={{ file_exists(public_path('css/marketing-ui.css')) ? filemtime(public_path('css/marketing-ui.css')) : time() }}" rel="stylesheet">
    {{-- Feedback #9: ต้องโหลดท้ายสุดเพื่อทับค่าเดิมบนจอเล็ก --}}
    <link href="{{ asset('css/anupol-mobile-responsive.css') }}?v={{ file_exists(public_path('css/anupol-mobile-responsive.css')) ? filemtime(public_path('css/anupol-mobile-responsive.css')) : time() }}" rel="stylesheet">
    <style id="backend-sarabun-font">
        :root {
            --bs-body-font-family: 'Sarabun', 'TH Sarabun New', sans-serif !important;
            --bs-font-sans-serif: 'Sarabun', 'TH Sarabun New', sans-serif !important;
        }
        html,
        body {
            font-family: 'Sarabun', 'TH Sarabun New', sans-serif !important;
        }
        body :where(
            .pc-sidebar, .pc-header, .pc-container, .pc-footer, .pc-content,
            .modal, .modal-content, .dropdown-menu,
            .form-control, .form-select, .btn, .table, .card,
            .card-header, .card-body, .nav-link, .breadcrumb,
            .page-header-title, .dataTables_wrapper, .select2-container,
            h1, h2, h3, h4, h5, h6, p, span, label, a, li, td, th,
            input, textarea, select, button
        ) {
            font-family: 'Sarabun', 'TH Sarabun New', sans-serif !important;
        }
    </style>


</head>
