@php
    $hrSignatoryName = trim((string) env('HISTORY_DOCUMENT_HR_SIGNATORY_NAME', 'นางสาวนิศารัตน์ ดอนซุย'));
    $hrSignatoryTitle = trim((string) env('HISTORY_DOCUMENT_HR_SIGNATORY_TITLE', 'ผู้จัดการฝ่ายทรัพยากรมนุษย์'));
    $hrSignatureImage = trim((string) env('HISTORY_DOCUMENT_HR_SIGNATORY_IMAGE', ''));
@endphp
<div class="history-document-signature">
    <p class="history-document-signature__cert text-end">ขอรับรองว่าข้อความทั้งหมดเป็นความจริงทุกประการ</p>
    @php
        $hrSlot = \App\Support\DocumentSignatureSlot::paper($hrSignatoryTitle ?: 'ผู้รับรอง', $hrSignatureImage, $hrSignatoryName);
        // รูปที่ตั้งค่าไว้อาจอยู่ใน public โดยตรง ไม่ได้อยู่ใน storage
        $hrSlot['src'] ??= $hrSignatureImage !== '' ? asset($hrSignatureImage) : null;
    @endphp
    @include('partials.standard-signature-block', ['variant' => 'clean', 'slots' => [$hrSlot]])
</div>
