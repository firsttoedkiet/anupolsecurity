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
                <form method="POST" action="{{ route('uniform-return.store') }}">
                    @csrf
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
                            <div class="col-md-6">
                                <label for="original_price" class="form-label">{{ __('ราคาเต็มตั้งต้น (เว้นว่างเพื่อใช้ราคาหักค่าชุด)') }}</label>
                                <input type="number" step="0.01" min="0" id="original_price" name="original_price" class="form-control" value="{{ old('original_price') }}">
                            </div>
                            <div class="col-12">
                                <label for="notes" class="form-label">{{ __('หมายเหตุ') }}</label>
                                <textarea id="notes" name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('uniform-return.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                        <button type="submit" class="btn btn-secondary">{{ __('บันทึกรับคืน') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
