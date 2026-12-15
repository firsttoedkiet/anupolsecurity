{{--
    หัวกระดาษบริษัทสำหรับเอกสารพิมพ์ — แก้ที่ไฟล์นี้ที่เดียว

    @param string $letterheadPreset 'default' | 'employment'
    @param string|null $letterheadRowClass ถ้ากำหนด จะใช้แทนคลาสแถวเริ่มต้น (เช่น mb-3 pb-3 pt-5)
    @param string $letterheadLogoMaxHeight เช่น 115px, 55px
    @param string $letterheadCertMaxHeight เช่น 58px, 45px
    @param bool $letterheadPdfMode true = ใช้ public_path() สำหรับรูป (DomPDF)
--}}
@php
    $preset = $letterheadPreset ?? 'default';
    $isEmployment = $preset === 'employment';

    if (! $isEmployment) {
        $extraClass = '';
        if (! empty($letterheadRowClass)) {
            $extraClass = trim(preg_replace('/\b(row|align-items-\S+|col-\S+|col-auto|ps-\d+|pe-\d+)\b/u', ' ', $letterheadRowClass));
        }
    }

    if ($isEmployment) {
        $docLetterhead = documentLetterheadSettings();
        $logoMax = $docLetterhead['logo_max_height'];
        $certMax = $docLetterhead['cert_max_height'];

        if (! empty($letterheadRowClass)) {
            $rowClass = $letterheadRowClass;
        } else {
            $rowClass = 'row ec-letterhead align-items-start mb-3 pb-3';
        }

        $logoImgClass = trim('ec-letterhead-logo ' . ($letterheadLogoImgClass ?? ''));
        $certImgClass = trim('ec-letterhead-cert ' . ($letterheadCertImgClass ?? ''));
        $logoImgStyle = 'max-height: ' . $logoMax . '; width: auto;';
        $certImgStyle = 'max-height: ' . $certMax . '; width: auto;';

        $lines = documentLetterheadContent();

        $usePdf = ! empty($letterheadPdfMode);
        if ($usePdf) {
            $logoPath = public_path('upload/logo/favicon.png');
            $certPath = public_path('upload/logo/sublogo-header.jpg');
            $logoSrc = file_exists($logoPath) ? $logoPath : '';
            $certSrc = file_exists($certPath) ? $certPath : '';
        } else {
            $logoSrc = asset('upload/logo/favicon.png');
            $certSrc = asset('upload/logo/sublogo-header.jpg');
        }
    }
@endphp
@if (! $isEmployment)
    @if($extraClass !== '')
        <div class="{{ $extraClass }}">
    @endif
    @include('partials.print-company-letterhead-settings', [
        'settings' => $settings ?? settings(),
        'letterheadPdfMode' => ! empty($letterheadPdfMode),
        'letterheadTableClass' => $letterheadTableClass ?? '',
    ])
    @if($extraClass !== '')
        </div>
    @endif
@else
<div class="{{ $rowClass }}" style="border-bottom: 2px solid #000;">
    <div class="col-auto">
        @if($logoSrc !== '')
            <img src="{{ $logoSrc }}" @if($logoImgClass !== '') class="{{ $logoImgClass }}" @endif style="{{ $logoImgStyle }}" alt="Logo">
        @endif
    </div>
    <div class="col ps-0">
        <h5 class="ec-letterhead-title mb-0 fw-bold text-dark">{{ $lines['name_th'] }}</h5>
        <h6 class="ec-letterhead-subtitle mb-2 fw-bold text-dark text-uppercase">{{ $lines['name_en'] }}</h6>
        <div class="ec-letterhead-address letterhead-text-line" style="font-size: 0.95em; line-height: 1.35; color: #000;">{{ $lines['address_th'] }}</div>
        <div class="letterhead-text-line" style="font-size: 0.95em; line-height: 1.35; color: #000;">{{ $lines['contact_line'] }}</div>
        <div class="letterhead-text-line" style="font-size: 0.95em; line-height: 1.35; color: #000; margin: 6px 0 0 0;">{{ $lines['address_en'] }}</div>
    </div>
    <div class="col-auto text-end">
        @if($certSrc !== '')
            <img src="{{ $certSrc }}" @if($certImgClass !== '') class="{{ $certImgClass }}" @endif style="{{ $certImgStyle }}" alt="GCL / UKAS Certification">
        @endif
    </div>
</div>
@endif
