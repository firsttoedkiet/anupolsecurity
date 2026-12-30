<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('Quotation') }} - {{ $quotation->quotation_prefix_id }}</title>
    @include('marketing.partials.print-style')
    <style>
        /* ให้ใบเสนอราคาทั่วไปจบในหน้าเดียว รวมหมายเหตุท้ายเอกสาร */
        @page { margin: 8mm 14mm 7mm; }
        body { font-family: "TH Sarabun New", "DejaVu Sans", sans-serif; font-size: 14pt; line-height: 0.85; color: #000; }
        .quotation-letterhead .letterhead-logo-cell img { max-height: 84px !important; }
        .quotation-letterhead { margin-bottom: 2px !important; padding-bottom: 2px !important; }
        .header { display: table; width: 100%; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 2px solid #000; }
        .header-cell { display: table-cell; vertical-align: top; }
        .doc-title { text-align: center; font-weight: bold; font-size: 18pt; margin: 2px 0; }
        /* dompdf ไม่อ่านความกว้างจาก <col> จึงกำหนดที่ช่องข้อมูลแทน */
        .quotation-table { width: 100%; border-collapse: collapse; margin: 5px 0; }
        .quotation-cell-day { width: 12.5%; }
        .quotation-table tbody .quotation-cell-hours { width: 25.6%; font-size: 12pt; }
        .quotation-cell-position { width: 12.9%; }
        .quotation-table tbody .quotation-cell-num { width: 9%; }
        .quotation-table tbody .quotation-cell-money { width: 11%; }
        .quotation-table th, .quotation-table td { border: 1px solid #000; padding: 0 4px 2px; font-size: 13pt; vertical-align: middle; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .quotation-customer-line { margin: 0 0 2px; }
        .quotation-check-item { margin-right: 14px; }
        .quotation-table thead th { background-color: #e9ecef; font-weight: bold; text-align: center; }
        .quotation-table-banner-row th { background: #fff !important; text-align: center; font-weight: bold; }
        .quotation-summary-label { white-space: nowrap; }
        .quotation-summary-grand-row td { border-top: 2px solid #000 !important; }
        .quotation-summary-words-row td { text-align: center; font-weight: bold; }
        .quotation-cell-money, .quotation-cell-num { white-space: nowrap; }
        .quotation-equipment-table th, .quotation-equipment-table td { font-size: 12pt; line-height: 0.75; }
        .quotation-equipment-table thead { display: table-header-group; }
        .quotation-equipment-table tr { page-break-inside: avoid; }
        .quotation-equipment-table .quotation-eq-no { width: 6%; }
        .quotation-equipment-table .quotation-eq-qty, .quotation-equipment-table .quotation-eq-unit { width: 8%; }
        .quotation-equipment-table .quotation-eq-type, .quotation-equipment-table .quotation-eq-money, .quotation-equipment-table .quotation-eq-remark { width: 13%; }
        .std-sig-table { page-break-inside: avoid; }
        .contact-block { border: none; background: transparent; padding: 0; margin: 0; font-size: 12pt; line-height: 0.8; }
        .std-sig-table { font-size: 13pt; margin-top: 4px; }
        .std-sig-table .std-sig-cell { padding: 0 4px 3px; }
        .quotation-customer-label { font-weight: bold; display: inline-block; min-width: 120px; }
        .quotation-check-box { display: inline-block; width: 12px; height: 12px; border: 1px solid #000; text-align: center; line-height: 10px; font-size: 9px; font-family: "DejaVu Sans"; }
        .notes { page-break-inside: avoid; margin-top: 3px; padding-top: 0; border-top: none; font-size: 12pt; line-height: 0.75; }
    </style>
</head>
<body>
    @include('partials.print-company-letterhead-settings', [
        'settings' => $settings,
        'letterheadSettingsLayout' => 'table',
        // dompdf ถูกปิด enable_remote (SYS hardening) — ต้องส่งเป็น path ไฟล์ใน chroot ไม่ใช่ URL
        'letterheadPdfMode' => true,
    ])

    @include('quotation.partials.complete-stamp', ['quotation' => $quotation, 'settings' => $settings])
    <div class="doc-title">{{ __('Quotation') }}</div>

    @include('quotation.partials.customer-info-block', ['quotation' => $quotation])

    @include('quotation.partials.pricing-table', ['quotation' => $quotation])

    @include('quotation.partials.equipment-table', ['quotation' => $quotation, 'showInternalCost' => false, 'showPrices' => $quotation->show_equipment_price_on_pdf ?? true])

    <div class="contact-block">
        @if(!empty($quotation->notes))
        <strong>{{ __('หมายเหตุ') }}:</strong><br>
        <div style="white-space: pre-wrap; margin-bottom: 3px;">{{ $quotation->notes }}</div>
        @endif
        <strong>{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด' }}</strong><br>
        {{ __('We hope to receive your approval in providing security services to your organization and thank you for your trust in our security services.') }}<br>
        {{ __('If you need more information, please contact Mr. Satit Sihamat at 0922801417 / anupol2550@hotmail.com') }}<br>
    </div>

    @include('partials.standard-signature-block', ['slots' => app(\App\Services\Marketing\ApproverSignatureService::class)->printableSlots($quotation, true)])

    @php $footerNotes = quotationFooterNotes($quotation, $settings); @endphp
    <div class="notes" style="margin-top: 4px; margin-bottom: 0; padding-top: 0; border-top: none;">
        <strong>{{ ($quotation->vat_included ?? true) ? __('Note: This price includes VAT and is valid for 180 days.') : __('Note: This price excludes VAT and is valid for 180 days.') }}</strong><br>
        @foreach ($footerNotes as $index => $note)
            @if (trim((string) $note) !== '')
                {{ $index }}. {{ $note }}<br>
            @endif
        @endforeach
    </div>

    @if(!empty($quotation->images) && count($quotation->images) > 0)
    <p style="font-weight: bold; margin-top: 12px; margin-bottom: 8px;">{{ __('Related images') }}</p>
    <div>
        @foreach($quotation->images as $img)
        @php
            $imgPath = storage_path('app/public/upload/quotation/' . $img);
            $ext = strtolower(pathinfo($img, PATHINFO_EXTENSION));
            $mime = in_array($ext, ['png','gif','webp']) ? 'image/' . $ext : 'image/jpeg';
        @endphp
        @if(file_exists($imgPath))
        <img src="data:{{ $mime }};base64,{{ base64_encode(file_get_contents($imgPath)) }}" alt="" style="max-width: 120px; max-height: 120px; object-fit: cover; margin: 4px; border: 1px solid #ddd;">
        @endif
        @endforeach
    </div>
    @endif
</body>
</html>
