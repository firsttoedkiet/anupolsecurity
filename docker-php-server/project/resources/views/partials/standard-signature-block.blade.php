{{--
    ช่องลงนามมาตรฐานของเอกสารทุกใบ: บทบาท / ลายเซ็น / (ชื่อ) / ตำแหน่ง / วันที่ พ.ศ.

    @param array $slots จาก App\Support\DocumentSignatureSlot::make() หรือ ::paper()
    @param string $variant 'boxed' มีกรอบ | 'clean' ไม่มีกรอบ สำหรับสัญญาและหนังสือ
    @param int|null $columns จำนวนช่องต่อแถว ไม่ระบุ = ไม่เกิน 4 ช่องอยู่แถวเดียว มากกว่านั้นแถวละ 3
    @param bool $compact ลดความสูงช่องเซ็น สำหรับแบบฟอร์มที่ต้องจบในหน้าเดียว
    @param bool $fullWidth ช่องเดียวให้เต็มความกว้าง ใช้เมื่อวางในช่องตาราง (ปกติช่องเดียวชิดขวาครึ่งหน้า)
    @param string|null $tableId
    @param bool $withStyles false = หน้าที่เรียกใส่ CSS เองแล้ว
--}}
@php
    $slots = array_values($slots);
    $perRow = $columns ?? (count($slots) <= 4 ? max(1, count($slots)) : 3);
    $cellWidth = round(100 / $perRow, 2);
@endphp
@if ($withStyles ?? true)
    @once
<style>
@include('partials.standard-signature-styles')
</style>
    @endonce
@endif
<table class="std-sig-table std-sig-{{ $variant ?? 'boxed' }}{{ !empty($compact) ? ' std-sig-compact' : '' }}" @if (!empty($tableId)) id="{{ $tableId }}" @endif @if ($perRow === 1 && empty($fullWidth)) style="width: 50%; margin-left: 50%;" @endif>
    @foreach (array_chunk($slots, $perRow) as $row)
        @php $rowHasPosition = collect($row)->contains(fn ($slot) => !empty($slot['sublabel'])); @endphp
        <tr>
            @foreach ($row as $slot)
                <td class="std-sig-cell" style="width: {{ $cellWidth }}%;">
                    <div class="std-sig-role">{{ $slot['label'] }}</div>
                    <div class="std-sig-area">
                        @if (!empty($slot['src']))
                            <img src="{{ $slot['src'] }}" alt="{{ $slot['label'] }}" class="std-sig-img">
                        @elseif (!empty($slot['text']))
                            <span class="std-sig-text">{{ $slot['text'] }}</span>
                        @else
                            <span class="std-sig-line">ลงชื่อ..............................</span>
                        @endif
                    </div>
                    <div class="std-sig-name">({{ !empty($slot['name']) ? $slot['name'] : '........................................' }})</div>
                    @if ($rowHasPosition)
                        <div class="std-sig-position">{!! !empty($slot['sublabel']) ? e($slot['sublabel']) : '&nbsp;' !!}</div>
                    @endif
                    <div class="std-sig-date">วันที่ {{ !empty($slot['date_text']) ? $slot['date_text'] : (!empty($slot['at']) ? btDate($slot['at'], 'd/m/Y') : '...../...../..........') }}</div>
                </td>
            @endforeach
            @for ($i = count($row); $i < $perRow; $i++)
                <td class="std-sig-cell" style="width: {{ $cellWidth }}%;"></td>
            @endfor
        </tr>
    @endforeach
</table>
