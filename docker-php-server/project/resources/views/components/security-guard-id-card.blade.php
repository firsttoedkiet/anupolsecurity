@props([
    'photoUrl' => null,
    'name' => '',
    'position' => '',
    'employeeId' => '',
    'companyLineEn' => null,
    'companyNameTh' => null,
    'logoUrl' => null,
    'signatureUrl' => null,
    'signatoryTitle' => null,
])

@php
    $settings = function_exists('settings') ? settings() : [];
    $companyNameThResolved = $companyNameTh ?? ($settings['company_name'] ?? config('app.name'));

    $rawLogo = $logoUrl ?? config('app.security_id_card_logo_url');
    if ($rawLogo && filter_var($rawLogo, FILTER_VALIDATE_URL)) {
        $logoUrlResolved = $rawLogo;
    } elseif ($rawLogo) {
        $logoUrlResolved = asset(ltrim((string) $rawLogo, '/'));
    } else {
        $logoUrlResolved = asset('upload/logo/favicon.png');
    }

    $companyLineEnResolved = $companyLineEn ?? config('app.security_id_card_company_line_en');
    $companyLineEnResolved = is_string($companyLineEnResolved) ? trim($companyLineEnResolved) : '';

    $signatoryTitleResolved = $signatoryTitle ?? __('Managing Director');

    $photoUrlResolved = $photoUrl ?: asset(Storage::url('upload/profile/avatar.jpg'));

    $defaultSignaturePath = resource_path('views/components/license.png');
    if (filled($signatureUrl)) {
        $signatureResolved = $signatureUrl;
    } elseif (is_readable($defaultSignaturePath)) {
        $signatureResolved = 'data:image/png;base64,' . base64_encode((string) file_get_contents($defaultSignaturePath));
    } else {
        $signatureResolved = null;
    }

    $positionTrimmed = trim((string) $position);
    $positionNormalized = strtolower($positionTrimmed);
    $positionDisplay = match ($positionNormalized) {
        'security guard' => __('Security Guard'),
        'security chief' => __('Security Chief'),
        default => $positionTrimmed === '' ? '' : __($positionTrimmed),
    };
@endphp

<div {{ $attributes->merge(['class' => 'sg-card']) }}>
    <!-- Background Stripes Layer -->
    <div class="sg-card__stripes" aria-hidden="true">
        <div class="sg-card__stripe" style="width: 32%"></div>
        <div class="sg-card__stripe" style="width: 24%"></div>
        <div class="sg-card__stripe" style="width: 24%"></div>
        <div class="sg-card__stripe" style="width: 6%"></div>
    </div>

    <!-- Foreground Content Layer -->
    <div class="sg-card__content">
        <!-- Top EN Text Header -->
        <div class="sg-card__header-en">
            SECURITY ANUPOL INTERGROUP CO. LTD
        </div>

        <!-- Photo and Logo Area -->
        <div class="sg-card__upper">
            <div class="sg-card__photo-container">
                <img src="{{ $photoUrlResolved }}" alt="{{ $name }}" class="sg-card__photo" loading="lazy">
            </div>
            
            <div class="sg-card__logo-container">
                <img src="{{ $logoUrlResolved }}" alt="{{ $companyNameThResolved }}" class="sg-card__logo" loading="lazy">
            </div>
        </div>

        <!-- Information Fields -->
        <div class="sg-card__info">
            <div class="sg-card__info-row">
                <span class="sg-card__label">{{ __('ชื่อ') }}</span>
                <span class="sg-card__value">{{ $name }}</span>
            </div>
            <div class="sg-card__info-row">
                <span class="sg-card__label">{{ __('ตำแหน่ง') }}</span>
                <span class="sg-card__value">{{ $positionDisplay }}</span>
            </div>
            <div class="sg-card__info-row">
                <span class="sg-card__label">{{ __('รหัสพนักงาน') }}</span>
                <span class="sg-card__value">{{ $employeeId }}</span>
            </div>
        </div>

        <!-- Signature Section -->
        <div class="sg-card__signature-section">
            <div class="sg-card__sign-wrapper">
                <span class="sg-card__sign-label">{{ __('ลงชื่อ') }}</span>
                <div class="sg-card__sign-line-box">
                    @if ($signatureResolved)
                        <img src="{{ $signatureResolved }}" class="sg-card__sign-img" alt="" loading="lazy">
                    @endif
                </div>
            </div>
            <div class="sg-card__sign-title">{{ $signatoryTitleResolved }}</div>
        </div>
    </div>
</div>

