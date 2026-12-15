@php
    $sample = trim((string) ($meta['sample'] ?? ''));
    $label = $meta['label'] ?? $blockId;
    $docTitle = $template['label'] ?? '';
@endphp
@switch($blockId)
    @case('title')
        <h5 class="text-center fw-bold mb-0 doc-standard-title">{{ $sample !== '' ? $sample : $docTitle }}</h5>
        @break
    @case('body')
        <p class="mb-2">{{ $sample !== '' ? $sample : __('document_settings.standard_body_sample') }}</p>
        <div class="doc-standard-line mb-1"><span>{{ __('document_settings.standard_field_name') }}</span><i class="doc-standard-dots"></i></div>
        <div class="doc-standard-line mb-1"><span>{{ __('document_settings.standard_field_detail') }}</span><i class="doc-standard-dots"></i></div>
        <div class="doc-standard-line"><span>{{ __('document_settings.standard_field_note') }}</span><i class="doc-standard-dots"></i></div>
        @break
    @case('signature_left')
    @case('signature_right')
        <p class="small fw-semibold mb-2">{{ $label }}</p>
        <div class="doc-standard-sig-line"></div>
        <p class="text-center small mb-0 mt-1">({{ $sample !== '' ? $sample : '…………………………' }})</p>
        @break
    @case('footer')
        <table class="doc-standard-mini-table w-100">
            <tr>
                <th>{{ __('document_settings.standard_table_col') }} 1</th>
                <th>{{ __('document_settings.standard_table_col') }} 2</th>
                <th>{{ __('document_settings.standard_table_col') }} 3</th>
            </tr>
            <tr>
                <td>…………</td>
                <td>…………</td>
                <td>…………</td>
            </tr>
        </table>
        @if ($sample !== '')
            <p class="small mb-0 mt-1">{{ $sample }}</p>
        @endif
        @break
    @default
        @if (str_contains((string) $blockId, 'sign') || str_contains(mb_strtolower($label), 'ลายเซ็น'))
            <p class="small fw-semibold mb-2">{{ $label }}</p>
            <div class="doc-standard-sig-line"></div>
            <p class="text-center small mb-0 mt-1">{{ $sample !== '' ? $sample : '…………………………' }}</p>
        @elseif (str_contains((string) $blockId, 'table') || str_contains(mb_strtolower($label), 'ตาราง'))
            <table class="doc-standard-mini-table w-100">
                <tr><th colspan="3">{{ $label }}</th></tr>
                <tr><td colspan="3">{{ $sample !== '' ? $sample : '………………………………………………' }}</td></tr>
            </table>
        @else
            <p class="small fw-semibold text-muted mb-1">{{ $label }}</p>
            <div>{{ $sample !== '' ? $sample : '………………………………………………' }}</div>
        @endif
@endswitch
