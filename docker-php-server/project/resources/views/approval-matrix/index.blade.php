@extends('layouts.app')

@section('page-title')
    {{ __('Approval Matrix') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Approval Matrix') }}</li>
    </ul>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('เงื่อนไขสิทธิ์อนุมัติตามวงเงิน') }}</h5>
                    <small class="text-muted">{{ __('ถ้าไม่มีเงื่อนไขสำหรับโมดูล จะใช้สิทธิ์เริ่มต้นของโมดูลนั้น') }}</small>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('โมดูล') }}</th>
                                    <th>{{ __('วงเงินตั้งแต่') }}</th>
                                    <th>{{ __('ถึง') }}</th>
                                    <th>{{ __('ต้องมีสิทธิ์') }}</th>
                                    <th>{{ __('หมายเหตุ') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rules as $rule)
                                    <tr>
                                        <td>{{ $modules[$rule->module]['label'] ?? $rule->module }}</td>
                                        <td class="text-end">{{ $rule->min_amount !== null ? number_format((float) $rule->min_amount, 2) : '—' }}</td>
                                        <td class="text-end">{{ $rule->max_amount !== null ? number_format((float) $rule->max_amount, 2) : 'ไม่จำกัด' }}</td>
                                        <td><code>{{ $rule->permission }}</code></td>
                                        <td>{{ $rule->label }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('approval-matrix.destroy', $rule->id) }}" class="d-inline"
                                                  onsubmit="return confirm('{{ __('ลบเงื่อนไขนี้?') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('ลบ') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">{{ __('ยังไม่มีเงื่อนไข — ใช้สิทธิ์เริ่มต้นของโมดูล') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('เพิ่มเงื่อนไข') }}</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('approval-matrix.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label">{{ __('โมดูล') }}</label>
                            <select name="module" class="form-select" required>
                                @foreach ($modules as $key => $moduleConfig)
                                    <option value="{{ $key }}">{{ __($moduleConfig['label']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('สิทธิ์ที่ต้องการ (spatie permission)') }}</label>
                            <input type="text" name="permission" class="form-control" required maxlength="120"
                                   placeholder="{{ __('เช่น approve leave') }}">
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col">
                                <label class="form-label">{{ __('วงเงินตั้งแต่') }}</label>
                                <input data-money-input type="number" step="0.01" min="0" name="min_amount" class="form-control" placeholder="0">
                            </div>
                            <div class="col">
                                <label class="form-label">{{ __('ถึง (เว้นว่าง = ไม่จำกัด)') }}</label>
                                <input data-money-input type="number" step="0.01" min="0" name="max_amount" class="form-control" placeholder="∞">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('หมายเหตุ') }}</label>
                            <input type="text" name="label" class="form-control" maxlength="190">
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
