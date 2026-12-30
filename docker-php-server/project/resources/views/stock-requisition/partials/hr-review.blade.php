{{-- Feedback #28: HR รับทราบหรือแจ้งปัญหา ไม่มีผลต่อการอนุมัติและจ่ายของ --}}
@php $canHrReviewReq = $access->canHrReview(Auth::user()) && $req->status !== 'draft'; @endphp
@if ($canHrReviewReq || ($req->hr_review_status && !$access->seesOnlyOwn(Auth::user())))
    <div class="card border mb-3" id="hr-review">
        <div class="card-header py-2"><h6 class="mb-0">{{ __('การตรวจของฝ่ายบุคคล (HR)') }}</h6></div>
        <div class="card-body">
            @if ($req->hr_review_status)
                <p class="mb-2">
                    <span class="badge {{ $req->hr_review_status === 'flagged' ? 'bg-danger' : 'bg-success' }}">{{ __(\App\Models\StockRequisition::$hrReviewStatuses[$req->hr_review_status] ?? $req->hr_review_status) }}</span>
                    {{ $req->hrReviewer?->name }} ({{ btDate($req->hr_reviewed_at, 'd/m/Y H:i') }})
                    @if ($req->hr_review_note)<br>{{ __('หมายเหตุ') }}: {{ $req->hr_review_note }}@endif
                </p>
            @endif
            @if ($canHrReviewReq)
                <form method="POST" action="{{ route('stock-requisition.hr-review', $req->id) }}">
                    @csrf
                    <label class="form-label" for="hr_review_note">{{ __('หมายเหตุ (ต้องระบุเมื่อแจ้งปัญหา)') }}</label>
                    <textarea name="hr_review_note" id="hr_review_note" rows="2" maxlength="2000" class="form-control mb-2">{{ old('hr_review_note') }}</textarea>
                    <button type="submit" name="hr_review_status" value="acknowledged" class="btn btn-sm btn-success">{{ __('รับทราบแล้ว') }}</button>
                    <button type="submit" name="hr_review_status" value="flagged" class="btn btn-sm btn-outline-danger">{{ __('แจ้งปัญหา') }}</button>
                </form>
            @endif
        </div>
    </div>
@endif
