{{--
    หัวกระดาษจาก $settings (ตั้งค่าระบบ) — ใช้กับใบเสนอราคา (หน้าจอ + PDF)

    @param array $settings จาก settings() หรือส่งมาจาก controller
    @param string $letterheadSettingsLayout 'table' | 'pdf_div'
    @param string $letterheadLogoMaxHeight default 115px
    @param string $letterheadCertMaxHeight default 66px
    @param bool $letterheadPdfMode ใช้ public_path() สำหรับรูป (DomPDF)
--}}
@php
    $settings = $settings ?? settings();
    $layout = $letterheadSettingsLayout ?? 'table';
    $docLetterhead = documentLetterheadSettings();
    $logoH = $docLetterhead['logo_max_height'];
    $certH = $docLetterhead['cert_max_height'];
    $lines = documentLetterheadContent($settings);

    $logoPath = public_path('upload/logo/favicon.png');
    $certPath = public_path('upload/logo/sublogo-header.jpg');
    $usePdf = ! empty($letterheadPdfMode);
    if ($usePdf) {
        $logoUrl = file_exists($logoPath) ? $logoPath : '';
        $certUrl = file_exists($certPath) ? $certPath : '';
    } else {
        $logoUrl = file_exists($logoPath) ? asset('upload/logo/favicon.png') : '';
        $certUrl = file_exists($certPath) ? asset('upload/logo/sublogo-header.jpg') : '';
    }

    $tableClass = trim('quotation-letterhead ' . ($letterheadTableClass ?? ''));
@endphp
@if (empty($skipLetterheadStyles))
    @include('partials.print-company-letterhead-styles', array_merge($docLetterhead, [
        'letterheadLogoMaxHeight' => $logoH,
        'letterheadCertMaxHeight' => $certH,
    ]))
@endif
@if($layout === 'pdf_div')
    <div class="header quotation-letterhead">
        <div class="header-cell letterhead-logo-cell">
            @if($logoUrl !== '')
            <img src="{{ $logoUrl }}" style="max-height: {{ $logoH }}; width: auto;" alt="Logo">
            @endif
        </div>
        <div class="header-cell letterhead-info-cell">
            <div class="letterhead-name-th">{{ $lines['name_th'] }}</div>
            <div class="letterhead-name-en">{{ $lines['name_en'] }}</div>
            <div class="letterhead-address-th letterhead-text-line">{{ $lines['address_th'] }}</div>
            <div class="letterhead-contact-line letterhead-text-line">{{ $lines['contact_line'] }}</div>
            <div class="letterhead-address-en letterhead-text-line">{{ $lines['address_en'] }}</div>
        </div>
        <div class="header-cell letterhead-cert-cell">
            @if($certUrl !== '')
            <img src="{{ $certUrl }}" style="max-height: {{ $certH }}; width: auto;" alt="GCL / UKAS Certification">
            @endif
        </div>
    </div>
@else
    @php
        $borderStyle = ($hideLetterheadBorder ?? false) ? 'none' : '2px solid #000';
    @endphp
    <table class="{{ $tableClass }}" style="width: 100%; border: none; border-bottom: {{ $borderStyle }}; padding-bottom: 10px; margin-bottom: 10px;">
        <colgroup>
            <col class="letterhead-col-logo">
            <col class="letterhead-col-info">
            <col class="letterhead-col-cert">
        </colgroup>
        <tr>
            <td class="letterhead-logo-cell">
                @if($logoUrl !== '')
                <img src="{{ $logoUrl }}" style="max-height: {{ $logoH }}; width: auto; display: block;" alt="Logo">
                @endif
            </td>
            <td class="letterhead-info-cell">
                <div class="letterhead-name-th">{{ $lines['name_th'] }}</div>
                <div class="letterhead-name-en">{{ $lines['name_en'] }}</div>
                <div class="letterhead-address-th letterhead-text-line">{{ $lines['address_th'] }}</div>
                <div class="letterhead-contact-line letterhead-text-line">{{ $lines['contact_line'] }}</div>
                <div class="letterhead-address-en letterhead-text-line">{{ $lines['address_en'] }}</div>
            </td>
            <td class="letterhead-cert-cell">
                @if($certUrl !== '')
                <img src="{{ $certUrl }}" style="max-height: {{ $certH }}; width: auto; display: block; margin-left: auto;" alt="GCL / UKAS Certification">
                @endif
                @if(($letterheadRightText ?? '') !== '')
                    <span class="letterhead-right-text">{{ $letterheadRightText }}</span>
                @endif
            </td>
        </tr>
    </table>
@endif
