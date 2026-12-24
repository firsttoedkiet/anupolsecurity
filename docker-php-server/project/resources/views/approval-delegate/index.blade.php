@extends('layouts.app')

@section('page-title')
    {{ __('มอบหมายสิทธิ์อนุมัติชั่วคราว') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('มอบหมายสิทธิ์อนุมัติ') }}</li>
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
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0">{{ __('การมอบหมายของฉัน') }}</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('มอบให้') }}</th>
                                    <th>{{ __('โมดูล') }}</th>
                                    <th>{{ __('ช่วงเวลามีผล') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($mine as $delegate)
                                    <tr>
                                        <td>{{ $delegate->toUser?->name ?? '#'.$delegate->to_user_id }}</td>
                                        <td>
                                            @if (empty($delegate->modules))
                                                {{ __('ทุกโมดูล') }}
                                            @else
                                                @foreach ($delegate->modules as $module)
                                                    <span class="badge bg-secondary">{{ $modules[$module]['label'] ?? $module }}</span>
                                                @endforeach
                                            @endif
                                        </td>
                                        <td class="small">
                                            {{ $delegate->starts_at ? $delegate->starts_at->format('d/m/Y H:i') : __('ทันที') }}
                                            — {{ $delegate->ends_at ? $delegate->ends_at->format('d/m/Y H:i') : '—' }}
                                            @if ($delegate->ends_at && $delegate->ends_at->isPast())
                                                <span class="badge bg-danger">{{ __('หมดอายุ') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('approval-delegate.destroy', $delegate->id) }}" class="d-inline"
                                                  onsubmit="return confirm('{{ __('ยกเลิกการมอบหมายนี้?') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('ยกเลิก') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">{{ __('ยังไม่มีการมอบหมาย') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('ได้รับมอบหมายจากผู้อื่น') }}</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('จากผู้') }}</th>
                                    <th>{{ __('โมดูล') }}</th>
                                    <th>{{ __('ช่วงเวลามีผล') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($received as $delegate)
                                    <tr>
                                        <td>{{ $delegate->fromUser?->name ?? '#'.$delegate->from_user_id }}</td>
                                        <td>
                                            @if (empty($delegate->modules))
                                                {{ __('ทุกโมดูล') }}
                                            @else
                                                @foreach ($delegate->modules as $module)
                                                    <span class="badge bg-secondary">{{ $modules[$module]['label'] ?? $module }}</span>
                                                @endforeach
                                            @endif
                                        </td>
                                        <td class="small">
                                            {{ $delegate->starts_at ? $delegate->starts_at->format('d/m/Y H:i') : __('ทันที') }}
                                            — {{ $delegate->ends_at ? $delegate->ends_at->format('d/m/Y H:i') : '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted">{{ __('ยังไม่ได้รับมอบหมาย') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('เพิ่มการมอบหมาย') }}</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('approval-delegate.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label">{{ __('มอบสิทธิ์อนุมัติให้') }}</label>
                            <select name="to_user_id" class="form-select" required>
                                <option value="">{{ __('— เลือกผู้ใช้ —') }}</option>
                                @foreach ($candidates as $candidate)
                                    <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->type }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col">
                                <label class="form-label">{{ __('มีผลตั้งแต่ (เว้นว่าง = ทันที)') }}</label>
                                <input type="datetime-local" name="starts_at" class="form-control">
                            </div>
                            <div class="col">
                                <label class="form-label">{{ __('สิ้นสุด (บังคับ)') }}</label>
                                <input type="datetime-local" name="ends_at" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">{{ __('โมดูล (ไม่เลือก = ทุกโมดูล)') }}</label>
                            @foreach ($modules as $key => $moduleConfig)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="modules[]" value="{{ $key }}" id="delegate-module-{{ $key }}">
                                    <label class="form-check-label" for="delegate-module-{{ $key }}">{{ __($moduleConfig['label']) }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('หมายเหตุ') }}</label>
                            <textarea name="note" class="form-control" rows="2" maxlength="500"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
