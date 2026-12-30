{{-- CSS อยู่ใน quotation-document-styles เพราะหน้าพิมพ์คัดลอกเฉพาะเอกสารไปใส่ iframe --}}
<div class="quotation-signature-section mt-2">
    @include('partials.standard-signature-block', [
        'slots' => app(\App\Services\Marketing\ApproverSignatureService::class)->printableSlots($quotation),
        'withStyles' => false,
    ])
</div>
