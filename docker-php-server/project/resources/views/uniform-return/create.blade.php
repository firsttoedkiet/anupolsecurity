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
                <form method="POST" id="uniformReturnForm" action="{{ route('uniform-return.submit-buyback') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="source_requisition_id" id="source_requisition_id" value="{{ old('source_requisition_id', $buybackRequest?->source_requisition_id) }}">
                    @if ($buybackRequest)
                        <input type="hidden" name="buyback_request_id" value="{{ $buybackRequest->id }}">
                        <input type="hidden" name="guard_user_id" value="{{ $buybackRequest->guard_user_id }}">
                    @endif
                    <div class="card-body">
                        @if ($minMonths > 0)
                            <div class="alert alert-info mb-3">
                                {{ __('เกณฑ์อายุงานขั้นต่ำสำหรับรับคืนชุด: :months เดือน', ['months' => $minMonths]) }}
                            </div>
                        @endif
                        @if ($buybackRequest && (float) $buybackRequest->refund_amount > 0)
                            <div class="alert alert-secondary mb-3 small">
                                <strong>{{ __('ข้อมูลประเมินรอบก่อน (อ้างอิง)') }}:</strong>
                                {{ __('ราคาเต็ม') }} {{ number_format((float) $buybackRequest->original_price, 2) }} /
                                {{ __('ยอดเสนอซื้อ') }} {{ number_format((float) $buybackRequest->refund_amount, 2) }} {{ __('บาท') }}
                            </div>
                        @endif
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('พนักงานที่คืนชุด') }} <span class="text-danger">*</span></label>
                                @if ($buybackRequest)
                                    <input type="text" class="form-control" value="{{ $buybackRequest->guardUser?->name }} ({{ $buybackRequest->return_no }})" readonly>
                                @else
                                @include('partials.employee-select', [
                                    'name' => 'guard_user_id',
                                    'id' => 'guard_user_id',
                                    'users' => $users,
                                    'selected' => old('guard_user_id'),
                                    'required' => true,
                                ])
                                <button type="button" id="btnLoadHistory" class="btn btn-outline-info btn-sm mt-2">{{ __('ดึงประวัติการเบิกเดิมของพนักงาน') }}</button>
                                <div id="historyBox" class="mt-2 small" style="display:none;"></div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label for="stock_item_id" class="form-label">{{ __('รายการชุด (ต้นทาง)') }} <span class="text-danger">*</span></label>
                                <select name="stock_item_id" id="stock_item_id" class="form-select basic-select" required>
                                    <option value="">{{ __('-- เลือกสินค้า --') }}</option>
                                    @foreach ($stockItems as $si)
                                        <option value="{{ $si->id }}" @selected((string) old('stock_item_id', $buybackRequest?->stock_item_id) === (string) $si->id)>
                                            {{ $si->equipment_code }} - {{ $si->name }} {{ $si->size ? "({$si->size})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="quantity" class="form-label">{{ __('จำนวนที่คืน') }} <span class="text-danger">*</span></label>
                                <input type="number" id="quantity" name="quantity" class="form-control" min="1" value="{{ old('quantity', $buybackRequest?->quantity ?? 1) }}" required>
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
                                <label for="original_price" class="form-label">{{ __('ราคาเต็มตั้งต้น (อ้างอิง)') }}</label>
                                <input data-money-input type="number" step="0.01" min="0" id="original_price" name="original_price" class="form-control" value="{{ old('original_price', $buybackRequest?->original_price) }}">
                                <small class="text-muted">{{ __('เว้นว่างเพื่อใช้ราคาหักค่าชุด') }}</small>
                            </div>
                            <div class="col-md-4">
                                <label for="condition_status" class="form-label">{{ __('ผลตรวจสภาพชุด') }} <span class="text-danger">*</span></label>
                                <select name="condition_status" id="condition_status" class="form-select form-control" style="white-space: nowrap;" required>
                                    <option value="usable" @selected(old('condition_status', 'usable') === 'usable')>{{ __('ผ่านการตรวจสภาพ (เสนอรับซื้อคืน)') }}</option>
                                    <option value="rejected" @selected(old('condition_status') === 'rejected')>{{ __('ไม่ผ่านสภาพ (ไม่รับซื้อคืน)') }}</option>
                                </select>
                            </div>
                            <div class="col-md-4" id="refundAmountWrap">
                                <label for="refund_amount" class="form-label">{{ __('ราคาที่เสนอรับซื้อคืน (บาท)') }} <span class="text-danger">*</span></label>
                                <input data-money-input type="number" step="0.01" min="0" id="refund_amount" name="refund_amount" class="form-control" value="{{ old('refund_amount', (float) ($buybackRequest?->refund_amount ?? 0) > 0 ? $buybackRequest->refund_amount : '') }}" required>
                                <small class="text-muted">{{ __('ราคารวมทุกชิ้นที่คืน') }}</small>
                            </div>
                            <div class="col-md-4" id="repairCostWrap">
                                <label for="repair_cost" class="form-label">{{ __('ต้นทุนซ่อม/ทำความสะอาด (ถ้ามี)') }}</label>
                                <input data-money-input type="number" step="0.01" min="0" id="repair_cost" name="repair_cost" class="form-control" value="{{ old('repair_cost', 0) }}">
                            </div>
                            <div class="col-md-6" id="rejectionReasonWrap" style="display:none;">
                                <label for="rejection_reason" class="form-label">{{ __('เหตุผลไม่รับซื้อคืน') }} <span class="text-danger">*</span></label>
                                <input type="text" id="rejection_reason" name="rejection_reason" class="form-control" value="{{ old('rejection_reason') }}" placeholder="{{ __('เช่น ชำรุด ขาด หรือสีซีดเกินเกณฑ์') }}">
                            </div>
                            <div class="col-md-6" id="dispositionNotesWrap" style="display:none;">
                                <label for="disposition_notes" class="form-label">{{ __('วิธีจัดการสินค้า') }}</label>
                                <input type="text" id="disposition_notes" name="disposition_notes" class="form-control" value="{{ old('disposition_notes') }}" placeholder="{{ __('เช่น ส่งคืนพนักงาน หรือทำลาย') }}">
                            </div>
                            <div class="col-12">
                                <label for="notes" class="form-label">{{ __('หมายเหตุ') }}</label>
                                <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes', $buybackRequest?->notes) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label for="photos" class="form-label">{{ __('แนบรูปสภาพชุดเพิ่ม (ไม่บังคับ รวมไม่เกิน 5 รูป)') }}</label>
                                <input type="file" id="photos" name="photos[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('uniform-return.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        <button type="submit" id="btnSubmitBuyback" class="btn btn-primary">{{ __('ส่งคำขอรับซื้อคืน (รออนุมัติเครดิต)') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        (function () {
            const condEl = document.getElementById('condition_status');
            const refundWrap = document.getElementById('refundAmountWrap');
            const refundInput = document.getElementById('refund_amount');
            const repairWrap = document.getElementById('repairCostWrap');
            const rejWrap = document.getElementById('rejectionReasonWrap');
            const dispWrap = document.getElementById('dispositionNotesWrap');
            const submitBtn = document.getElementById('btnSubmitBuyback');

            function syncConditionUI() {
                const isRejected = condEl && condEl.value === 'rejected';
                if (refundWrap) refundWrap.style.display = isRejected ? 'none' : '';
                if (refundInput) {
                    refundInput.required = !isRejected;
                    refundInput.disabled = isRejected;
                }
                if (repairWrap) repairWrap.style.display = isRejected ? 'none' : '';
                if (rejWrap) rejWrap.style.display = isRejected ? '' : 'none';
                if (dispWrap) dispWrap.style.display = isRejected ? '' : 'none';
                if (submitBtn) {
                    submitBtn.textContent = isRejected
                        ? '{{ __("บันทึกผลไม่รับซื้อคืน") }}'
                        : '{{ __("ส่งคำขอรับซื้อคืน (รออนุมัติเครดิต)") }}';
                }
            }
            condEl?.addEventListener('change', syncConditionUI);
            syncConditionUI();

            document.getElementById('btnLoadHistory')?.addEventListener('click', async function () {
                const uid = document.getElementById('guard_user_id')?.value;
                const box = document.getElementById('historyBox');
                if (!uid) { alert('{{ __("กรุณาเลือกพนักงานก่อน") }}'); return; }
                box.style.display = 'block';
                box.innerHTML = '<span class="text-muted">{{ __("กำลังโหลดประวัติการเบิก...") }}</span>';
                try {
                    const res = await fetch(`{{ url('uniform-return/employee-history') }}/${uid}`);
                    const json = await res.json();
                    const rows = json.data || [];
                    if (!rows.length) {
                        box.innerHTML = '<span class="text-muted">{{ __("ไม่พบประวัติการเบิกชุดของพนักงานรายนี้") }}</span>';
                        return;
                    }
                    const list = document.createElement('div');
                    list.className = 'wh-history-list';
                    const bahtLabel = @json(__('บาท'));
                    rows.forEach((r) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'wh-history-chip';
                        btn.textContent = `${r.requisition_no} • ${r.item_name} (${AnupolMoney.format(r.original_price)} ${bahtLabel})`;
                        btn.addEventListener('click', () => {
                            list.querySelectorAll('.wh-history-chip').forEach(el => el.classList.remove('is-selected'));
                            btn.classList.add('is-selected');
                            document.getElementById('source_requisition_id').value = r.requisition_id || '';
                            const itemSel = document.getElementById('stock_item_id');
                            if (itemSel) {
                                itemSel.value = r.stock_item_id;
                                if (window.jQuery) window.jQuery(itemSel).trigger('change');
                            }
                            const priceEl = document.getElementById('original_price');
                            if (priceEl) priceEl.value = r.original_price;
                        });
                        list.appendChild(btn);
                    });
                    box.innerHTML = '';
                    box.appendChild(list);
                } catch (e) {
                    box.innerHTML = '<span class="text-danger">{{ __("ไม่สามารถโหลดประวัติได้ กรุณาลองใหม่") }}</span>';
                }
            });
        })();
    </script>
@endsection
