@php
    $settings = $settings ?? settings();
@endphp

@if (empty($layoutEditorMode))
    @include('partials.document-layout-styles', [
        'templateKey' => 'quotation',
        'layoutOverride' => $layoutOverride ?? null,
        'forceLayoutPreview' => $forceLayoutPreview ?? false,
    ])
@endif

@if (empty($skipLetterhead))
    @include('partials.print-company-letterhead-settings', ['settings' => $settings])
@endif

<div class="quotation-doc doc-layout-root-quotation">
    <div class="doc-layout-block" data-block="title">
        @include('quotation.partials.complete-stamp', ['quotation' => $quotation, 'settings' => $settings])
        <h5 class="text-center fw-bold doc-title mb-2">{{ __('Quotation') }}</h5>
    </div>

    <div class="doc-layout-block" data-block="customer_info">
        @include('quotation.partials.customer-info-block', ['quotation' => $quotation])
    </div>

    <div class="doc-layout-block" data-block="pricing_table">
        @include('quotation.partials.pricing-table', ['quotation' => $quotation])
        @include('quotation.partials.equipment-table', ['quotation' => $quotation, 'showInternalCost' => false, 'showPrices' => $quotation->show_equipment_price_on_pdf ?? true])
    </div>

    <div class="doc-layout-block" data-block="closing">
        <div class="quotation-closing-block">
            @include('quotation.partials.contact-block', ['quotation' => $quotation, 'settings' => $settings])
            @include('quotation.partials.signature-blocks', ['quotation' => $quotation])
            @include('quotation.partials.footer-notes-display', ['quotation' => $quotation, 'settings' => $settings])
        </div>
    </div>
</div>
