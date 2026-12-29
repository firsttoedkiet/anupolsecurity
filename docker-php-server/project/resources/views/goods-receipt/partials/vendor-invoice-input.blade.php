<label for="{{ $inputId }}" class="form-label">{{ __('ไฟล์ใบแจ้งหนี้ผู้ขาย (ถ้ามี)') }}</label>
<input type="file" id="{{ $inputId }}" name="vendor_invoice_attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
<small class="text-muted">{{ __('รองรับ PDF, JPG, PNG, WEBP ขนาดไม่เกิน 10 MB') }}</small>
@if ($gr?->vendorInvoiceUrl())
    <div class="small mt-1">
        <a href="{{ $gr->vendorInvoiceUrl() }}" target="_blank" rel="noopener"><i class="ti ti-paperclip me-1"></i>{{ __('ดูไฟล์ใบแจ้งหนี้') }}</a>
        <span class="text-muted">{{ __('แนบไฟล์ใหม่เพื่อแทนไฟล์เดิม') }}</span>
    </div>
@endif
