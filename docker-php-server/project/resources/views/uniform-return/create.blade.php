@extends('layouts.app')
@section('page-title')
    {{ __('บันทึกรับคืนชุดมือสอง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('uniform-return.index') }}">{{ __('รับคืนชุดมือสอง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('บันทึกใหม่') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-xl-9">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('บันทึกรับคืนชุดมือสอง') }}</h5>
                </div>
                <form method="POST" id="uniformReturnForm" action="{{ route('uniform-return.submit-buyback') }}">
                    @csrf
                    <input type="hidden" name="source_requisition_id" id="source_requisition_id" value="{{ old('source_requisition_id') }}">
                    <div class="card-body">
                        @if ($minMonths > 0)
                            <div class="alert alert-info mb-3">
                                {{ __('เกณฑ์อายุงานขั้นต่ำสำหรับรับคืนชุด: :months เดือน', ['months' => $minMonths]) }}
                            </div>
                        @endif
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('พนักงานที่คืนชุด') }} <span class="text-danger">*</span></label>
                                @include('partials.employee-select', [
                                    'name' => 'guard_user_id',
                                    'id' => 'guard_user_id',
                                    'users' => $users,
                                    'selected' => old('guard_user_id'),
                                    'required' => true,
                                ])
                                <button type="button" id="btnLoadHistory" class="btn btn-outline-info btn-sm mt-2">{{ __('ดึงประวัติการเบิกเดิมของพนักงาน') }}</button>
                                <div id="historyBox" class="mt-2 small" style="display:none;"></div>
                            </div>
                            <div class="col-md-6">
                                <label for="stock_item_id" class="form-label">{{ __('รายการชุด (ต้นทาง)') }} <span class="text-danger">*</span></label>
                                <select name="stock_item_id" id="stock_item_id" class="form-select basic-select" required>
                                    <option value="">{{ __('-- เลือกสินค้า --') }}</option>
                                    @foreach ($stockItems as $si)
                                        <option value="{{ $si->id }}" @selected((string) old('stock_item_id') === (string) $si->id)>
                                            {{ $si->equipment_code }} - {{ $si->name }} {{ $si->size ? "({$si->size})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="quantity" class="form-label">{{ __('จำนวนที่คืน') }} <span class="text-danger">*</span></label>
                                <input type="number" id="quantity" name="quantity" class="form-control" min="1" value="{{ old('quantity', 1) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label for="months_worked" class="form-label">{{ __('อายุงาน (เดือน)') }} <span class="text-danger">*</span></label>
                                <input type="number" id="months_worked" name="months_worked" class="form-control" min="0" value="{{ old('months_worked', $minMonths) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label for="returned_at" class="form-label">{{ __('วันที่รับคืน') }} <span class="text-danger">*</span></label>
                                <input type="date" id="returned_at" name="returned_at" class="form-control" value="{{ old('returned_at', date('Y-m-d')) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label for="original_price" class="form-label">{{ __('ราคาเต็มตั้งต้น (เว้นว่างเพื่อใช้ราคาหักค่าชุด)') }}</label>
                                <input type="number" step="0.01" min="0" id="original_price" name="original_price" class="form-control" value="{{ old('original_price') }}">
                            </div>
                            <div class="col-md-4">
                                <label for="condition_status" class="form-label">{{ __('ผลตรวจสภาพชุด') }} <span class="text-danger">*</span></label>
                                <select name="condition_status" id="condition_status" class="form-select" required>
                                    <option value="usable" @selected(old('condition_status', 'usable') === 'usable')>{{ __('ผ่านการตรวจสภาพ (เสนอรับซื้อคืน)') }}</option>
                                    <option value="rejected" @selected(old('condition_status') === 'rejected')>{{ __('ไม่ผ่านสภาพ (ไม่รับซื้อคืน)') }}</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="repair_cost" class="form-label">{{ __('ต้นทุนซ่อม/ทำความสะอาด (ถ้ามี)') }}</label>
                                <input type="number" step="0.01" min="0" id="repair_cost" name="repair_cost" class="form-control" value="{{ old('repair_cost', 0) }}">
                            </div>
                            <div class="col-md-6">
                                <label for="rejection_reason" class="form-label">{{ __('เหตุผลไม่รับซื้อคืน (กรณีไม่ผ่านสภาพ)') }}</label>
                                <input type="text" id="rejection_reason" name="rejection_reason" class="form-control" value="{{ old('rejection_reason') }}">
                            </div>
                            <div class="col-md-6">
                                <label for="disposition_notes" class="form-label">{{ __('วิธีจัดการสินค้า (เช่น ส่งคืนพนักงาน / ทำลาย)') }}</label>
                                <input type="text" id="disposition_notes" name="disposition_notes" class="form-control" value="{{ old('disposition_notes') }}">
                            </div>
                            <div class="col-12">
                                <label for="notes" class="form-label">{{ __('หมายเหตุ') }}</label>
                                <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('uniform-return.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        <button type="submit" class="btn btn-primary">{{ __('ส่งคำขอรับซื้อคืน (รออนุมัติเครดิต)') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.getElementById('btnLoadHistory')?.addEventListener('click', async function () {
            const uid = document.getElementById('guard_user_id')?.value;
            const box = document.getElementById('historyBox');
            if (!uid) { alert('กรุณาเลือกพนักงานก่อน'); return; }
            box.style.display = 'block';
            box.innerHTML = 'กำลังโหลดประวัติ...';
            try {
                const res = await fetch(`{{ url('uniform-return/employee-history') }}/${uid}`);
                const json = await res.json();
                const rows = json.data || [];
                if (!rows.length) { box.innerHTML = '<span class="text-muted">ไม่พบประวัติการเบิกเดิม</span>'; return; }
                box.innerHTML = rows.map(r =>
                    `<button type="button" class="btn btn-light btn-sm border me-1 mb-1" onclick="document.getElementById('source_requisition_id').value='${r.requisition_id}';document.getElementById('stock_item_id').value='${r.stock_item_id}';document.getElementById('original_price').value='${r.original_price}';">${r.requisition_no}: ${r.item_name} (${r.original_price})</button>`
                ).join('');
            } catch (e) { box.innerHTML = '<span class="text-danger">โหลดประวัติไม่สำเร็จ</span>'; }
        });
    </script>
@endsection
