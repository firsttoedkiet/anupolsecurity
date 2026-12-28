<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('Quotation') }} - {{ $quotation->quotation_prefix_id }}</title>
    @include('marketing.partials.print-style')
    <style>
        body { font-family: "Sarabun", "DejaVu Sans", sans-serif; font-size: 11px; color: #000; }
        .header { display: table; width: 100%; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #000; }
        .header-cell { display: table-cell; vertical-align: top; }
        .doc-title { text-align: center; font-weight: bold; font-size: 13px; margin: 15px 0; }
        .quotation-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 10px 0; }
        .quotation-table col.col-w-day { width: 11%; }
        .quotation-table col.col-w-hours { width: 21%; }
        .quotation-table col.col-w-position { width: 15%; }
        .quotation-table col.col-w-shift { width: 7%; }
        .quotation-table col.col-w-price { width: 13%; }
        .quotation-table col.col-w-month { width: 19%; }
        .quotation-table th, .quotation-table td { border: 1px solid #000; padding: 6px 5px; font-size: 10px; vertical-align: middle; }
        .quotation-table thead th { background-color: #e9ecef; font-weight: bold; text-align: center; }
        .quotation-table-banner-row th { background: #fff !important; text-align: center; font-weight: bold; }
        .quotation-summary-label { white-space: nowrap; }
        .quotation-summary-grand-row td { border-top: 2px solid #000 !important; }
        .quotation-summary-words-row td { text-align: center; font-weight: bold; }
        .quotation-cell-money, .quotation-cell-num { white-space: nowrap; }
        .contact-block { border: none; background: transparent; padding: 8px 0; margin: 10px 0; font-size: 10px; }
        .quotation-signature-box { border: 1px solid #000; padding: 8px 4px; margin-top: 12px; }
        .quotation-signature-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .quotation-signature-table td { border: none; text-align: center; vertical-align: top; padding: 4px; font-size: 10px; }
        .quotation-signature-table td + td { border-left: 1px solid #000 !important; }
        .quotation-customer-label { font-weight: bold; display: inline-block; min-width: 120px; }
        .quotation-check-box { display: inline-block; width: 12px; height: 12px; border: 1px solid #000; text-align: center; line-height: 12px; font-size: 9px; }
        .signature-block { display: table-cell; width: 33%; text-align: center; vertical-align: top; padding: 10px; }
        .signature-line { border-bottom: 1px dotted #000; min-height: 50px; margin-bottom: 5px; max-width: 240px; margin-left: auto; margin-right: auto; }
        .notes { margin-top: 8px; padding-top: 0; border-top: none; font-size: 9px; line-height: 1.25; }
    </style>
</head>
<body>
    @include('partials.print-company-letterhead-settings', [
        'settings' => $settings,
        'letterheadSettingsLayout' => 'pdf_div',
        // dompdf ถูกปิด enable_remote (SYS hardening) — ต้องส่งเป็น path ไฟล์ใน chroot ไม่ใช่ URL
        'letterheadPdfMode' => true,
    ])

    <div class="doc-title">{{ __('Quotation') }}</div>

    @include('quotation.partials.customer-info-block', ['quotation' => $quotation])

    @include('quotation.partials.pricing-table', ['quotation' => $quotation])

    <div class="contact-block">
        @if(!empty($quotation->notes))
        <strong>{{ __('หมายเหตุ') }}:</strong><br>
        <div style="white-space: pre-wrap; margin-bottom: 8px;">{{ $quotation->notes }}</div>
        @endif
        <strong>{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด' }}</strong><br>
        {{ __('We hope to receive your approval in providing security services to your organization and thank you for your trust in our security services.') }}<br>
        {{ __('If you need more information, please contact Mr. Satit Sihamat at 0922801417 / anupol2550@hotmail.com') }}<br>
    </div>

    @php
        $qPdfSigPath = function (?string $rel): ?string {
            if (empty($rel)) {
                return null;
            }
            $full = storage_path('app/public/' . $rel);
            return is_file($full) ? $full : null;
        };
    @endphp
    <div class="quotation-signature-box">
    <table class="quotation-signature-table" style="border: none; margin-top: 0;">
        <tr>
            <td style="border: none; width: 33%; text-align: center; vertical-align: top;">
                <strong>{{ __('Proposer') }}</strong><br><br>
                @if($p1 = $qPdfSigPath($quotation->sign_proposer ?? null))
                    <div style="position: relative; border-bottom: 1px dotted #000; min-height: 44px; margin: 0 auto 8px; max-width: 240px;">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents($p1)) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 42px; max-width: 95%; object-fit: contain;">
                    </div>
                @else
                    <div class="signature-line"></div>
                @endif
                @php($stamped = \App\Services\Marketing\ApproverSignatureService::isStamped($quotation->sign_proposer))
                ({{ $stamped ? ($quotation->mkManagerReviewer?->name ?? '______________________') : '______________________' }})<br>
                {{ __('Sales Manager') }}<br>
                วันที่ {{ $stamped ? dateFormatThaiBuddhist($quotation->mk_manager_reviewed_at) : '______________________' }}
            </td>
            <td style="border: none; width: 33%; text-align: center; vertical-align: top;">
                <strong>{{ __('Managing Director') }}</strong><br><br>
                @if($p2 = $qPdfSigPath($quotation->sign_managing_director ?? null))
                    <div style="position: relative; border-bottom: 1px dotted #000; min-height: 44px; margin: 0 auto 8px; max-width: 240px;">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents($p2)) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 42px; max-width: 95%; object-fit: contain;">
                    </div>
                @else
                    <div class="signature-line"></div>
                @endif
                @php($stamped = \App\Services\Marketing\ApproverSignatureService::isStamped($quotation->sign_managing_director))
                ({{ $stamped ? ($quotation->executiveReviewer?->name ?? '______________________') : '______________________' }})<br>
                วันที่ {{ $stamped ? dateFormatThaiBuddhist($quotation->executive_reviewed_at) : '______________________' }}
            </td>
            <td style="border: none; width: 33%; text-align: center; vertical-align: top;">
                <strong>{{ __('Approved to proceed according to this quotation document') }}</strong><br><br>
                @if($p3 = $qPdfSigPath($quotation->signatory_signature ?? null))
                    <div style="position: relative; border-bottom: 1px dotted #000; min-height: 44px; margin: 0 auto 8px; max-width: 240px;">
                        <img src="data:image/png;base64,{{ base64_encode(file_get_contents($p3)) }}" alt="" style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); max-height: 42px; max-width: 95%; object-fit: contain;">
                    </div>
                @else
                    <div class="signature-line"></div>
                @endif
                (______________________)<br>
                {{ __('Order Confirmer') }}<br>
                วันที่ ______________________
            </td>
        </tr>
    </table>
    </div>

    @php $footerNotes = quotationFooterNotes($quotation, $settings); @endphp
    <div class="notes" style="margin-top: 8px; margin-bottom: 0; padding-top: 0; border-top: none;">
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
