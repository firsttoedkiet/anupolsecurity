{{--
    CSS หัวกระดาษบริษัท — ใช้ร่วมกับ partials.print-company-letterhead-settings

    @param string $letterheadLogoMaxHeight default 115px
    @param string $letterheadCertMaxHeight default 66px
--}}
@php
    $docLetterhead = documentLetterheadSettings();
    $logoH = $letterheadLogoMaxHeight ?? $docLetterhead['logo_max_height'];
    $certH = $letterheadCertMaxHeight ?? $docLetterhead['cert_max_height'];
    $nameThRem = $name_th_font_rem ?? $docLetterhead['name_th_font_rem'];
    $nameEnRem = $name_en_font_rem ?? $docLetterhead['name_en_font_rem'];
    $addressPx = $address_font_px ?? $docLetterhead['address_font_px'];
    $logoColPx = $logo_col_width_px ?? $docLetterhead['logo_col_width_px'];
    $certColPx = $cert_col_width_px ?? $docLetterhead['cert_col_width_px'];
    // ตัวอักษร TH Sarabun New แคบกว่า Sarabun ราว 1.5 เท่า จึงขยายค่าที่ตั้งไว้ให้ดูเท่าเดิม PDF เนื้อที่จำกัดจึงขยายน้อยกว่า
    $fontScale = !empty($letterheadPdfMode) ? 1.15 : 1.4;
    // dompdf เผื่อความสูงบรรทัดของฟอนต์นี้มากกว่าเบราว์เซอร์
    $lineHeight = !empty($letterheadPdfMode) ? 0.8 : 1.15;
@endphp
<style>
    @if (empty($letterheadPdfMode))
    @font-face { font-family: 'TH Sarabun New'; font-weight: 400; src: url('{{ asset('fonts/th-sarabun-new/THSarabunNew.ttf') }}') format('truetype'); }
    @font-face { font-family: 'TH Sarabun New'; font-weight: 700; src: url('{{ asset('fonts/th-sarabun-new/THSarabunNew-Bold.ttf') }}') format('truetype'); }
    @endif
    .quotation-letterhead, .quotation-letterhead * { font-family: 'TH Sarabun New', 'TH Sarabun PSK', 'Sarabun', sans-serif !important; }
    .quotation-letterhead {
        width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
    }
    .quotation-letterhead .letterhead-col-logo {
        width: {{ $logoColPx }}px !important;
    }
    .quotation-letterhead .letterhead-col-info {
        width: auto !important;
    }
    .quotation-letterhead .letterhead-col-cert {
        width: {{ $certColPx }}px !important;
    }
    .quotation-letterhead .letterhead-logo-cell {
        width: {{ $logoColPx }}px !important;
        min-width: {{ $logoColPx }}px;
        vertical-align: middle !important;
        padding: 0 12px 0 0 !important;
        border: none !important;
    }
    .quotation-letterhead .letterhead-info-cell {
        vertical-align: middle !important;
        padding: 0 6px 0 0 !important;
        border: none !important;
        text-align: left !important;
        width: auto !important;
        min-width: 0 !important;
    }
    .quotation-letterhead .letterhead-cert-cell {
        width: {{ $certColPx }}px !important;
        vertical-align: top !important;
        text-align: right !important;
        padding: 0 !important;
        border: none !important;
    }
    .quotation-letterhead .letterhead-logo-cell img {
        display: block;
        max-width: 100%;
        max-height: {{ $logoH }};
        width: auto;
        height: auto;
        object-fit: contain;
    }
    .quotation-letterhead .letterhead-cert-cell img {
        display: block !important;
        margin-left: auto !important;
        max-width: 100%;
        max-height: {{ $certH }} !important;
        width: auto !important;
        height: auto !important;
        object-fit: contain;
    }
    .quotation-letterhead .letterhead-name-th,
    .quotation-letterhead .letterhead-name-en {
        display: block !important;
        white-space: nowrap !important;
    }
    .quotation-letterhead .letterhead-name-th {
        font-size: {{ round($nameThRem * $fontScale, 2) }}rem !important;
        font-weight: 700 !important;
        line-height: {{ $lineHeight }} !important;
        color: #1a4480 !important;
        margin: 0 0 0.1rem 0 !important;
    }
    .quotation-letterhead .letterhead-name-en {
        font-size: {{ round($nameEnRem * $fontScale, 2) }}rem !important;
        font-weight: 700 !important;
        line-height: {{ $lineHeight }} !important;
        color: #1a4480 !important;
        text-transform: uppercase;
        margin: 0 0 0.12rem 0 !important;
    }
    .quotation-letterhead .letterhead-address-th,
    .quotation-letterhead .letterhead-contact-line,
    .quotation-letterhead .letterhead-address-en,
    .quotation-letterhead .letterhead-contact,
    .quotation-letterhead .letterhead-text-line {
        display: block !important;
        font-size: {{ round($addressPx * $fontScale, 1) }}px !important;
        line-height: {{ $lineHeight }} !important;
        color: #000 !important;
        margin: 0 !important;
        padding: 0 !important;
        white-space: nowrap !important;
    }
    .quotation-letterhead .letterhead-text-line + .letterhead-text-line {
        margin-top: 0 !important;
    }
    .quotation-letterhead.header {
        display: table;
        width: 100%;
        table-layout: auto;
        border-bottom: 2px solid #000;
        padding-bottom: 10px;
        margin-bottom: 10px;
    }
    .quotation-letterhead.header .header-cell {
        display: table-cell;
        vertical-align: top;
    }
    .quotation-letterhead.header .letterhead-logo-cell {
        width: {{ $logoColPx }}px;
        padding-right: 14px;
    }
    .quotation-letterhead.header .letterhead-info-cell {
        padding-right: 10px;
    }
    .quotation-letterhead.header .letterhead-cert-cell {
        width: {{ $certColPx }}px;
        text-align: right;
    }
</style>
