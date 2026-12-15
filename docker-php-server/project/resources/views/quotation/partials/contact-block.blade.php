<div class="quotation-contact-block mt-2 mb-1">
    @if(!empty($quotation->notes))
    <p class="mb-1 fw-bold">{{ __('หมายเหตุ') }}:</p>
    <p class="mb-3" style="white-space: pre-wrap;">{{ $quotation->notes }}</p>
    @endif
    <p class="mb-2">{{ $settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด' }}</p>
    <p class="mb-1">{{ __('We hope to receive your approval in providing security services to your organization and thank you for your trust in our security services.') }}</p>
    <p class="mb-0">{{ __('If you need more information, please contact Mr. Satit Sihamat at 0922801417 / anupol2550@hotmail.com') }}</p>
</div>
