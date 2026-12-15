@php
    $hrSignatoryName = trim((string) env('HISTORY_DOCUMENT_HR_SIGNATORY_NAME', 'นางสาวนิศารัตน์ ดอนซุย'));
    $hrSignatoryTitle = trim((string) env('HISTORY_DOCUMENT_HR_SIGNATORY_TITLE', 'ผู้จัดการฝ่ายทรัพยากรมนุษย์'));
    $hrSignatureImage = trim((string) env('HISTORY_DOCUMENT_HR_SIGNATORY_IMAGE', ''));
@endphp
<div class="history-document-signature d-flex justify-content-end">
    <div class="text-center">
        <p class="history-document-signature__cert mb-4">ขอรับรองว่าข้อความทั้งหมดเป็นความจริงทุกประการ</p>
        <div class="history-document-signature__block mx-auto">
            <div class="history-document-signature__line" aria-hidden="true">
                @if ($hrSignatureImage && \Illuminate\Support\Facades\Storage::disk('public')->exists($hrSignatureImage))
                    <img src="{{ asset('storage/' . ltrim($hrSignatureImage, '/')) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 48px; max-width: 95%; object-fit: contain;">
                @elseif ($hrSignatureImage)
                     <img src="{{ asset($hrSignatureImage) }}" alt="" class="position-absolute" style="left: 50%; bottom: 0; transform: translateX(-50%); max-height: 48px; max-width: 95%; object-fit: contain;">
                @endif
            </div>
            @if ($hrSignatoryName !== '')
                <p class="history-document-signature__name">( {{ $hrSignatoryName }} )</p>
            @else
                <p class="history-document-signature__name">(.................................................)</p>
            @endif
            @if ($hrSignatoryTitle !== '')
                <p class="history-document-signature__title">{{ $hrSignatoryTitle }}</p>
            @else
                <p class="history-document-signature__title">.................................................</p>
            @endif
        </div>
    </div>
</div>
