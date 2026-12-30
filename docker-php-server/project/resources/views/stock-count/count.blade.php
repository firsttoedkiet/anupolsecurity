@extends('layouts.app')
@section('page-title')
    {{ __('กรอกผลตรวจนับแบบไม่แสดงยอดในระบบ') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock-count.index') }}">{{ __('ตรวจนับสินค้า') }}</a></li>
        <li class="breadcrumb-item active">{{ $stockCount->count_no }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('บันทึกผลการตรวจนับสินค้า — ') . $stockCount->count_no }}</h5>
                    <small class="text-muted">{{ __('ซ่อนยอดคงเหลือในระบบเพื่อความเที่ยงตรงของการตรวจนับจริง') }}</small>
                </div>
                <form method="POST" action="{{ route('stock-count.count', $stockCount->id) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body pt-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 py-3">
                            <input type="search" id="count-entry-search" class="form-control" style="max-width: 320px;" placeholder="{{ __('ค้นหารหัสหรือชื่อสินค้า') }}" aria-label="{{ __('ค้นหารหัสหรือชื่อสินค้า') }}">
                            <span class="small text-muted">{{ __('ทั้งหมด') }} {{ $stockCount->items->count() }} {{ __('รายการ') }}</span>
                        </div>
                        <div class="table-responsive wh-scroll-table" style="max-height: 520px; overflow-y: auto;">
                            <table class="table table-bordered align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;">#</th>
                                        <th>{{ __('รหัสสินค้า') }}</th>
                                        <th>{{ __('ชื่อสินค้า') }}</th>
                                        <th>{{ __('ขนาด') }}</th>
                                        <th style="width: 140px;">{{ __('ล็อต (ถ้ามี)') }}</th>
                                        <th style="width: 140px;">{{ __('สภาพสินค้า') }}</th>
                                        <th style="width: 150px;">{{ __('จำนวนที่นับได้จริง') }}</th>
                                        <th>{{ __('หมายเหตุ/เหตุผล') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($stockCount->items as $idx => $item)
                                        <tr data-count-row data-search="{{ mb_strtolower(($item->stockItem?->equipment_code ?? '') . ' ' . ($item->stockItem?->name ?? '') . ' ' . ($item->stockItem?->size ?? '')) }}">
                                            <td>{{ $idx + 1 }}</td>
                                            <td>{{ $item->stockItem?->equipment_code ?? '-' }}</td>
                                            <td>{{ $item->stockItem?->name ?? '-' }}</td>
                                            <td>{{ $item->stockItem?->size ?? '-' }}</td>
                                            <td>
                                                <input type="text" name="items[{{ $item->id }}][lot_no]" class="form-control" maxlength="255" aria-label="{{ __('ล็อต (ถ้ามี)') }}" value="{{ old("items.{$item->id}.lot_no", $item->lot_no) }}">
                                            </td>
                                            <td>
                                                <select name="items[{{ $item->id }}][item_condition]" class="form-select form-select-sm">
                                                    <option value="new" @selected(($item->item_condition ?? 'new') === 'new')>{{ __('สินค้าใหม่') }}</option>
                                                    <option value="second_hand" @selected(($item->item_condition ?? '') === 'second_hand')>{{ __('สินค้ามือสอง') }}</option>
                                                    <option value="repair" @selected(($item->item_condition ?? '') === 'repair')>{{ __('รอซ่อม') }}</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" min="0" name="items[{{ $item->id }}][counted_qty]" class="form-control" value="{{ old("items.{$item->id}.counted_qty", $item->counted_qty) }}" required>
                                            </td>
                                            <td>
                                                <input type="text" name="items[{{ $item->id }}][adjustment_reason]" class="form-control" value="{{ old("items.{$item->id}.adjustment_reason", $item->adjustment_reason) }}" placeholder="{{ __('ระบุเหตุผลหากมี') }}">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            @include('stock-count._co-counters', ['users' => $coCounterOptions, 'selected' => $stockCount->coCounters->modelKeys()])
                        </div>
                        <div class="mt-3">
                            <label for="evidence_file" class="form-label fw-semibold">
                                <i class="ti ti-paperclip me-1"></i>{{ __('แนบเอกสาร/รูปถ่ายหลักฐานการตรวจนับ (ถ้ามี)') }}
                            </label>
                            <input type="file"
                                   id="evidence_file"
                                   name="evidence_file"
                                   class="form-control @error('evidence_file') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,.webp,.pdf">
                            <div class="form-text">{{ __('รองรับไฟล์ JPG, PNG, WEBP, PDF ขนาดไม่เกิน 5 MB') }}</div>
                            @error('evidence_file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if (!empty($stockCount->evidence_path))
                                @php
                                    $existingEvidencePath = ltrim($stockCount->evidence_path, '/');
                                    $existingEvidenceUrl = \Illuminate\Support\Facades\Storage::disk('public')->exists($existingEvidencePath)
                                        ? asset('storage/' . $existingEvidencePath)
                                        : asset($existingEvidencePath);
                                @endphp
                                <div class="mt-2 small">
                                    <span class="text-muted">{{ __('ไฟล์หลักฐานเดิม') }}:</span>
                                    <a href="{{ $existingEvidenceUrl }}" target="_blank" rel="noopener" class="ms-1">
                                        <i class="ti ti-external-link me-1"></i>{{ __('ดูหลักฐานการตรวจนับ') }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('stock-count.show', $stockCount->id) }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        <button type="submit" class="btn btn-primary" id="count-entry-submit">{{ __('บันทึกผลตรวจนับ') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('script-page')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var search = document.getElementById('count-entry-search'), rows = document.querySelectorAll('[data-count-row]');
        function draw() {
            var term = search.value.trim().toLowerCase();
            rows.forEach(function (row) { row.hidden = row.dataset.search.indexOf(term) === -1; });
        }
        search.addEventListener('input', draw);
        search.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
        // แสดงทุกแถวก่อนบันทึก เพื่อให้เบราว์เซอร์ชี้ช่องที่ยังไม่ได้กรอกได้
        document.getElementById('count-entry-submit').addEventListener('click', function () { search.value = ''; draw(); });
    });
</script>
@endpush
