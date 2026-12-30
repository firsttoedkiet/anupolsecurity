@php $pdfMode = $pdfMode ?? false; @endphp
<div class="mt-5 mb-5" style="page-break-inside: avoid;">
    <div class="mb-5 c-para">
        {{ __('สัญญานี้ทำขึ้นเป็นสองฉบับมีข้อความถูกต้องตรงกันทุกประการ คู่สัญญาทั้งสองฝ่ายได้อ่านและเข้าใจข้อความในสัญญานี้โดยตลอดแล้วจึงได้ลงลายมือชื่อไว้เป็นหลักฐานต่อหน้าพยานพร้อมประทับตราบริษัทฯ และต่างฝ่ายได้ยึดถือไว้ฝ่ายละฉบับ', [], 'thai') }}
    </div>

    <p class="mb-3 text-center"><strong>{{ __('พยาน (ฝ่ายละหนึ่งคน)', [], 'thai') }}</strong></p>
    @include('partials.standard-signature-block', [
        'slots' => app(\App\Services\Marketing\ApproverSignatureService::class)->printableSlots($contract, $pdfMode),
        'variant' => 'clean',
        'columns' => 2,
    ])
</div>
