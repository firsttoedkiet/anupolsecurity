{{-- Feedback #27: งวดหักเงินเดือน และการรับเงินสด --}}
@php
    $scheduleRows = $req->deductionSchedules;
    $remainingRows = $scheduleRows->where('status', \App\Models\StockRequisitionDeductionSchedule::SCHEDULED);
    $canReceiveCash = $access->canReceiveCash(Auth::user(), $req);
    $cashForm = match (true) {
        !$canReceiveCash || $req->hasOpenDiscrepancy() => null,
        $req->awaitsCashPayment() && $req->cashDueAmount() > 0 => ['confirm-cash-payment', $req->cashDueAmount(), __('บันทึกรับเงินสด'), false],
        $remainingRows->isNotEmpty() => ['settle-remaining-cash', round((float) $remainingRows->sum('planned_amount'), 2), __('บันทึกรับชำระเงินสดยอดค้าง'), true],
        default => null,
    };
@endphp
@if ($scheduleRows->isNotEmpty())
    <div class="card border mb-3" id="deduction-schedules">
        <div class="card-header py-2"><h6 class="mb-0">{{ __('งวดหักเงินเดือน') }}</h6></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('วันที่หัก') }}</th>
                            <th>{{ __('สัปดาห์') }}</th>
                            <th class="text-end">{{ __('ยอด') }}</th>
                            <th>{{ __('สถานะ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($scheduleRows as $row)
                            <tr>
                                <td class="wh-num">{{ btDate($row->scheduled_date, 'd/m/Y') }}</td>
                                <td class="wh-num">{{ $row->iso_year_week }}</td>
                                <td class="text-end wh-num">{{ priceFormat($row->planned_amount) }}</td>
                                <td>{{ __(\App\Models\StockRequisitionDeductionSchedule::$statuses[$row->status] ?? $row->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@if ($req->resignation_balance_flagged_at && $remainingRows->isNotEmpty() && !$access->seesOnlyOwn(Auth::user()))
    <div class="alert alert-warning mb-3">
        {{ __('พนักงานยื่นลาออกและมียอดค้าง :amount บาท ให้ตกลงเป็นหนังสือและรับเงินสดแยก ระบบไม่รวบหักในเงินเดือนงวดสุดท้าย', ['amount' => number_format((float) $remainingRows->sum('planned_amount'), 2)]) }}
    </div>
@endif
@if ($req->cash_payment_status === 'paid')
    <div class="alert alert-success py-2 mb-3">
        <strong>{{ __('รับเงินสดแล้ว') }} {{ priceFormat($req->cash_paid_amount) }}</strong>
        <div class="small mt-1">
            {{ __('วันที่') }}: {{ btDate($req->cash_paid_at, 'd/m/Y') }} · {{ __('ผู้รับเงิน') }}: {{ $req->cashReceiver?->name ?? '-' }} · {{ __('เลขที่ใบเสร็จ') }}: {{ $req->cash_receipt_no ?: '-' }}
            @if ($req->cash_receipt_attachment)
                · <a href="{{ Storage::url('upload/stock-requisition/' . $req->cash_receipt_attachment) }}" target="_blank" rel="noopener">{{ __('ดูไฟล์') }}</a>
            @endif
        </div>
    </div>
@endif
@if ($cashForm)
    @php [$cashAction, $cashDue, $cashTitle, $cashProof] = $cashForm; @endphp
    <div class="card border border-warning mb-3" id="cash-payment-card">
        <div class="card-header py-2"><h6 class="mb-0">{{ $cashTitle }}</h6></div>
        <div class="card-body">
            <form method="POST" action="{{ route('stock-requisition.' . $cashAction, $req->id) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                @csrf
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="cash_paid_amount">{{ __('จำนวนเงิน') }}</label>
                    <input type="number" step="0.01" min="0.01" data-money-input name="cash_paid_amount" id="cash_paid_amount" class="form-control" value="{{ old('cash_paid_amount', $cashDue) }}" required>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="cash_paid_at">{{ __('วันที่รับเงิน') }}</label>
                    <input type="date" name="cash_paid_at" id="cash_paid_at" class="form-control" max="{{ now()->toDateString() }}" value="{{ old('cash_paid_at', now()->toDateString()) }}" required>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="cash_receipt_no">{{ __('เลขที่ใบเสร็จ') }}</label>
                    <input type="text" name="cash_receipt_no" id="cash_receipt_no" maxlength="100" class="form-control" value="{{ old('cash_receipt_no') }}">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="cash_receipt_attachment">{{ $cashProof ? __('ใบเสร็จหรือหนังสือข้อตกลง') : __('ไฟล์ใบเสร็จ (ถ้ามี)') }}</label>
                    <input type="file" name="cash_receipt_attachment" id="cash_receipt_attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-control" @required($cashProof)>
                </div>
                <div class="col-lg-auto"><button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button></div>
            </form>
            @if ($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif
        </div>
    </div>
@endif
