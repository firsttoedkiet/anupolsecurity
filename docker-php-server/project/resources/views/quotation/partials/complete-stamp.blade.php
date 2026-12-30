{{--
    ตราสถานะเอกสาร: ฉบับสมบูรณ์ / ยกเลิก / ฉบับร่าง
    ใส่ style ในตัวเพื่อให้หน้าเว็บ กรอบพิมพ์ และ PDF ได้หน้าตาเดียวกัน
--}}
@php
    $stampSettings = $settings ?? settings();
    $stampApprovedAt = $quotation->finalApprovedAt();
    $stampVoided = $quotation->isVoided();
    $stampComplete = !$stampVoided && $quotation->approval_status === 'approved';
    $stampEnabled = ($stampSettings['quotation_complete_stamp_enabled'] ?? '1') !== '0';
    $stampColor = $stampVoided ? '#b91c1c' : ($stampComplete ? '#166534' : '#6b7280');
    $stampImage = null;
    if ($stampComplete && !empty($stampSettings['quotation_complete_stamp_image'])
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($stampSettings['quotation_complete_stamp_image'])) {
        $stampImage = 'data:image/png;base64,' . base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($stampSettings['quotation_complete_stamp_image']));
    }
@endphp
{{-- ปิดตราได้เฉพาะฉบับสมบูรณ์ ใบที่ยกเลิกหรือยังไม่อนุมัติต้องเห็นสถานะเสมอ --}}
@if (!$stampComplete || $stampEnabled)
{{-- ลอยอยู่มุมขวาข้างหัวเรื่องโดยไม่ดันเนื้อหา เพื่อให้ใบเดิมยังพิมพ์จบในหน้าเดียว ตรารูปภาพสูงกว่าจึงเว้นที่เพิ่ม --}}
<div class="quotation-complete-stamp" style="position: relative; height: {{ $stampImage ? '40px' : ($stampComplete ? '14px' : '0') }};">
    <div style="position: absolute; top: 2px; right: 0; text-align: center; color: {{ $stampColor }} !important;">
    @if ($stampImage)
        <img src="{{ $stampImage }}" alt="{{ $stampSettings['quotation_complete_stamp_text'] ?? 'เอกสารฉบับสมบูรณ์' }}" style="max-width: 150px; max-height: 56px;">
        <div style="font-size: 11px; line-height: 11px; color: {{ $stampColor }} !important;">{{ $stampApprovedAt ? btDate($stampApprovedAt, 'd/m/Y') . ' · ' : '' }}{{ $quotation->quotation_prefix_id }}</div>
    @else
        @php
            $stampTitle = $stampVoided ? 'ยกเลิก / VOID'
                : ($stampComplete ? (($stampSettings['quotation_complete_stamp_text'] ?? '') ?: 'เอกสารฉบับสมบูรณ์') : 'ฉบับร่าง / รอการอนุมัติ');
            $stampDetail = $stampComplete ? implode(' · ', array_filter([
                $stampSettings['quotation_complete_stamp_subtext'] ?? '',
                $stampApprovedAt ? 'อนุมัติ ' . btDate($stampApprovedAt, 'd/m/Y') : '',
                $quotation->quotation_prefix_id,
            ])) : '';
        @endphp
        <div style="border: 2px solid {{ $stampColor }}; border-radius: 4px; padding: 1px 8px 3px;">
            <div style="font-size: 16px; line-height: 16px; font-weight: bold; white-space: nowrap; color: {{ $stampColor }} !important;">{{ $stampTitle }}</div>
            @if ($stampDetail !== '')
                <div style="font-size: 11px; line-height: 12px; white-space: nowrap; color: {{ $stampColor }} !important;">{{ $stampDetail }}</div>
            @endif
        </div>
    @endif
    </div>
</div>
@endif
