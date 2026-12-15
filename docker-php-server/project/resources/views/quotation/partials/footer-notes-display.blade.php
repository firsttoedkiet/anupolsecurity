@php
    $footerNotes = quotationFooterNotes($quotation ?? null, $settings ?? null);
@endphp
<div class="quotation-footer-notes mt-2 mb-1">
    <p class="mb-1 fw-bold">{{ ($quotation->vat_included ?? true) ? __('Note: This price includes VAT and is valid for 180 days.') : __('Note: This price excludes VAT and is valid for 180 days.') }}</p>
    @foreach ($footerNotes as $index => $note)
        @if (trim((string) $note) !== '')
            <p class="mb-1{{ $loop->last ? ' mb-0' : '' }}">{{ $index }}. {{ $note }}</p>
        @endif
    @endforeach
</div>