<style>
    .sg-card {
        position: relative;
        width: 100%;
        max-width: 250px;
        aspect-ratio: 54 / 86; /* Standard CR80 ratio */
        background-color: #ffffff;
        border-radius: 6px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        border: 1px solid #d1d5db;
        font-family: 'Sarabun', 'Noto Sans Thai', system-ui, sans-serif;
        color: #1f2937;
        overflow: hidden;
        margin: 0 auto;
        box-sizing: border-box;
    }

    /* Background Stripes */
    .sg-card__stripes {
        position: absolute;
        top: 0;
        bottom: 0;
        right: 0;
        width: 33%; /* Roughly 1/3 of the card */
        display: flex;
        justify-content: space-between;
        z-index: 1;
    }

    .sg-card__stripe {
        background-color: #f26622; /* Vibrant Anupol orange */
        height: 100%;
    }

    /* Foreground Content */
    .sg-card__content {
        position: absolute;
        inset: 0;
        z-index: 10;
        display: flex;
        flex-direction: column;
        padding: 10px 8px 8px 8px;
    }

    /* Top English Header */
    .sg-card__header-en {
        color: #5b9bd5; /* Light blue color matching image */
        font-size: 0.58rem;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
        letter-spacing: 0.2px;
        margin-bottom: 2px;
        text-shadow: 1px 1px 0 #fff, -1px -1px 0 #fff, 1px -1px 0 #fff, -1px 1px 0 #fff; /* Ensure it is readable over backgrounds */
        transform: scaleY(1.05); /* Slight vertical stretch for realism */
    }

    /* Upper Container for Photo and Logo alignment */
    .sg-card__upper {
        display: flex;
        position: relative;
        margin-bottom: 4px;
        min-height: 120px;
    }

    /* Photo Styling */
    .sg-card__photo-container {
        width: 53%; /* Takes up left half */
        padding-left: 4px;
    }

    .sg-card__photo {
        width: 100%;
        aspect-ratio: 3 / 4;
        object-fit: cover;
        display: block;
        background-color: #007bc4; /* Default blue background if transparent */
    }

    /* Logo Styling */
    .sg-card__logo-container {
        position: absolute;
        top: 10px; /* Tweaked slightly upwards to accommodate larger size */
        right: 2px; /* Pull a bit closer to the right edge */
        width: 105px;
        display: flex;
        justify-content: center;
        align-items: center;
        pointer-events: none;
    }

    .sg-card__logo {
        width: 95px;
        height: 95px;
        object-fit: contain;
        background-color: #ffffff; /* Solid white background */
        border-radius: 50%;
        padding: 1px; /* ลด border ตรงนี้ครับ (ระยะห่างด้านในขอบสีขาว) */
        border: 1px solid #ffffff; /* และลดตรงนี้ครับ (ความหนาของเส้นขอบนอก) */
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.12), 0 2px 4px rgba(0, 0, 0, 0.08); /* Premium badge shadow */
    }

    /* Information Section (ชื่อ / ตำแหน่ง / รหัสพนักงาน — ขนาดตัวอักษรเล็กลงเฉพาะบล็อกนี้) */
    .sg-card__info {
        padding-left: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #111827; /* Dark text */
        line-height: 1.3;
        margin-top: 4px;
        text-shadow: 1px 1px 2px rgba(255,255,255,0.9); /* Improves readability over orange stripes */
    }

    .sg-card__info-row {
        display: flex;
        margin-bottom: 2px;
        white-space: nowrap;
    }

    .sg-card__label {
        margin-right: 6px;
    }

    .sg-card__value {
        /* Value matches weight of label in output */
    }

    /* Signature Section */
    .sg-card__signature-section {
        margin-top: auto; /* Pushes to bottom */
        display: flex;
        flex-direction: column;
        align-items: center; /* Centers horizontally */
        margin-bottom: 4px;
        text-shadow: 1px 1px 2px rgba(255,255,255,0.9); /* Readability over stripes */
    }

    .sg-card__sign-wrapper {
        display: flex;
        align-items: flex-end;
    }

    .sg-card__sign-label {
        font-size: 0.8rem;
        font-weight: 700;
        margin-right: 6px;
        padding-bottom: 2px;
    }

    .sg-card__sign-line-box {
        width: 100px; /* Line width */
        border-bottom: 1px solid #374151; /* Dark grey line */
        height: 35px; /* Room for signature */
        position: relative;
    }

    .sg-card__sign-img {
        position: absolute;
        bottom: 2px; /* Just above line */
        left: 50%;
        transform: translateX(-50%);
        max-height: 35px;
        max-width: 100px;
        object-fit: contain;
    }

    .sg-card__sign-title {
        font-size: 0.75rem;
        font-weight: 700;
        margin-top: 5px;
        margin-left: 28px; /* Visually center under the line block */
        color: #374151;
    }
</style>
