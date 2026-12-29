@extends('layouts.app')
@section('page-title')
    {{ __('ขอขายคืนชุด') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('uniform-return.index') }}">{{ __('รับคืนชุดมือสอง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ขอขายคืนชุด') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-xl-7">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('ขอขายคืนชุด') }}</h5></div>
                @if ($history->isEmpty())
                    <div class="card-body text-muted">{{ __('ไม่พบชุดที่คุณเคยเบิก ถ้าได้รับชุดก่อนเริ่มใช้ระบบ กรุณาติดต่อคลัง') }}</div>
                @else
                    <form method="POST" action="{{ route('uniform-return.request-submit') }}">
                        @csrf
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="line" class="form-label">{{ __('ชุดที่จะขายคืน') }} <span class="text-danger">*</span></label>
                                <select name="line" id="line" class="form-select" required>
                                    <option value="">{{ __('-- เลือกสินค้า --') }}</option>
                                    @foreach ($history as $row)
                                        @php $key = $row['requisition_id'] . ':' . $row['stock_item_id']; @endphp
                                        <option value="{{ $key }}" @selected(old('line') === $key)>{{ $row['item_name'] }} — {{ $row['requisition_no'] }} ({{ __('เบิก :qty', ['qty' => $row['quantity']]) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="quantity" class="form-label">{{ __('จำนวนที่คืน') }} <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="quantity" min="1" class="form-control" value="{{ old('quantity', 1) }}" required>
                            </div>
                            <div>
                                <label for="notes" class="form-label">{{ __('หมายเหตุ') }}</label>
                                <textarea name="notes" id="notes" rows="2" class="form-control" maxlength="2000">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                        <div class="card-footer d-flex justify-content-end gap-2">
                            <a href="{{ route('uniform-return.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('ส่งคำขอขายคืน') }}</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
