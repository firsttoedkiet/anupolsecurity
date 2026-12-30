@extends('layouts.app')

@section('page-title')
    {{ __('มอบหมายบทบาทชั่วคราว') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('มอบหมายบทบาทชั่วคราว') }}</li>
    </ul>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5 order-lg-2">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('มอบหมายบทบาท') }}</h5></div>
                <div class="card-body">
                    <p class="text-muted small">
                        {{ __('ผู้รับมอบใช้งานได้ทั้งบทบาทเดิมและบทบาทที่รับมอบ เมื่อถึงเวลาสิ้นสุดสิทธิ์จะหมดทันที สิทธิ์จัดการผู้ใช้และบทบาทไม่ถูกส่งต่อ') }}
                        @if (! $canManage)
                            {{ __('คำขอของคุณจะมีผลหลังผู้มีอำนาจอนุมัติ') }}
                        @endif
                    </p>
                    <form method="POST" action="{{ route('role-delegation.store') }}" id="role-delegation-form">
                        @csrf
                        @if ($leave)
                            <input type="hidden" name="leave_id" value="{{ $leave->id }}">
                            <div class="alert alert-info py-2 small">{{ __('อ้างอิงใบลา #:id', ['id' => $leave->id]) }}</div>
                        @endif
                        @php $selectedDelegator = (int) old('delegator_id', $leave?->guard_id ?? auth()->id()); @endphp
                        <div class="mb-3">
                            <label class="form-label" for="rd-delegator">{{ __('ผู้มอบหมาย') }}</label>
                            <select name="delegator_id" id="rd-delegator" class="form-select basic-select" required>
                                @foreach ($delegators as $person)
                                    <option value="{{ $person->id }}" @selected($selectedDelegator === (int) $person->id)>{{ $person->name }} ({{ $person->type }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="rd-role">{{ __('บทบาทที่มอบ') }}</label>
                            <select name="role_id" id="rd-role" class="form-select" required data-selected="{{ old('role_id') }}"></select>
                            <div class="form-text d-none" id="rd-no-role">{{ __('ผู้มอบหมายคนนี้ไม่มีบทบาทที่มอบได้') }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="rd-delegatee">{{ __('ผู้รับมอบ') }}</label>
                            <select name="delegatee_id" id="rd-delegatee" class="form-select basic-select" required>
                                <option value="">{{ __('— เลือกผู้ใช้ —') }}</option>
                                @foreach ($people as $person)
                                    <option value="{{ $person->id }}" @selected((int) old('delegatee_id') === (int) $person->id)>{{ $person->name }} ({{ $person->type }})</option>
                                @endforeach
                            </select>
                            <div class="form-text">{{ __('รับมอบได้พร้อมกันไม่เกิน 2 บทบาท') }}</div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="rd-start">{{ __('เริ่ม') }}</label>
                                <input type="datetime-local" name="starts_at" id="rd-start" class="form-control" required
                                       value="{{ old('starts_at', $leave?->start_date ? \Carbon\Carbon::parse($leave->start_date)->startOfDay()->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="rd-end">{{ __('สิ้นสุด') }}</label>
                                <input type="datetime-local" name="ends_at" id="rd-end" class="form-control" required
                                       value="{{ old('ends_at', $leave?->end_date ? \Carbon\Carbon::parse($leave->end_date)->setTime(23, 59)->format('Y-m-d\TH:i') : '') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="rd-reason">{{ __('เหตุผล') }}</label>
                            <textarea name="reason" id="rd-reason" class="form-control" rows="2" maxlength="500">{{ old('reason') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">{{ $canManage ? __('มอบหมาย') : __('ส่งคำขอ') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7 order-lg-1">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('รายการมอบหมาย') }}</h5></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('บทบาท') }}</th>
                                <th>{{ __('ผู้มอบ → ผู้รับมอบ') }}</th>
                                <th>{{ __('ช่วงเวลา') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                @php [$label, $class] = $row->statusBadge(); @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $row->role?->name ?? '-' }}</strong>
                                        @if ($row->reason)
                                            <div class="small text-muted">{{ $row->reason }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $row->delegator?->name ?? '-' }} → {{ $row->delegatee?->name ?? '-' }}</td>
                                    <td class="small text-nowrap">{{ btDate($row->starts_at, 'd/m/Y H:i') }}<br>{{ __('ถึง') }} {{ btDate($row->ends_at, 'd/m/Y H:i') }}</td>
                                    <td><span class="badge {{ $class }}">{{ $label }}</span></td>
                                    <td class="text-end">
                                        @if ($service->canDecide(auth()->user(), $row))
                                            <form method="POST" action="{{ route('role-delegation.approve', $row->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">{{ __('อนุมัติ') }}</button>
                                            </form>
                                            <details class="mt-2 text-start">
                                                <summary class="small text-danger">{{ __('ไม่อนุมัติ') }}</summary>
                                                <form method="POST" action="{{ route('role-delegation.reject', $row->id) }}" class="mt-1">
                                                    @csrf
                                                    <input type="text" name="reason" class="form-control form-control-sm mb-1" maxlength="250" required aria-label="{{ __('เหตุผลที่ไม่อนุมัติ') }}" placeholder="{{ __('เหตุผลที่ไม่อนุมัติ') }}">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('ยืนยันไม่อนุมัติ') }}</button>
                                                </form>
                                            </details>
                                        @endif
                                        @if ($service->canRevoke(auth()->user(), $row))
                                            <form method="POST" action="{{ route('role-delegation.revoke', $row->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger mt-1">{{ __('ยกเลิก') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('ยังไม่มีการมอบหมายบทบาท') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($rows->hasPages())
                    <div class="card-footer">{{ $rows->links() }}</div>
                @endif
            </div>
            <p class="small text-muted">
                {{ __('ต้องการมอบเฉพาะการอนุมัติบางประเภท โดยไม่มอบทั้งบทบาท?') }}
                <a href="{{ route('approval-delegate.index') }}">{{ __('มอบหมายสิทธิ์อนุมัติ') }}</a>
            </p>
        </div>
    </div>
@endsection

@push('script-page')
    <script>
        (function () {
            var roles = @json($rolesByUser);
            var delegator = document.getElementById('rd-delegator');
            var role = document.getElementById('rd-role');
            var submit = document.querySelector('#role-delegation-form [type=submit]');
            function fill() {
                var list = roles[delegator.value] || [];
                role.innerHTML = '';
                list.forEach(function (item) {
                    role.add(new Option(item.name, item.id, false, String(item.id) === role.dataset.selected));
                });
                document.getElementById('rd-no-role').classList.toggle('d-none', list.length > 0);
                submit.disabled = list.length === 0;
            }
            // select2 ส่งเหตุการณ์ผ่าน jQuery เท่านั้น
            $(delegator).on('change', fill);
            fill();
        })();
    </script>
@endpush
